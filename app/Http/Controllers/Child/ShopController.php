<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Gamification\Actions\PurchaseShopItemAction;
use App\Domain\Gamification\Models\PlayerShopItem;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
    ) {}

    public function index(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $wallet = $this->provisionWallet->execute($player);
        $ownedKeys = PlayerShopItem::query()
            ->where('player_id', $player->id)
            ->pluck('item_key')
            ->all();

        $items = collect(config('finquest_shop.items', []))
            ->map(function (array $item) use ($ownedKeys, $player, $wallet): array {
                $isOwned = in_array($item['key'], $ownedKeys, true);
                $isEquipped = $item['type'] === 'frame'
                    ? $player->equipped_frame_key === $item['key']
                    : $player->equipped_theme_key === $item['key'];

                return [
                    ...$item,
                    'price_label' => CurrencyHelper::formatVrp((int) $item['price_vrp']),
                    'is_owned' => $isOwned,
                    'is_equipped' => $isEquipped,
                    'can_afford' => (int) $wallet->cached_balance >= (int) $item['price_vrp'],
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Child/Shop/Index', [
            'player' => [
                'display_name' => $player->display_name,
                'avatar_key' => $player->avatar_key,
                'equipped_frame_key' => $player->equipped_frame_key,
                'equipped_theme_key' => $player->equipped_theme_key,
            ],
            'wallet' => [
                'balance' => (int) $wallet->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
            ],
            'items' => $items,
            'avatars' => config('finquest.avatars', []),
        ]);
    }

    public function purchase(Request $request, PurchaseShopItemAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403);

        $validated = $request->validate([
            'item_key' => ['required', 'string', 'max:40'],
        ]);

        try {
            $action->execute($request->user(), $player, (string) $validated['item_key'], $request->ip());
        } catch (InsufficientBalanceException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?? 'Pembelian gagal.');
        }

        return back()->with('success', 'Item kosmetik berhasil dibeli dan langsung dipakai!');
    }

    public function equip(Request $request): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403);

        $validated = $request->validate([
            'item_type' => ['required', 'in:frame,theme'],
            'item_key' => ['nullable', 'string', 'max:40'],
        ]);

        $key = $validated['item_key'] ? trim($validated['item_key']) : null;
        if ($key !== null) {
            $owned = PlayerShopItem::query()
                ->where('player_id', $player->id)
                ->where('item_key', $key)
                ->where('item_type', $validated['item_type'])
                ->exists();
            abort_unless($owned, 403, 'Item belum dimiliki.');
        }

        if ($validated['item_type'] === 'frame') {
            $player->update(['equipped_frame_key' => $key]);
        } else {
            $player->update(['equipped_theme_key' => $key]);
        }

        return back()->with('success', 'Tampilan berhasil diperbarui.');
    }
}
