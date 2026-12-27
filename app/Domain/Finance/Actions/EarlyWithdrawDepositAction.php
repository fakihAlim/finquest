<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Services\InterestCalculatorService;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Notification\Services\FamilyNotifier;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EarlyWithdrawDepositAction
{
    public function __construct(
        private readonly InterestCalculatorService $calculator,
        private readonly ProvisionSystemAccountsAction $systemAccounts,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly LedgerService $ledgerService,
        private readonly AuditLogger $auditLogger,
        private readonly FamilyNotifier $familyNotifier,
    ) {}

    /**
     * @return array{deposit: Deposit, elapsed_days: int, original_rate: string, early_rate: string, actual_interest: int, total_payout: int}
     */
    public function execute(
        User $actor,
        PlayerProfile $player,
        Deposit $deposit,
        ?CarbonInterface $withdrawnAt = null,
        ?string $ipAddress = null,
    ): array {
        $cutoffUtc = $withdrawnAt
            ? CarbonImmutable::instance($withdrawnAt)->setTimezone('UTC')
            : TimeHelper::nowUtc();

        return DB::transaction(function () use ($actor, $player, $deposit, $cutoffUtc, $ipAddress): array {
            $locked = Deposit::query()
                ->with('player')
                ->where('id', $deposit->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($locked->family_id !== $player->family_id || $locked->player_id !== $player->id, 403);

            if ($locked->status !== 'active') {
                throw ValidationException::withMessages([
                    'deposit' => 'Deposito ini sudah dicairkan atau tidak lagi aktif.',
                ]);
            }

            if ($locked->maturity_at->lte($cutoffUtc)) {
                throw ValidationException::withMessages([
                    'deposit' => 'Deposito sudah mencapai jatuh tempo dan berhak dicairkan dengan bunga penuh.',
                ]);
            }

            $openedUtc = CarbonImmutable::instance($locked->opened_at)->setTimezone('UTC');
            $elapsedSeconds = max(0, $cutoffUtc->getTimestamp() - $openedUtc->getTimestamp());
            $elapsedDays = min((int) $locked->tenor_days, intdiv($elapsedSeconds, 86400));

            $originalRate = (string) $locked->annual_interest_rate;
            $earlyRate = $this->calculator->calculateEarlyWithdrawalRate($originalRate);
            $principal = (int) $locked->principal_amount;
            $actualInterest = $this->calculator->calculateDepositInterestHalfUp(
                principal: $principal,
                annualRateDecimal: $earlyRate,
                tenorDays: $elapsedDays,
            );

            $wallet = $this->provisionWallet->execute($locked->player);
            $lines = [
                new JournalLine($locked->financial_account_id, 'debit', $principal),
            ];

            if ($actualInterest > 0) {
                $expenseAccount = $this->systemAccounts->interestExpense();
                $lines[] = new JournalLine($expenseAccount->id, 'debit', $actualInterest);
            }

            $totalPayout = $principal + $actualInterest;
            $lines[] = new JournalLine($wallet->financial_account_id, 'credit', $totalPayout);

            $earlyRateLabel = rtrim(rtrim(bcmul($earlyRate, '100', 4), '0'), '.');
            $originalRateLabel = rtrim(rtrim(bcmul($originalRate, '100', 4), '0'), '.');

            $postResult = $this->ledgerService->post(
                familyId: $locked->family_id,
                transactionType: 'deposit_early_withdrawal',
                description: "Pencairan awal Deposito {$locked->tenor_days} hari (hari ke-{$elapsedDays}, bunga {$originalRateLabel}% → {$earlyRateLabel}% p.a.)",
                idempotencyKey: "deposit:early_withdraw:{$locked->id}",
                lines: $lines,
                createdBy: $actor->id,
                sourceType: Deposit::class,
                sourceId: $locked->id,
                occurredAt: $cutoffUtc,
            );

            $locked->update([
                'status' => 'withdrawn_early',
                'early_withdrawal_rate' => $earlyRate,
                'actual_interest' => $actualInterest,
                'early_withdrawn_at' => $cutoffUtc,
            ]);

            if (! $postResult->wasDuplicate) {
                $payoutLabel = CurrencyHelper::formatVrp($totalPayout);
                $interestLabel = CurrencyHelper::formatVrp($actualInterest);

                AppNotification::query()->create([
                    'family_id' => $locked->family_id,
                    'user_id' => $locked->player->user_id,
                    'type' => 'deposit_early_withdrawn',
                    'title' => 'Deposito Dicairkan Lebih Awal',
                    'body' => "Deposito {$locked->tenor_days} harimu dicairkan pada hari ke-{$elapsedDays} dengan bunga {$earlyRateLabel}% p.a. (turun dari {$originalRateLabel}%). Total {$payoutLabel} (termasuk bunga {$interestLabel}) masuk ke dompet.",
                    'data' => [
                        'deposit_id' => $locked->id,
                        'elapsed_days' => $elapsedDays,
                        'original_rate' => $originalRate,
                        'early_rate' => $earlyRate,
                        'interest' => $actualInterest,
                        'total_payout' => $totalPayout,
                    ],
                ]);

                $this->familyNotifier->notifyParents(
                    familyId: $locked->family_id,
                    type: 'deposit_early_withdrawn',
                    title: 'Anak Mencairkan Deposito Lebih Awal',
                    body: "{$locked->player->display_name} mencairkan deposito {$locked->tenor_days} hari pada hari ke-{$elapsedDays} (bunga {$originalRateLabel}% → {$earlyRateLabel}% p.a.). Total cair: {$payoutLabel}.",
                    data: ['deposit_id' => $locked->id, 'player_id' => $locked->player_id],
                );

                $this->auditLogger->log(
                    action: 'deposit.withdrawn_early',
                    actor: $actor,
                    familyId: $locked->family_id,
                    subject: $locked,
                    metadata: [
                        'player_id' => $locked->player_id,
                        'principal' => $principal,
                        'elapsed_days' => $elapsedDays,
                        'original_rate' => $originalRate,
                        'early_rate' => $earlyRate,
                        'actual_interest' => $actualInterest,
                        'total_payout' => $totalPayout,
                    ],
                    ipAddress: $ipAddress,
                );
            }

            return [
                'deposit' => $locked,
                'elapsed_days' => $elapsedDays,
                'original_rate' => $originalRate,
                'early_rate' => $earlyRate,
                'actual_interest' => $actualInterest,
                'total_payout' => $totalPayout,
            ];
        }, 3);
    }
}
