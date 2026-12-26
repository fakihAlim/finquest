<?php

namespace App\Domain\Finance\Services;

use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Finance\Models\Wallet;

class ReconcileLedgerService
{
    public function __construct(
        private readonly AccountBalanceCalculator $balanceCalculator,
    ) {}

    /**
     * @return array{
     *     unbalanced_transactions: array<int, array<string, mixed>>,
     *     wallet_mismatches: array<int, array<string, mixed>>,
     *     savings_mismatches: array<int, array<string, mixed>>,
     *     deposit_mismatches: array<int, array<string, mixed>>,
     *     is_healthy: bool
     * }
     */
    public function reconcile(): array
    {
        $unbalanced = FinancialTransaction::query()
            ->select('financial_transactions.id', 'financial_transactions.transaction_number')
            ->join('journal_entries', 'journal_entries.financial_transaction_id', '=', 'financial_transactions.id')
            ->groupBy('financial_transactions.id', 'financial_transactions.transaction_number')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN journal_entries.entry_type = 'debit' THEN journal_entries.amount ELSE 0 END), 0) AS total_debit,
                COALESCE(SUM(CASE WHEN journal_entries.entry_type = 'credit' THEN journal_entries.amount ELSE 0 END), 0) AS total_credit
            ")
            ->havingRaw('total_debit <> total_credit')
            ->get()
            ->map(fn ($row) => [
                'transaction_id' => $row->id,
                'transaction_number' => $row->transaction_number,
                'total_debit' => (int) $row->total_debit,
                'total_credit' => (int) $row->total_credit,
            ])
            ->values()
            ->all();

        $walletMismatches = [];
        Wallet::query()
            ->with('financialAccount')
            ->chunkById(200, function ($wallets) use (&$walletMismatches): void {
                foreach ($wallets as $wallet) {
                    $ledgerBalance = $this->balanceCalculator->balance($wallet->financialAccount);
                    if ((int) $wallet->cached_balance !== $ledgerBalance) {
                        $walletMismatches[] = [
                            'wallet_id' => $wallet->id,
                            'player_id' => $wallet->player_id,
                            'cached_balance' => (int) $wallet->cached_balance,
                            'ledger_balance' => $ledgerBalance,
                        ];
                    }
                }
            });

        $savingsMismatches = [];
        SavingsAccount::query()
            ->with('financialAccount')
            ->chunkById(200, function ($accounts) use (&$savingsMismatches): void {
                foreach ($accounts as $savings) {
                    $ledgerBalance = $this->balanceCalculator->balance($savings->financialAccount);
                    if ((int) $savings->cached_balance !== $ledgerBalance) {
                        $savingsMismatches[] = [
                            'savings_id' => $savings->id,
                            'player_id' => $savings->player_id,
                            'cached_balance' => (int) $savings->cached_balance,
                            'ledger_balance' => $ledgerBalance,
                        ];
                    }
                }
            });

        $depositMismatches = [];
        Deposit::query()
            ->with('financialAccount')
            ->chunkById(200, function ($deposits) use (&$depositMismatches): void {
                foreach ($deposits as $deposit) {
                    $ledgerBalance = $this->balanceCalculator->balance($deposit->financialAccount);
                    $expected = $deposit->status === 'active' ? (int) $deposit->principal_amount : 0;
                    if ($ledgerBalance !== $expected) {
                        $depositMismatches[] = [
                            'deposit_id' => $deposit->id,
                            'status' => $deposit->status,
                            'expected_balance' => $expected,
                            'ledger_balance' => $ledgerBalance,
                        ];
                    }
                }
            });

        return [
            'unbalanced_transactions' => $unbalanced,
            'wallet_mismatches' => $walletMismatches,
            'savings_mismatches' => $savingsMismatches,
            'deposit_mismatches' => $depositMismatches,
            'is_healthy' => $unbalanced === []
                && $walletMismatches === []
                && $savingsMismatches === []
                && $depositMismatches === [],
        ];
    }
}
