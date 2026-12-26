<?php

namespace App\Domain\Finance\Services;

use App\Domain\Finance\Models\FinancialAccount;
use App\Domain\Finance\Models\JournalEntry;

class AccountBalanceCalculator
{
    public function balance(FinancialAccount $account, bool $forUpdate = false): int
    {
        // Gunakan locking current read di dalam transaksi agar tidak membaca snapshot MVCC lama pada InnoDB REPEATABLE READ.
        if ($forUpdate) {
            $debit = 0;
            $credit = 0;

            $entries = JournalEntry::query()
                ->where('financial_account_id', $account->id)
                ->select(['entry_type', 'amount'])
                ->lockForUpdate()
                ->get();

            foreach ($entries as $entry) {
                if ($entry->entry_type === 'debit') {
                    $debit += (int) $entry->amount;
                } else {
                    $credit += (int) $entry->amount;
                }
            }

            return $account->isCreditNormal()
                ? $credit - $debit
                : $debit - $credit;
        }

        $totals = JournalEntry::query()
            ->where('financial_account_id', $account->id)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN entry_type = 'debit' THEN amount ELSE 0 END), 0) AS total_debit,
                COALESCE(SUM(CASE WHEN entry_type = 'credit' THEN amount ELSE 0 END), 0) AS total_credit
            ")
            ->first();

        $debit = (int) ($totals?->total_debit ?? 0);
        $credit = (int) ($totals?->total_credit ?? 0);

        return $account->isCreditNormal()
            ? $credit - $debit
            : $debit - $credit;
    }
}
