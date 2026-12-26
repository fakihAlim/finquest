<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\InterestAccrual;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinBankController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
    ) {}

    public function overview(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $wallet = $this->provisionWallet->execute($player);
        $savings = $this->provisionSavings->execute($player);

        $activeDepositsQuery = Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'active');

        $activeDepositsCount = (clone $activeDepositsQuery)->count();
        $activeDepositsTotal = (int) (clone $activeDepositsQuery)->sum('principal_amount');

        $totalInterestEarned = (int) InterestAccrual::query()
            ->where('savings_account_id', $savings->id)
            ->sum('interest_amount')
            + (int) Deposit::query()
                ->where('family_id', $player->family_id)
                ->where('player_id', $player->id)
                ->where('status', 'matured')
                ->sum('actual_interest');

        $totalAssets = (int) $wallet->cached_balance + (int) $savings->cached_balance + $activeDepositsTotal;

        return Inertia::render('Child/FinBank/Overview', [
            'player' => [
                'display_name' => $player->display_name,
                'avatar_key' => $player->avatar_key,
            ],
            'summary' => [
                'total_assets' => $totalAssets,
                'total_assets_label' => CurrencyHelper::formatVrp($totalAssets),
                'wallet_balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
                'savings_balance_label' => CurrencyHelper::formatVrp((int) $savings->cached_balance),
                'savings_rate_percent' => rtrim(rtrim(bcmul((string) $savings->interest_rate, '100', 4), '0'), '.'),
                'active_deposits_count' => $activeDepositsCount,
                'active_deposits_label' => CurrencyHelper::formatVrp($activeDepositsTotal),
                'total_interest_label' => CurrencyHelper::formatVrp($totalInterestEarned),
            ],
            'avatars' => config('finquest.avatars', []),
        ]);
    }
}
