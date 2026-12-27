<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Data\LedgerPostResult;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Gamification\Services\AchievementService;
use App\Domain\Gamification\Services\XpService;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Services\QuestService;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferWalletToSavingsAction
{
    public const DAILY_DEPOSIT_XP_BONUS = 20;

    public const MIN_AMOUNT_FOR_XP = 1000;

    public function __construct(
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
        private readonly AccrueSavingsInterestAction $accrueSavings,
        private readonly LedgerService $ledgerService,
        private readonly AuditLogger $auditLogger,
        private readonly QuestService $questService,
        private readonly AchievementService $achievementService,
        private readonly XpService $xpService,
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
                'amount' => 'Nominal setor tabungan harus lebih dari 0 VRp.',
            ]);
        }

        $cleanKey = trim($clientIdempotencyKey);
        if ($cleanKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Token transaksi tidak valid.',
            ]);
        }

        $nowUtc = TimeHelper::nowUtc();

        $result = DB::transaction(function () use ($actor, $player, $amount, $cleanKey, $nowUtc, $ipAddress): LedgerPostResult {
            $wallet = $this->provisionWallet->execute($player);
            $savings = $this->provisionSavings->execute($player);

            // Tutup periode akrual bunga sebelum saldo tabungan berubah (FR-SAVE-06).
            $this->accrueSavings->execute($savings, $nowUtc);

            $result = $this->ledgerService->post(
                familyId: $player->family_id,
                transactionType: 'savings_deposit',
                description: 'Setor dari Dompet ke Tabungan Pintar',
                idempotencyKey: "savings:deposit:{$player->id}:{$cleanKey}",
                lines: [
                    new JournalLine($wallet->financial_account_id, 'debit', $amount),
                    new JournalLine($savings->financial_account_id, 'credit', $amount),
                ],
                createdBy: $actor->id,
                sourceType: PlayerProfile::class,
                sourceId: $player->id,
                occurredAt: $nowUtc,
            );

            if (! $result->wasDuplicate) {
                $this->auditLogger->log(
                    action: 'savings.deposited',
                    actor: $actor,
                    familyId: $player->family_id,
                    subject: $result->transaction,
                    metadata: ['player_id' => $player->id, 'amount' => $amount],
                    ipAddress: $ipAddress,
                );
            }

            return $result;
        });

        if (! $result->wasDuplicate) {
            if ($amount >= self::MIN_AMOUNT_FOR_XP) {
                $player->loadMissing('family');
                $todayKey = $nowUtc->setTimezone($player->family?->timezone ?? 'Asia/Jakarta')->format('Y-m-d');
                $this->xpService->award(
                    player: $player,
                    amount: self::DAILY_DEPOSIT_XP_BONUS,
                    sourceType: 'savings_deposit_bonus',
                    sourceId: $result->transaction->id,
                    reason: 'Bonus menabung harian di Tabungan Pintar',
                    idempotencyKey: "xp:savings_deposit:{$player->id}:{$todayKey}",
                );
            }

            $this->questService->recordProgress($player, 'savings_deposit');
            $this->achievementService->evaluateForPlayer($player);
        }

        return $result;
    }
}
