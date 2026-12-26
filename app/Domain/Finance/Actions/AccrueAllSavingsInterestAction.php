<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Models\SavingsAccount;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class AccrueAllSavingsInterestAction
{
    public function __construct(
        private readonly AccrueSavingsInterestAction $accrueOne,
    ) {}

    /**
     * @return array{accounts_processed: int, total_interest_posted: int}
     */
    public function execute(?CarbonInterface $asOf = null): array
    {
        $cutoffUtc = $asOf
            ? CarbonImmutable::instance($asOf)->setTimezone('UTC')
            : TimeHelper::nowUtc();

        $processed = 0;
        $totalInterest = 0;

        SavingsAccount::query()
            ->where('status', 'active')
            ->where('last_accrued_at', '<', $cutoffUtc)
            ->orderBy('id')
            ->chunkById(200, function ($accounts) use ($cutoffUtc, &$processed, &$totalInterest): void {
                foreach ($accounts as $account) {
                    $accrual = $this->accrueOne->execute($account, $cutoffUtc);
                    if ($accrual !== null) {
                        $processed++;
                        $totalInterest += (int) $accrual->interest_amount;
                    }
                }
            });

        return [
            'accounts_processed' => $processed,
            'total_interest_posted' => $totalInterest,
        ];
    }
}
