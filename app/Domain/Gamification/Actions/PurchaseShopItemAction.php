<?php

namespace App\Domain\Gamification\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\ProvisionSystemAccountsAction;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Gamification\Models\PlayerShopItem;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseShopItemAction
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
        string $itemKey,
        ?string $ipAddress = null,
    ): PlayerShopItem {
        $catalog = collect(config('finquest_shop.items', []));
        $item = $catalog->firstWhere('key', $itemKey);

        if ($item === null) {
            throw ValidationException::withMessages(['item_key' => 'Item toko tidak ditemukan.']);
        }

        $price = (int) $item['price_vrp'];
        $itemType = (string) $item['type'];
        $itemName = (string) $item['name'];

        return DB::transaction(function () use ($actor, $player, $itemKey, $itemType, $itemName, $price, $ipAddress): PlayerShopItem {
            $lockedPlayer = PlayerProfile::query()->whereKey($player->id)->lockForUpdate()->firstOrFail();

            $alreadyOwned = PlayerShopItem::query()
                ->where('player_id', $lockedPlayer->id)
                ->where('item_key', $itemKey)
                ->lockForUpdate()
                ->exists();

            if ($alreadyOwned) {
                throw ValidationException::withMessages(['item_key' => "Item \"{$itemName}\" sudah kamu miliki."]);
            }

            $wallet = $this->provisionWallet->execute($lockedPlayer);
            $treasury = $this->systemAccounts->treasury();
            $nowUtc = TimeHelper::nowUtc();

            $postResult = $this->ledgerService->post(
                familyId: $lockedPlayer->family_id,
                transactionType: 'shop_purchase',
                description: "Beli kosmetik toko: {$itemName}",
                idempotencyKey: "shop:buy:{$lockedPlayer->id}:{$itemKey}",
                lines: [
                    new JournalLine($wallet->financial_account_id, 'debit', $price),
                    new JournalLine($treasury->id, 'credit', $price),
                ],
                createdBy: $actor->id,
                sourceType: PlayerProfile::class,
                sourceId: $lockedPlayer->id,
                occurredAt: $nowUtc,
            );

            $owned = PlayerShopItem::query()->create([
                'family_id' => $lockedPlayer->family_id,
                'player_id' => $lockedPlayer->id,
                'item_key' => $itemKey,
                'item_type' => $itemType,
                'price_vrp' => $price,
                'financial_transaction_id' => $postResult->transaction->id,
                'purchased_at' => $nowUtc,
            ]);

            if ($itemType === 'frame') {
                $lockedPlayer->update(['equipped_frame_key' => $itemKey]);
            } else {
                $lockedPlayer->update(['equipped_theme_key' => $itemKey]);
            }

            $this->auditLogger->log(
                action: 'shop.item_purchased',
                actor: $actor,
                familyId: $lockedPlayer->family_id,
                subject: $owned,
                metadata: [
                    'player_id' => $lockedPlayer->id,
                    'item_key' => $itemKey,
                    'item_type' => $itemType,
                    'price_vrp' => $price,
                ],
                ipAddress: $ipAddress,
            );

            return $owned;
        }, 3);
    }
}
