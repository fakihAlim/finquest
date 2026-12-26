<?php

namespace App\Http\Controllers\Child;

use App\Domain\Allowance\Models\AllowancePayment;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\InterestAccrual;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinancialReportController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
    ) {}

    public function show(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $wallet = $this->provisionWallet->execute($player);
        $savings = $this->provisionSavings->execute($player);

        $walletBalance = (int) $wallet->cached_balance;
        $savingsBalance = (int) $savings->cached_balance;
        $depositBalance = (int) Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'active')
            ->sum('principal_amount');

        $totalAllowance = (int) AllowancePayment::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'paid')
            ->sum('amount');

        $savingsInterest = (int) InterestAccrual::query()
            ->where('savings_account_id', $savings->id)
            ->sum('interest_amount');

        $depositInterest = (int) Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'matured')
            ->sum('actual_interest');

        $sixMonthsAgo = TimeHelper::nowUtc()->subMonths(5)->startOfMonth();
        $monthlySeries = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $sixMonthsAgo->addMonths($i);
            $key = $month->format('Y-m');
            $monthlySeries[$key] = [
                'label' => $month->setTimezone('Asia/Jakarta')->translatedFormat('M Y'),
                'allowance' => 0,
                'interest' => 0,
            ];
        }

        AllowancePayment::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'paid')
            ->where('created_at', '>=', $sixMonthsAgo)
            ->get()
            ->each(function (AllowancePayment $payment) use (&$monthlySeries): void {
                $key = $payment->created_at->format('Y-m');
                if (isset($monthlySeries[$key])) {
                    $monthlySeries[$key]['allowance'] += (int) $payment->amount;
                }
            });

        InterestAccrual::query()
            ->where('savings_account_id', $savings->id)
            ->where('period_end', '>=', $sixMonthsAgo)
            ->get()
            ->each(function (InterestAccrual $accrual) use (&$monthlySeries): void {
                $key = $accrual->period_end->format('Y-m');
                if (isset($monthlySeries[$key])) {
                    $monthlySeries[$key]['interest'] += (int) $accrual->interest_amount;
                }
            });

        Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'matured')
            ->where('matured_at', '>=', $sixMonthsAgo)
            ->get()
            ->each(function (Deposit $deposit) use (&$monthlySeries): void {
                $key = $deposit->matured_at->format('Y-m');
                if (isset($monthlySeries[$key])) {
                    $monthlySeries[$key]['interest'] += (int) ($deposit->actual_interest ?? 0);
                }
            });

        return Inertia::render('Child/FinBank/Report', [
            'allocation' => [
                'wallet' => $walletBalance,
                'savings' => $savingsBalance,
                'deposits' => $depositBalance,
                'total_label' => CurrencyHelper::formatVrp($walletBalance + $savingsBalance + $depositBalance),
                'wallet_label' => CurrencyHelper::formatVrp($walletBalance),
                'savings_label' => CurrencyHelper::formatVrp($savingsBalance),
                'deposits_label' => CurrencyHelper::formatVrp($depositBalance),
            ],
            'income' => [
                'total_allowance_label' => CurrencyHelper::formatVrp($totalAllowance),
                'total_interest_label' => CurrencyHelper::formatVrp($savingsInterest + $depositInterest),
                'savings_interest_label' => CurrencyHelper::formatVrp($savingsInterest),
                'deposit_interest_label' => CurrencyHelper::formatVrp($depositInterest),
            ],
            'monthlySeries' => array_values($monthlySeries),
        ]);
    }
}
