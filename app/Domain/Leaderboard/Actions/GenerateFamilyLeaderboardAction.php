<?php

namespace App\Domain\Leaderboard\Actions;

use App\Domain\Allowance\Models\AllowancePayment;
use App\Domain\Family\Models\Family;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Finance\Models\InterestAccrual;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Finance\Models\Wallet;
use App\Domain\Leaderboard\Models\LeaderboardCategory;
use App\Domain\Leaderboard\Models\LeaderboardEntry;
use App\Domain\Leaderboard\Models\LeaderboardSnapshot;
use App\Domain\Player\Models\PlayerProfile;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class GenerateFamilyLeaderboardAction
{
    public function execute(Family $family, ?CarbonInterface $asOf = null): void
    {
        $cutoffUtc = $asOf
            ? CarbonImmutable::instance($asOf)->setTimezone('UTC')
            : TimeHelper::nowUtc();

        $periodKey = $cutoffUtc->setTimezone($family->timezone)->format('Y-m-d');
        $windowStart = $cutoffUtc->subDays(30);

        $players = PlayerProfile::query()
            ->where('family_id', $family->id)
            ->where('status', 'active')
            ->get();

        $categories = LeaderboardCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        if ($categories->isEmpty()) {
            return;
        }

        // Ambil data keuangan hanya milik keluarga ini.
        $wallets = Wallet::query()->where('family_id', $family->id)->get()->keyBy('player_id');
        $savings = SavingsAccount::query()->where('family_id', $family->id)->get()->keyBy('player_id');
        $activeDepositsByPlayer = Deposit::query()
            ->where('family_id', $family->id)
            ->where('status', 'active')
            ->selectRaw('player_id, SUM(principal_amount) AS total_deposit')
            ->groupBy('player_id')
            ->pluck('total_deposit', 'player_id');

        $allowanceByPlayer = AllowancePayment::query()
            ->where('family_id', $family->id)
            ->where('status', 'paid')
            ->where('created_at', '>=', $windowStart)
            ->selectRaw('player_id, SUM(amount) AS total_allowance')
            ->groupBy('player_id')
            ->pluck('total_allowance', 'player_id');

        foreach ($categories as $category) {
            $rows = [];

            foreach ($players as $player) {
                $walletBal = (int) ($wallets->get($player->id)?->cached_balance ?? 0);
                $savingModel = $savings->get($player->id);
                $savingsBal = (int) ($savingModel?->cached_balance ?? 0);
                $depositBal = (int) ($activeDepositsByPlayer[$player->id] ?? 0);

                if ($category->code === 'finance_genius') {
                    $score = (string) ((int) $player->total_xp);
                    $rows[] = [
                        'player_id' => $player->id,
                        'score_numeric' => number_format((float) $score, 4, '.', ''),
                        'tie_breaker' => (int) $player->current_level,
                        'display_value' => ((int) $player->total_xp).' XP',
                    ];
                } elseif ($category->code === 'wealth_champion') {
                    $wealth = $walletBal + $savingsBal + $depositBal;
                    $rows[] = [
                        'player_id' => $player->id,
                        'score_numeric' => number_format((float) $wealth, 4, '.', ''),
                        'tie_breaker' => $savingsBal + $depositBal,
                        'display_value' => CurrencyHelper::formatVrp($wealth),
                    ];
                } elseif ($category->code === 'smart_saver') {
                    $allowanceTotal = (int) ($allowanceByPlayer[$player->id] ?? 0);

                    $depositTxQuery = FinancialTransaction::query()
                        ->with('entries')
                        ->where('family_id', $family->id)
                        ->where('source_type', PlayerProfile::class)
                        ->where('source_id', $player->id)
                        ->where('status', 'posted')
                        ->where('occurred_at', '>=', $windowStart);

                    $netSavingsIn = 0;
                    $activeDays = [];

                    foreach ((clone $depositTxQuery)->whereIn('transaction_type', ['savings_deposit', 'savings_withdrawal'])->get() as $tx) {
                        $amount = (int) $tx->entries->where('entry_type', 'credit')->sum('amount');
                        if ($tx->transaction_type === 'savings_deposit') {
                            $netSavingsIn += $amount;
                            $activeDays[$tx->occurred_at->setTimezone($family->timezone)->format('Y-m-d')] = true;
                        } else {
                            $netSavingsIn -= $amount;
                        }
                    }

                    $savingsInterest = $savingModel
                        ? (int) InterestAccrual::query()
                            ->where('savings_account_id', $savingModel->id)
                            ->where('period_end', '>=', $windowStart)
                            ->sum('interest_amount')
                        : 0;

                    $netGrowth = max(0, $netSavingsIn + $savingsInterest);
                    $ratio = $allowanceTotal > 0
                        ? bcdiv(bcmul((string) $netGrowth, '100', 8), (string) $allowanceTotal, 4)
                        : '0.0000';

                    $rows[] = [
                        'player_id' => $player->id,
                        'score_numeric' => $ratio,
                        'tie_breaker' => count($activeDays),
                        'display_value' => rtrim(rtrim($ratio, '0'), '.').'%',
                    ];
                }
            }

            usort($rows, function (array $a, array $b): int {
                $cmp = bccomp($b['score_numeric'], $a['score_numeric'], 4);
                if ($cmp !== 0) {
                    return $cmp;
                }
                if ($b['tie_breaker'] !== $a['tie_breaker']) {
                    return $b['tie_breaker'] <=> $a['tie_breaker'];
                }

                return $a['player_id'] <=> $b['player_id'];
            });

            DB::transaction(function () use ($family, $category, $periodKey, $cutoffUtc, $rows): void {
                $snapshot = LeaderboardSnapshot::query()->updateOrCreate(
                    [
                        'family_id' => $family->id,
                        'leaderboard_category_id' => $category->id,
                        'period_key' => $periodKey,
                    ],
                    [
                        'calculated_at' => $cutoffUtc,
                    ],
                );

                LeaderboardEntry::query()->where('leaderboard_snapshot_id', $snapshot->id)->delete();

                foreach ($rows as $idx => $row) {
                    LeaderboardEntry::query()->create([
                        'leaderboard_snapshot_id' => $snapshot->id,
                        'family_id' => $family->id,
                        'player_id' => $row['player_id'],
                        'rank' => $idx + 1,
                        'score_numeric' => $row['score_numeric'],
                        'tie_breaker' => $row['tie_breaker'],
                        'display_value' => $row['display_value'],
                    ]);
                }
            });
        }
    }
}
