<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Models\InterestAccrual;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Finance\Services\InterestCalculatorService;
use App\Domain\Finance\Services\LedgerService;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class AccrueSavingsInterestAction
{
    public function __construct(
        private readonly InterestCalculatorService $calculator,
        private readonly LedgerService $ledgerService,
        private readonly ProvisionSystemAccountsAction $systemAccounts,
    ) {}

    public function execute(SavingsAccount $savingsAccount, ?CarbonInterface $asOf = null): ?InterestAccrual
    {
        $cutoffUtc = $asOf
            ? CarbonImmutable::instance($asOf)->setTimezone('UTC')
            : TimeHelper::nowUtc();

        return DB::transaction(function () use ($savingsAccount, $cutoffUtc): ?InterestAccrual {
            $locked = SavingsAccount::query()
                ->where('id', $savingsAccount->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->status !== 'active') {
                return null;
            }

            $periodStart = CarbonImmutable::instance($locked->last_accrued_at)->setTimezone('UTC');
            $elapsedSeconds = $cutoffUtc->getTimestamp() - $periodStart->getTimestamp();

            if ($elapsedSeconds <= 0) {
                return null;
            }

            $principal = (int) $locked->cached_balance;

            // Jika saldo tabungan 0, majukan waktu akrual agar setoran mendatang tidak mendapat bunga surut.
            if ($principal <= 0) {
                $locked->update(['last_accrued_at' => $cutoffUtc]);

                return null;
            }

            $calc = $this->calculator->calculateSavingsAccrual(
                principal: $principal,
                annualRateDecimal: (string) $locked->interest_rate,
                elapsedSeconds: $elapsedSeconds,
                existingRemainder: (string) $locked->fractional_interest_remainder,
            );

            $idempotencyKey = "savings:accrual:{$locked->id}:{$periodStart->getTimestamp()}-{$cutoffUtc->getTimestamp()}";
            $existingAccrual = InterestAccrual::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();
            if ($existingAccrual !== null) {
                return $existingAccrual;
            }

            $transactionId = null;
            if ($calc['capitalized_amount'] > 0) {
                $expenseAccount = $this->systemAccounts->interestExpense();
                $result = $this->ledgerService->post(
                    familyId: $locked->family_id,
                    transactionType: 'savings_interest',
                    description: 'Bunga tabungan periode '.$periodStart->setTimezone('Asia/Jakarta')->format('d M Y').' s.d. '.$cutoffUtc->setTimezone('Asia/Jakarta')->format('d M Y'),
                    idempotencyKey: $idempotencyKey,
                    lines: [
                        new JournalLine($expenseAccount->id, 'debit', $calc['capitalized_amount']),
                        new JournalLine($locked->financial_account_id, 'credit', $calc['capitalized_amount']),
                    ],
                    createdBy: null,
                    sourceType: SavingsAccount::class,
                    sourceId: $locked->id,
                    occurredAt: $cutoffUtc,
                );
                $transactionId = $result->transaction->id;
            }

            $accrual = InterestAccrual::query()->create([
                'family_id' => $locked->family_id,
                'savings_account_id' => $locked->id,
                'financial_transaction_id' => $transactionId,
                'period_start' => $periodStart,
                'period_end' => $cutoffUtc,
                'principal_amount' => $principal,
                'annual_interest_rate' => $locked->interest_rate,
                'raw_interest' => $calc['raw_interest'],
                'interest_amount' => $calc['capitalized_amount'],
                'remainder_after' => $calc['remainder_after'],
                'status' => $calc['capitalized_amount'] > 0 ? 'posted' : 'zero_capitalized',
                'idempotency_key' => $idempotencyKey,
                'created_at' => TimeHelper::nowUtc(),
            ]);

            $locked->update([
                'last_accrued_at' => $cutoffUtc,
                'fractional_interest_remainder' => $calc['remainder_after'],
            ]);

            return $accrual;
        }, 3);
    }
}
