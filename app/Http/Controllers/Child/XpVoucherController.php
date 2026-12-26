<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Gamification\Actions\RedeemXpVoucherAction;
use App\Domain\Gamification\Models\XpRedemption;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class XpVoucherController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
    ) {}

    public function index(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $wallet = $this->provisionWallet->execute($player);

        $spentXp = (int) XpRedemption::query()
            ->where('player_id', $player->id)
            ->sum('xp_spent');
        $totalXp = (int) $player->total_xp;
        $availableXp = max(0, $totalXp - $spentXp);

        $history = XpRedemption::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (XpRedemption $row) => [
                'id' => $row->id,
                'voucher_code' => $row->voucher_code,
                'xp_spent' => (int) $row->xp_spent,
                'vrp_amount' => (int) $row->vrp_amount,
                'vrp_label' => CurrencyHelper::formatVrp((int) $row->vrp_amount),
                'created_at_label' => TimeHelper::formatOperational($row->created_at, 'd M Y H:i', $family?->timezone),
            ]);

        return Inertia::render('Child/Vouchers/Index', [
            'xp' => [
                'total_xp' => $totalXp,
                'spent_xp' => $spentXp,
                'available_xp' => $availableXp,
                'max_redeemable_xp' => intdiv($availableXp, RedeemXpVoucherAction::XP_STEP) * RedeemXpVoucherAction::XP_STEP,
                'current_level' => (int) $player->current_level,
            ],
            'rate' => [
                'xp_step' => RedeemXpVoucherAction::XP_STEP,
                'vrp_per_step' => RedeemXpVoucherAction::VRP_PER_STEP,
                'vrp_per_step_label' => CurrencyHelper::formatVrp(RedeemXpVoucherAction::VRP_PER_STEP),
            ],
            'wallet' => [
                'balance' => (int) $wallet->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
            ],
            'history' => $history,
        ]);
    }

    public function redeem(Request $request, RedeemXpVoucherAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $validated = $request->validate([
            'xp_amount' => ['required', 'integer', 'min:100', 'max:1000000'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ], [
            'xp_amount.required' => 'Jumlah XP yang ditukar wajib diisi.',
            'xp_amount.min' => 'Minimal penukaran adalah 100 XP.',
        ]);

        $redemption = $action->execute(
            actor: $request->user(),
            player: $player,
            xpAmount: (int) $validated['xp_amount'],
            clientIdempotencyKey: (string) $validated['idempotency_key'],
            ipAddress: $request->ip(),
        );

        $vrpLabel = CurrencyHelper::formatVrp((int) $redemption->vrp_amount);

        return back()->with('success', "Berhasil! Voucher {$redemption->voucher_code} ({$redemption->xp_spent} XP) ditukar menjadi {$vrpLabel} ke Dompetmu!");
    }
}
