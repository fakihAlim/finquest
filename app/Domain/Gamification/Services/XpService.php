<?php

namespace App\Domain\Gamification\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Gamification\Models\XpRule;
use App\Domain\Gamification\Models\XpTransaction;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class XpService
{
    public function __construct(
        private readonly LevelCalculatorService $levelCalculator,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function awardByRule(
        PlayerProfile $player,
        string $ruleCode,
        string $sourceType,
        ?int $sourceId,
        string $reason,
        string $idempotencyKey,
    ): ?XpTransaction {
        $rule = XpRule::query()
            ->where('code', $ruleCode)
            ->where('is_active', true)
            ->first();

        if ($rule === null || (int) $rule->xp_amount <= 0) {
            return null;
        }

        return $this->award(
            player: $player,
            amount: (int) $rule->xp_amount,
            sourceType: $sourceType,
            sourceId: $sourceId,
            reason: $reason,
            idempotencyKey: $idempotencyKey,
        );
    }

    public function award(
        PlayerProfile $player,
        int $amount,
        string $sourceType,
        ?int $sourceId,
        string $reason,
        string $idempotencyKey,
        ?User $createdBy = null,
    ): ?XpTransaction {
        if ($amount === 0) {
            return null;
        }

        $cleanKey = trim($idempotencyKey);
        if ($cleanKey === '') {
            throw new InvalidArgumentException('Idempotency key XP wajib diisi.');
        }

        try {
            return DB::transaction(function () use ($player, $amount, $sourceType, $sourceId, $reason, $cleanKey, $createdBy): ?XpTransaction {
                $lockedPlayer = PlayerProfile::query()
                    ->where('id', $player->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existing = XpTransaction::query()
                    ->where('idempotency_key', $cleanKey)
                    ->first();

                if ($existing !== null) {
                    return null;
                }

                $tx = XpTransaction::query()->create([
                    'family_id' => $lockedPlayer->family_id,
                    'player_id' => $lockedPlayer->id,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'amount' => $amount,
                    'reason' => $reason,
                    'idempotency_key' => $cleanKey,
                    'created_by' => $createdBy?->id,
                    'created_at' => TimeHelper::nowUtc(),
                ]);

                $totalXp = max(0, (int) XpTransaction::query()
                    ->where('player_id', $lockedPlayer->id)
                    ->sum('amount'));

                $lockedPlayer->update([
                    'total_xp' => $totalXp,
                    'current_level' => $this->levelCalculator->levelForXp($totalXp),
                ]);

                return $tx;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    public function adjustByAdmin(
        User $admin,
        PlayerProfile $player,
        int $delta,
        string $reason,
        string $idempotencyKey,
        ?string $ipAddress = null,
    ): ?XpTransaction {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Penyesuaian XP oleh admin wajib disertai alasan.');
        }

        $tx = $this->award(
            player: $player,
            amount: $delta,
            sourceType: 'admin_adjustment',
            sourceId: $admin->id,
            reason: trim($reason),
            idempotencyKey: $idempotencyKey,
            createdBy: $admin,
        );

        if ($tx !== null) {
            $this->auditLogger->log(
                action: 'xp.adjusted',
                actor: $admin,
                familyId: $player->family_id,
                subject: $player,
                metadata: ['delta' => $delta, 'reason' => trim($reason), 'xp_transaction_id' => $tx->id],
                ipAddress: $ipAddress,
            );
        }

        return $tx;
    }
}
