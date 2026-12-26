<?php

namespace App\Console\Commands;

use App\Domain\Finance\Services\ReconcileLedgerService;
use Illuminate\Console\Command;

class ReconcileFinanceCommand extends Command
{
    protected $signature = 'finance:reconcile';

    protected $description = 'Rekonsiliasi keseimbangan double-entry ledger, dompet, tabungan, dan deposito.';

    public function handle(ReconcileLedgerService $service): int
    {
        $report = $service->reconcile();

        if ($report['is_healthy']) {
            $this->info('Rekonsiliasi selesai: seluruh transaksi seimbang dan saldo dompet/tabungan/deposito sesuai ledger.');

            return self::SUCCESS;
        }

        $this->error('Ditemukan ketidaksesuaian pada Financial Core!');

        if ($report['unbalanced_transactions'] !== []) {
            $this->table(['Transaction ID', 'Nomor', 'Total Debit', 'Total Kredit'], $report['unbalanced_transactions']);
        }
        if ($report['wallet_mismatches'] !== []) {
            $this->table(['Wallet ID', 'Player ID', 'Cached Balance', 'Ledger Balance'], $report['wallet_mismatches']);
        }
        if ($report['savings_mismatches'] !== []) {
            $this->table(['Savings ID', 'Player ID', 'Cached Balance', 'Ledger Balance'], $report['savings_mismatches']);
        }
        if ($report['deposit_mismatches'] !== []) {
            $this->table(['Deposit ID', 'Status', 'Expected', 'Ledger Balance'], $report['deposit_mismatches']);
        }

        return self::FAILURE;
    }
}
