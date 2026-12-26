<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\EnsureFamilyEconomicSettingsAction;
use App\Domain\Finance\Actions\OpenDepositAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\OpenDepositRequest;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepositController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly EnsureFamilyEconomicSettingsAction $familySettings,
    ) {}

    public function index(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $wallet = $this->provisionWallet->execute($player);
        $settings = $this->familySettings->execute($family);

        $products = FinancialProduct::query()
            ->where('product_type', 'deposit')
            ->where('is_active', true)
            ->availableForFamily($player->family_id)
            ->orderByRaw('family_id IS NULL ASC')
            ->get()
            ->unique('tenor_days')
            ->sortBy('tenor_days')
            ->values()
            ->map(fn (FinancialProduct $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'tenor_days' => (int) $p->tenor_days,
                'annual_interest_rate' => (string) $p->annual_interest_rate,
                'rate_percent' => rtrim(rtrim(bcmul((string) $p->annual_interest_rate, '100', 4), '0'), '.'),
                'min_amount' => (int) $p->min_amount,
                'min_amount_label' => CurrencyHelper::formatVrp((int) $p->min_amount),
                'max_amount' => $p->max_amount !== null ? (int) $p->max_amount : null,
                'is_family_custom' => $p->family_id !== null,
            ]);

        $deposits = Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('opened_at')
            ->get()
            ->map(fn (Deposit $d) => [
                'id' => $d->id,
                'principal_amount' => (int) $d->principal_amount,
                'principal_label' => CurrencyHelper::formatVrp((int) $d->principal_amount),
                'rate_percent' => rtrim(rtrim(bcmul((string) $d->annual_interest_rate, '100', 4), '0'), '.'),
                'tenor_days' => (int) $d->tenor_days,
                'projected_interest_label' => CurrencyHelper::formatVrp((int) $d->projected_interest),
                'actual_interest_label' => $d->actual_interest !== null ? CurrencyHelper::formatVrp((int) $d->actual_interest) : null,
                'total_payout_label' => CurrencyHelper::formatVrp((int) $d->principal_amount + (int) ($d->actual_interest ?? $d->projected_interest)),
                'opened_at_label' => TimeHelper::formatOperational($d->opened_at, 'd M Y H:i', $family?->timezone),
                'maturity_at_label' => TimeHelper::formatOperational($d->maturity_at, 'd M Y H:i', $family?->timezone),
                'matured_at_label' => TimeHelper::formatOperational($d->matured_at, 'd M Y H:i', $family?->timezone),
                'status' => $d->status,
            ]);

        return Inertia::render('Child/FinBank/Deposits', [
            'wallet' => [
                'balance' => (int) $wallet->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
            ],
            'allowChildDeposits' => (bool) $settings->allow_child_deposits,
            'products' => $products,
            'deposits' => $deposits,
            'todayIso' => TimeHelper::nowUtc()->toIso8601String(),
            'timezone' => $family?->timezone ?? 'Asia/Jakarta',
        ]);
    }

    public function store(OpenDepositRequest $request, OpenDepositAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        try {
            $deposit = $action->execute(
                actor: $request->user(),
                player: $player,
                tenorDays: (int) $request->validated('tenor_days'),
                amount: (int) $request->validated('amount'),
                clientIdempotencyKey: (string) $request->validated('idempotency_key'),
                ipAddress: $request->ip(),
            );
        } catch (InsufficientBalanceException $e) {
            return back()->with('error', $e->getMessage());
        }

        $principalLabel = CurrencyHelper::formatVrp((int) $deposit->principal_amount);
        $interestLabel = CurrencyHelper::formatVrp((int) $deposit->projected_interest);

        return back()->with('success', "Deposito {$deposit->tenor_days} hari sebesar {$principalLabel} dibuka (estimasi bunga {$interestLabel} saat jatuh tempo).");
    }

    public function rejectEarlyWithdraw(Deposit $deposit): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile(request()->user());
        abort_if($player === null || $deposit->family_id !== $player->family_id || $deposit->player_id !== $player->id, 403);

        return back()->with('error', 'Dana deposito terkunci sampai tanggal jatuh tempo dan tidak dapat dicairkan lebih awal.');
    }
}
