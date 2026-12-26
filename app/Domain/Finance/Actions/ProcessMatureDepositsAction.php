<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Services\InterestCalculatorService;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Notification\Services\FamilyNotifier;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ProcessMatureDepositsAction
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
     * @return array{matured_count: int, total_principal_paid: int, total_interest_paid: int}
     */
    public function execute(?CarbonInterface $asOf = null): array
    {
        $cutoffUtc = $asOf
            ? CarbonImmutable::instance($asOf)->setTimezone('UTC')
            : TimeHelper::nowUtc();

        $dueIds = Deposit::query()
            ->where('status', 'active')
            ->where('maturity_at', '<=', $cutoffUtc)
            ->orderBy('id')
            ->pluck('id');

        $maturedCount = 0;
        $totalPrincipal = 0;
        $totalInterest = 0;

        foreach ($dueIds as $depositId) {
            $result = $this->matureSingle((int) $depositId, $cutoffUtc);
            if ($result !== null) {
                $maturedCount++;
                $totalPrincipal += $result['principal'];
                $totalInterest += $result['interest'];
            }
        }

        return [
            'matured_count' => $maturedCount,
            'total_principal_paid' => $totalPrincipal,
            'total_interest_paid' => $totalInterest,
        ];
    }

    /**
     * @return array{principal: int, interest: int}|null
     */
    private function matureSingle(int $depositId, CarbonImmutable $cutoffUtc): ?array
    {
        return DB::transaction(function () use ($depositId, $cutoffUtc): ?array {
            $deposit = Deposit::query()
                ->with('player')
                ->where('id', $depositId)
                ->lockForUpdate()
                ->first();

            if ($deposit === null || $deposit->status !== 'active' || $deposit->maturity_at->gt($cutoffUtc)) {
                return null;
            }

            $principal = (int) $deposit->principal_amount;
            // Selalu gunakan snapshot suku bunga dan tenor pada kontrak deposito (FR-DEP-07, FR-DEP-08).
            $actualInterest = $this->calculator->calculateDepositInterestHalfUp(
                principal: $principal,
                annualRateDecimal: (string) $deposit->annual_interest_rate,
                tenorDays: (int) $deposit->tenor_days,
            );

            $wallet = $this->provisionWallet->execute($deposit->player);
            $lines = [
                new JournalLine($deposit->financial_account_id, 'debit', $principal),
            ];

            if ($actualInterest > 0) {
                $expenseAccount = $this->systemAccounts->interestExpense();
                $lines[] = new JournalLine($expenseAccount->id, 'debit', $actualInterest);
            }

            $totalPayout = $principal + $actualInterest;
            $lines[] = new JournalLine($wallet->financial_account_id, 'credit', $totalPayout);

            $postResult = $this->ledgerService->post(
                familyId: $deposit->family_id,
                transactionType: 'deposit_maturity',
                description: "Jatuh tempo Deposito {$deposit->tenor_days} hari (pokok + bunga)",
                idempotencyKey: "deposit:maturity:{$deposit->id}",
                lines: $lines,
                createdBy: null,
                sourceType: Deposit::class,
                sourceId: $deposit->id,
                occurredAt: $cutoffUtc,
            );

            $deposit->update([
                'status' => 'matured',
                'actual_interest' => $actualInterest,
                'matured_at' => $cutoffUtc,
            ]);

            if (! $postResult->wasDuplicate) {
                $payoutLabel = CurrencyHelper::formatVrp($totalPayout);
                $interestLabel = CurrencyHelper::formatVrp($actualInterest);
                AppNotification::query()->create([
                    'family_id' => $deposit->family_id,
                    'user_id' => $deposit->player->user_id,
                    'type' => 'deposit_matured',
                    'title' => 'Deposito Jatuh Tempo',
                    'body' => "Deposito {$deposit->tenor_days} harimu telah jatuh tempo. Total {$payoutLabel} (termasuk bunga {$interestLabel}) sudah masuk ke dompetmu.",
                    'data' => [
                        'deposit_id' => $deposit->id,
                        'principal' => $principal,
                        'interest' => $actualInterest,
                        'total_payout' => $totalPayout,
                    ],
                ]);

                $this->familyNotifier->notifyParents(
                    familyId: $deposit->family_id,
                    type: 'deposit_matured',
                    title: 'Deposito Anak Jatuh Tempo',
                    body: "Deposito {$deposit->tenor_days} hari milik {$deposit->player->display_name} jatuh tempo dengan total {$payoutLabel} (bunga {$interestLabel}).",
                    data: ['deposit_id' => $deposit->id, 'player_id' => $deposit->player_id],
                );

                $this->auditLogger->log(
                    action: 'deposit.matured',
                    actor: null,
                    familyId: $deposit->family_id,
                    subject: $deposit,
                    metadata: [
                        'player_id' => $deposit->player_id,
                        'principal' => $principal,
                        'actual_interest' => $actualInterest,
                        'total_payout' => $totalPayout,
                    ],
                );
            }

            return ['principal' => $principal, 'interest' => $actualInterest];
        }, 3);
    }
}
