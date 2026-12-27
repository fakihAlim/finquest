<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Finance\Models\SimulatedExpense;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordSimulatedExpenseAction
{
    public function __construct(
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionSystemAccountsAction $systemAccounts,
        private readonly LedgerService $ledgerService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        User $actor,
        PlayerProfile $player,
        string $category,
        string $title,
        int $amount,
        string $clientIdempotencyKey,
        ?string $ipAddress = null,
    ): SimulatedExpense {
        if (! in_array($category, ['need', 'want'], true)) {
            throw ValidationException::withMessages(['category' => 'Kategori pengeluaran tidak valid.']);
        }
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal pengeluaran harus lebih dari 0.']);
        }

        $cleanKey = trim($clientIdempotencyKey);
        if ($cleanKey === '') {
            throw ValidationException::withMessages(['idempotency_key' => 'Token transaksi tidak valid.']);
        }

        $idempotencyKey = "expense:record:{$player->id}:{$cleanKey}";

        return DB::transaction(function () use ($actor, $player, $category, $title, $amount, $idempotencyKey, $ipAddress): SimulatedExpense {
            $existingTx = FinancialTransaction::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existingTx !== null) {
                $existingExpense = SimulatedExpense::query()->where('financial_transaction_id', $existingTx->id)->first();
                if ($existingExpense !== null) {
                    return $existingExpense;
                }
            }

            $wallet = $this->provisionWallet->execute($player);
            $treasury = $this->systemAccounts->treasury();
            $nowUtc = TimeHelper::nowUtc();
            $catLabel = $category === 'need' ? 'Kebutuhan' : 'Keinginan';
            $cleanTitle = trim($title);

            $result = $this->ledgerService->post(
                familyId: $player->family_id,
                transactionType: 'simulated_expense',
                description: "Pengeluaran ({$catLabel}): {$cleanTitle}",
                idempotencyKey: $idempotencyKey,
                lines: [
                    new JournalLine($wallet->financial_account_id, 'debit', $amount),
                    new JournalLine($treasury->id, 'credit', $amount),
                ],
                createdBy: $actor->id,
                sourceType: PlayerProfile::class,
                sourceId: $player->id,
                occurredAt: $nowUtc,
            );

            $expense = SimulatedExpense::query()->create([
                'family_id' => $player->family_id,
                'player_id' => $player->id,
                'financial_transaction_id' => $result->transaction->id,
                'category' => $category,
                'title' => $cleanTitle,
                'amount' => $amount,
                'spent_at' => $nowUtc,
                'created_at' => $nowUtc,
            ]);

            $this->auditLogger->log(
                action: 'expense.recorded',
                actor: $actor,
                familyId: $player->family_id,
                subject: $expense,
                metadata: [
                    'player_id' => $player->id,
                    'category' => $category,
                    'title' => $cleanTitle,
                    'amount' => $amount,
                ],
                ipAddress: $ipAddress,
            );

            return $expense;
        }, 3);
    }
}
