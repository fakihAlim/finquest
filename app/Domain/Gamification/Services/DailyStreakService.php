<?php

namespace App\Domain\Gamification\Services;

use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Finance\Models\SimulatedExpense;
use App\Domain\Gamification\Models\PlayerDailyChallenge;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Models\PlayerQuest;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;

class DailyStreakService
{
    /**
     * @return array{current_streak: int, active_today: bool}
     */
    public function summary(PlayerProfile $player, string $timezone = 'Asia/Jakarta'): array
    {
        $sinceUtc = TimeHelper::nowUtc()->subDays(90);
        $dates = [];

        $addDates = function (iterable $timestamps) use (&$dates, $timezone): void {
            foreach ($timestamps as $ts) {
                if ($ts === null) {
                    continue;
                }
                $key = CarbonImmutable::parse($ts, 'UTC')->setTimezone($timezone)->format('Y-m-d');
                $dates[$key] = true;
            }
        };

        $addDates(LearningProgress::query()
            ->where('player_id', $player->id)
            ->where('status', 'completed')
            ->where('completed_at', '>=', $sinceUtc)
            ->pluck('completed_at'));

        $addDates(QuizAttempt::query()
            ->where('player_id', $player->id)
            ->where('submitted_at', '>=', $sinceUtc)
            ->pluck('submitted_at'));

        $addDates(PlayerQuest::query()
            ->where('player_id', $player->id)
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $sinceUtc)
            ->pluck('completed_at'));

        $addDates(PlayerDailyChallenge::query()
            ->where('player_id', $player->id)
            ->where('answered_at', '>=', $sinceUtc)
            ->pluck('answered_at'));

        $addDates(SimulatedExpense::query()
            ->where('player_id', $player->id)
            ->where('spent_at', '>=', $sinceUtc)
            ->pluck('spent_at'));

        $addDates(FinancialTransaction::query()
            ->where('family_id', $player->family_id)
            ->where('transaction_type', 'savings_deposit')
            ->where('source_type', PlayerProfile::class)
            ->where('source_id', $player->id)
            ->where('status', 'posted')
            ->where('occurred_at', '>=', $sinceUtc)
            ->pluck('occurred_at'));

        $today = TimeHelper::nowUtc()->setTimezone($timezone)->startOfDay();
        $todayKey = $today->format('Y-m-d');
        $activeToday = isset($dates[$todayKey]);

        $cursor = $activeToday ? $today : $today->subDay();
        $streak = 0;

        while (isset($dates[$cursor->format('Y-m-d')])) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return [
            'current_streak' => $streak,
            'active_today' => $activeToday,
        ];
    }
}
