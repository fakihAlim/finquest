<?php

namespace App\Domain\Gamification\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Gamification\Models\Achievement;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Models\PlayerQuest;
use App\Support\TimeHelper;
use Illuminate\Database\UniqueConstraintViolationException;

class AchievementService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array<int, Achievement>
     */
    public function evaluateForPlayer(PlayerProfile $player): array
    {
        $freshPlayer = $player->fresh();
        if ($freshPlayer === null) {
            return [];
        }

        $alreadyAwardedIds = PlayerAchievement::query()
            ->where('player_id', $freshPlayer->id)
            ->pluck('achievement_id')
            ->all();

        $pending = Achievement::query()
            ->where('is_active', true)
            ->when($alreadyAwardedIds !== [], fn ($q) => $q->whereNotIn('id', $alreadyAwardedIds))
            ->get();

        if ($pending->isEmpty()) {
            return [];
        }

        $metrics = $this->collectMetrics($freshPlayer);
        $unlocked = [];

        foreach ($pending as $achievement) {
            $actual = $metrics[$achievement->criteria_type] ?? 0;
            if ($actual < (int) $achievement->criteria_value) {
                continue;
            }

            try {
                $award = PlayerAchievement::query()->create([
                    'family_id' => $freshPlayer->family_id,
                    'player_id' => $freshPlayer->id,
                    'achievement_id' => $achievement->id,
                    'awarded_at' => TimeHelper::nowUtc(),
                ]);

                AppNotification::query()->create([
                    'family_id' => $freshPlayer->family_id,
                    'user_id' => $freshPlayer->user_id,
                    'type' => 'achievement_unlocked',
                    'title' => 'Pencapaian Baru!',
                    'body' => "Selamat! Kamu meraih badge \"{$achievement->title}\".",
                    'data' => ['achievement_id' => $achievement->id, 'award_id' => $award->id],
                ]);

                $this->auditLogger->log(
                    action: 'achievement.awarded',
                    actor: null,
                    familyId: $freshPlayer->family_id,
                    subject: $achievement,
                    metadata: ['player_id' => $freshPlayer->id, 'code' => $achievement->code],
                );

                $unlocked[] = $achievement;
            } catch (UniqueConstraintViolationException) {
                // Idempotent: badge hanya boleh diberikan sekali per anak.
            }
        }

        return $unlocked;
    }

    /**
     * @return array<string, int>
     */
    private function collectMetrics(PlayerProfile $player): array
    {
        return [
            'lessons_completed' => LearningProgress::query()
                ->where('player_id', $player->id)
                ->where('status', 'completed')
                ->count(),
            'quizzes_passed' => QuizAttempt::query()
                ->where('player_id', $player->id)
                ->where('is_passed', true)
                ->distinct('quiz_id')
                ->count('quiz_id'),
            'perfect_quiz' => QuizAttempt::query()
                ->where('player_id', $player->id)
                ->where('is_perfect', true)
                ->count(),
            'savings_deposit_count' => FinancialTransaction::query()
                ->where('family_id', $player->family_id)
                ->where('transaction_type', 'savings_deposit')
                ->where('source_type', PlayerProfile::class)
                ->where('source_id', $player->id)
                ->where('status', 'posted')
                ->count(),
            'deposit_opened_count' => Deposit::query()
                ->where('family_id', $player->family_id)
                ->where('player_id', $player->id)
                ->count(),
            'quests_completed' => PlayerQuest::query()
                ->where('player_id', $player->id)
                ->whereIn('status', ['completed', 'rewarded'])
                ->count(),
            'total_xp' => (int) $player->total_xp,
        ];
    }
}
