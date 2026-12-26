<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Data\LedgerPostResult;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WithdrawSavingsToWalletAction
{
    public function __construct(
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
        private readonly AccrueSavingsInterestAction $accrueSavings,
        private readonly LedgerService $ledgerService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        User $actor,
        PlayerProfile $player,
        int $amount,
        string $clientIdempotencyKey,
        ?string $ipAddress = null,
    ): LedgerPostResult {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal penarikan tabungan harus lebih dari 0 VRp.',
            ]);
        }

        $cleanKey = trim($clientIdempotencyKey);
        if ($cleanKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Token transaksi tidak valid.',
            ]);
        }

        $nowUtc = TimeHelper::nowUtc();

        return DB::transaction(function () use ($actor, $player, $amount, $cleanKey, $nowUtc, $ipAddress): LedgerPostResult {
            $wallet = $this->provisionWallet->execute($player);
            $savings = $this->provisionSavings->execute($player);

            // Tutup periode akrual bunga sebelum saldo tabungan berkurang (FR-SAVE-06).
            $this->accrueSavings->execute($savings, $nowUtc);

            $result = $this->ledgerService->post(
                familyId: $player->family_id,
                transactionType: 'savings_withdrawal',
                description: 'Tarik dari Tabungan Pintar ke Dompet',
                idempotencyKey: "savings:withdraw:{$player->id}:{$cleanKey}",
                lines: [
                    new JournalLine($savings->financial_account_id, 'debit', $amount),
                    new JournalLine($wallet->financial_account_id, 'credit', $amount),
                ],
                createdBy: $actor->id,
                sourceType: PlayerProfile::class,
                sourceId: $player->id,
                occurredAt: $nowUtc,
            );

            if (! $result->wasDuplicate) {
                $this->auditLogger->log(
                    action: 'savings.withdrawn',
                    actor: $actor,
                    familyId: $player->family_id,
                    subject: $result->transaction,
                    metadata: ['player_id' => $player->id, 'amount' => $amount],
                    ipAddress: $ipAddress,
                );
            }

            return $result;
        });
    }
}
