<?php

namespace App\Domain\Gamification\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\ProvisionSystemAccountsAction;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Gamification\Models\XpRedemption;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RedeemXpVoucherAction
{
    public const XP_STEP = 100;

    public const VRP_PER_STEP = 1000;

    public function __construct(
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionSystemAccountsAction $systemAccounts,
        private readonly LedgerService $ledgerService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        User $actor,
        PlayerProfile $player,
        int $xpAmount,
        string $clientIdempotencyKey,
        ?string $ipAddress = null,
    ): XpRedemption {
        if ($xpAmount < self::XP_STEP || ($xpAmount % self::XP_STEP) !== 0) {
            throw ValidationException::withMessages([
                'xp_amount' => 'Penukaran XP harus minimal 100 XP dan kelipatan 100 XP.',
            ]);
        }

        $cleanKey = trim($clientIdempotencyKey);
        if ($cleanKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Token transaksi tidak valid.',
            ]);
        }

        $idempotencyKey = "xp:voucher:{$player->id}:{$cleanKey}";

        return DB::transaction(function () use ($actor, $player, $xpAmount, $idempotencyKey, $ipAddress): XpRedemption {
            // Kunci profil pemain agar penukaran XP paralel tidak bisa double-spend.
            $lockedPlayer = PlayerProfile::query()
                ->where('id', $player->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = XpRedemption::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            // Gunakan locking current read agar tidak membaca snapshot MVCC lama pada InnoDB REPEATABLE READ.
            $spentRows = XpRedemption::query()
                ->where('player_id', $lockedPlayer->id)
                ->select(['xp_spent'])
                ->lockForUpdate()
                ->get();

            $spentXp = 0;
            foreach ($spentRows as $row) {
                $spentXp += (int) $row->xp_spent;
            }

            $availableXp = max(0, (int) $lockedPlayer->total_xp - $spentXp);

            if ($xpAmount > $availableXp) {
                throw ValidationException::withMessages([
                    'xp_amount' => "XP yang tersedia untuk ditukar tidak mencukupi (tersedia {$availableXp} XP).",
                ]);
            }

            $vrpAmount = intdiv($xpAmount, self::XP_STEP) * self::VRP_PER_STEP;
            $voucherCode = $this->generateUniqueVoucherCode();
            $wallet = $this->provisionWallet->execute($lockedPlayer);
            $treasury = $this->systemAccounts->treasury();

            $ledgerResult = $this->ledgerService->post(
                familyId: $lockedPlayer->family_id,
                transactionType: 'xp_voucher_redeem',
                description: "Tukar voucher {$voucherCode} ({$xpAmount} XP)",
                idempotencyKey: $idempotencyKey,
                lines: [
                    new JournalLine($treasury->id, 'debit', $vrpAmount),
                    new JournalLine($wallet->financial_account_id, 'credit', $vrpAmount),
                ],
                createdBy: $actor->id,
                sourceType: PlayerProfile::class,
                sourceId: $lockedPlayer->id,
            );

            $redemption = XpRedemption::query()->create([
                'family_id' => $lockedPlayer->family_id,
                'player_id' => $lockedPlayer->id,
                'financial_transaction_id' => $ledgerResult->transaction->id,
                'voucher_code' => $voucherCode,
                'xp_spent' => $xpAmount,
                'vrp_amount' => $vrpAmount,
                'idempotency_key' => $idempotencyKey,
                'created_at' => TimeHelper::nowUtc(),
            ]);

            $this->auditLogger->log(
                action: 'xp.voucher_redeemed',
                actor: $actor,
                familyId: $lockedPlayer->family_id,
                subject: $redemption,
                metadata: [
                    'player_id' => $lockedPlayer->id,
                    'voucher_code' => $voucherCode,
                    'xp_spent' => $xpAmount,
                    'vrp_amount' => $vrpAmount,
                ],
                ipAddress: $ipAddress,
            );

            return $redemption;
        }, 3);
    }

    private function generateUniqueVoucherCode(): string
    {
        do {
            $code = 'VQ-'.Str::upper(Str::random(6));
        } while (XpRedemption::query()->where('voucher_code', $code)->exists());

        return $code;
    }
}
