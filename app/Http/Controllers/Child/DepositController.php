<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\EarlyWithdrawDepositAction;
use App\Domain\Finance\Actions\EnsureFamilyEconomicSettingsAction;
use App\Domain\Finance\Actions\OpenDepositAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Services\InterestCalculatorService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\OpenDepositRequest;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DepositController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly EnsureFamilyEconomicSettingsAction $familySettings,
        private readonly InterestCalculatorService $calculator,
    ) {}

    public function index(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $timezone = $family?->timezone ?? 'Asia/Jakarta';
        $wallet = $this->provisionWallet->execute($player);
        $settings = $this->familySettings->execute($family);
        $nowUtc = TimeHelper::nowUtc();

        $products = FinancialProduct::query()
            ->where('product_type', 'deposit')
            ->where('is_active', true)
            ->availableForFamily($player->family_id)
            ->orderByRaw('family_id IS NULL ASC')
            ->get()
            ->unique('tenor_days')
            ->sortBy('tenor_days')
            ->values()
            ->map(function (FinancialProduct $p): array {
                $earlyRate = $this->calculator->calculateEarlyWithdrawalRate((string) $p->annual_interest_rate);

                return [
                    'id' => $p->id,
                    'code' => $p->code,
                    'name' => $p->name,
                    'tenor_days' => (int) $p->tenor_days,
                    'annual_interest_rate' => (string) $p->annual_interest_rate,
                    'rate_percent' => $this->formatPercent((string) $p->annual_interest_rate),
                    'early_rate_percent' => $this->formatPercent($earlyRate),
                    'min_amount' => (int) $p->min_amount,
                    'min_amount_label' => CurrencyHelper::formatVrp((int) $p->min_amount),
                    'max_amount' => $p->max_amount !== null ? (int) $p->max_amount : null,
                    'is_family_custom' => $p->family_id !== null,
                ];
            });

        $deposits = Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('opened_at')
            ->get()
            ->map(function (Deposit $d) use ($nowUtc, $timezone): array {
                $principal = (int) $d->principal_amount;
                $tenor = (int) $d->tenor_days;
                $openedUtc = CarbonImmutable::instance($d->opened_at)->setTimezone('UTC');
                $endRef = match ($d->status) {
                    'withdrawn_early' => $d->early_withdrawn_at ? CarbonImmutable::instance($d->early_withdrawn_at)->setTimezone('UTC') : $nowUtc,
                    'matured' => $d->matured_at ? CarbonImmutable::instance($d->matured_at)->setTimezone('UTC') : $nowUtc,
                    default => $nowUtc,
                };
                $elapsedDays = min($tenor, intdiv(max(0, $endRef->getTimestamp() - $openedUtc->getTimestamp()), 86400));
                $remainingDays = max(0, $tenor - $elapsedDays);
                $progressPercent = $tenor > 0 ? (int) min(100, round(($elapsedDays / $tenor) * 100)) : 0;

                $effectiveRate = $d->status === 'withdrawn_early' && $d->early_withdrawal_rate !== null
                    ? (string) $d->early_withdrawal_rate
                    : (string) $d->annual_interest_rate;

                $dailyDecimal = $this->calculator->calculateDailyInterestDecimal($principal, $effectiveRate);
                $accruedSoFar = $d->status === 'active'
                    ? $this->calculator->calculateDepositInterestHalfUp($principal, $effectiveRate, $elapsedDays)
                    : (int) ($d->actual_interest ?? $d->projected_interest);

                $earlyRate = $this->calculator->calculateEarlyWithdrawalRate((string) $d->annual_interest_rate);
                $earlyInterest = $this->calculator->calculateDepositInterestHalfUp($principal, $earlyRate, $elapsedDays);

                $dailyDays = $this->selectDisplayDays($tenor, $elapsedDays);
                $dailyRows = [];
                foreach ($dailyDays as $day) {
                    $cumInterest = $this->calculator->calculateDepositInterestHalfUp($principal, $effectiveRate, $day);
                    $dailyRows[] = [
                        'day' => $day,
                        'date_label' => $openedUtc->addDays($day)->setTimezone($timezone)->format('d M Y'),
                        'daily_interest_label' => $this->formatDecimalVrp($dailyDecimal),
                        'cumulative_interest_label' => CurrencyHelper::formatVrp($cumInterest),
                        'total_balance_amount' => $principal + $cumInterest,
                        'total_balance_label' => CurrencyHelper::formatVrp($principal + $cumInterest),
                        'is_elapsed' => $day <= $elapsedDays,
                    ];
                }

                return [
                    'id' => $d->id,
                    'principal_amount' => $principal,
                    'principal_label' => CurrencyHelper::formatVrp($principal),
                    'rate_percent' => $this->formatPercent((string) $d->annual_interest_rate),
                    'early_rate_percent' => $this->formatPercent($earlyRate),
                    'early_rate_applied_percent' => $d->early_withdrawal_rate !== null ? $this->formatPercent((string) $d->early_withdrawal_rate) : null,
                    'tenor_days' => $tenor,
                    'elapsed_days' => $elapsedDays,
                    'remaining_days' => $remainingDays,
                    'progress_percent' => $progressPercent,
                    'daily_interest_label' => $this->formatDecimalVrp($dailyDecimal),
                    'accrued_so_far_label' => CurrencyHelper::formatVrp($accruedSoFar),
                    'early_interest_label' => CurrencyHelper::formatVrp($earlyInterest),
                    'early_total_payout_label' => CurrencyHelper::formatVrp($principal + $earlyInterest),
                    'projected_interest_label' => CurrencyHelper::formatVrp((int) $d->projected_interest),
                    'actual_interest_label' => $d->actual_interest !== null ? CurrencyHelper::formatVrp((int) $d->actual_interest) : null,
                    'total_payout_label' => CurrencyHelper::formatVrp($principal + (int) ($d->actual_interest ?? $d->projected_interest)),
                    'opened_at_label' => TimeHelper::formatOperational($d->opened_at, 'd M Y H:i', $timezone),
                    'maturity_at_label' => TimeHelper::formatOperational($d->maturity_at, 'd M Y H:i', $timezone),
                    'matured_at_label' => TimeHelper::formatOperational($d->matured_at, 'd M Y H:i', $timezone),
                    'early_withdrawn_at_label' => TimeHelper::formatOperational($d->early_withdrawn_at, 'd M Y H:i', $timezone),
                    'can_withdraw_early' => $d->status === 'active' && $d->maturity_at->gt($nowUtc),
                    'status' => $d->status,
                    'daily_rows' => $dailyRows,
                ];
            });

        return Inertia::render('Child/FinBank/Deposits', [
            'wallet' => [
                'balance' => (int) $wallet->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
            ],
            'allowChildDeposits' => (bool) $settings->allow_child_deposits,
            'products' => $products,
            'deposits' => $deposits,
            'penaltyPercent' => 3,
            'todayIso' => $nowUtc->toIso8601String(),
            'timezone' => $timezone,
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

    public function earlyWithdraw(Request $request, Deposit $deposit, EarlyWithdrawDepositAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null || $deposit->family_id !== $player->family_id || $deposit->player_id !== $player->id, 403);

        try {
            $result = $action->execute(
                actor: $request->user(),
                player: $player,
                deposit: $deposit,
                ipAddress: $request->ip(),
            );
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?? 'Pencairan awal tidak dapat diproses.');
        }

        $origLabel = $this->formatPercent($result['original_rate']);
        $earlyLabel = $this->formatPercent($result['early_rate']);
        $interestLabel = CurrencyHelper::formatVrp($result['actual_interest']);
        $totalLabel = CurrencyHelper::formatVrp($result['total_payout']);

        return back()->with(
            'success',
            "Deposito dicairkan lebih awal (hari ke-{$result['elapsed_days']}, bunga {$origLabel}% → {$earlyLabel}% p.a.). Total {$totalLabel} (bunga {$interestLabel}) masuk ke dompet.",
        );
    }

    /**
     * @return array<int, int>
     */
    private function selectDisplayDays(int $tenor, int $elapsedDays): array
    {
        if ($tenor <= 31) {
            return range(1, max(1, $tenor));
        }

        $days = range(1, min(7, $tenor));
        if ($elapsedDays > 7) {
            $windowStart = max(8, $elapsedDays - 2);
            $windowEnd = min($tenor, $elapsedDays + 3);
            $days = array_merge($days, range($windowStart, $windowEnd));
        }
        $days[] = $tenor;

        $unique = array_values(array_unique($days));
        sort($unique);

        return $unique;
    }

    private function formatPercent(string $decimalRate): string
    {
        return rtrim(rtrim(bcmul($decimalRate, '100', 4), '0'), '.') ?: '0';
    }

    private function formatDecimalVrp(string $decimalAmount): string
    {
        [$intPart, $fracPart] = array_pad(explode('.', $decimalAmount, 2), 2, '00');
        $formattedInt = number_format((int) $intPart, 0, ',', '.');
        $frac = str_pad(substr($fracPart, 0, 2), 2, '0');

        return "VRp{$formattedInt},{$frac}";
    }
}
