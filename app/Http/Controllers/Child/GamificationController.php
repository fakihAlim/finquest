<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Gamification\Models\Achievement;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Gamification\Models\XpTransaction;
use App\Domain\Gamification\Services\AchievementService;
use App\Domain\Gamification\Services\LevelCalculatorService;
use App\Domain\Gamification\Services\PlayerXpBalanceService;
use App\Domain\Leaderboard\Actions\GenerateFamilyLeaderboardAction;
use App\Domain\Leaderboard\Models\LeaderboardCategory;
use App\Domain\Leaderboard\Models\LeaderboardSnapshot;
use App\Domain\Quest\Models\PlayerQuest;
use App\Domain\Quest\Services\QuestService;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GamificationController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly QuestService $questService,
        private readonly AchievementService $achievementService,
        private readonly LevelCalculatorService $levelCalculator,
        private readonly PlayerXpBalanceService $xpBalance,
    ) {}

    public function quests(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $this->questService->ensureActiveQuestsForPlayer($player);

        $dailyPeriod = $this->questService->periodKey('daily', $family->timezone);
        $weeklyPeriod = $this->questService->periodKey('weekly', $family->timezone);

        $playerQuests = PlayerQuest::query()
            ->with('quest')
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->whereIn('period_key', [$dailyPeriod, $weeklyPeriod, 'special'])
            ->get()
            ->filter(fn (PlayerQuest $pq) => $pq->quest !== null && $pq->quest->is_active)
            ->map(function (PlayerQuest $pq): array {
                [$actionUrl, $actionLabel] = match ($pq->quest->rule_type) {
                    'complete_lesson' => [route('play.learning.index'), 'Buka Pelajaran'],
                    'complete_module' => [route('play.learning.index'), 'Buka Modul'],
                    'pass_quiz' => [route('play.learning.index'), 'Kerjakan Kuis'],
                    'savings_deposit' => [route('play.finbank.savings'), 'Setor Tabungan'],
                    'open_deposit' => [route('play.finbank.deposits'), 'Buka Deposito'],
                    default => [route('play.world'), 'Kerjakan di Peta'],
                };

                return [
                    'id' => $pq->id,
                    'title' => $pq->quest->title,
                    'description' => $pq->quest->description,
                    'frequency' => $pq->quest->frequency,
                    'rule_type' => $pq->quest->rule_type,
                    'action_url' => $actionUrl,
                    'action_label' => $actionLabel,
                    'progress_value' => (int) $pq->progress_value,
                    'target_value' => (int) $pq->target_value,
                    'progress_percent' => $pq->target_value > 0
                        ? (int) min(100, round(($pq->progress_value / $pq->target_value) * 100))
                        : 0,
                    'xp_reward' => (int) $pq->quest->xp_reward,
                    'vrp_reward' => (int) $pq->quest->vrp_reward,
                    'vrp_reward_label' => $pq->quest->vrp_reward > 0 ? CurrencyHelper::formatVrp((int) $pq->quest->vrp_reward) : null,
                    'status' => $pq->status,
                ];
            })
            ->values();

        $xp = $this->xpBalance->summary($player);

        return Inertia::render('Child/Quests/Index', [
            'daily' => $playerQuests->where('frequency', 'daily')->values()->all(),
            'weekly' => $playerQuests->where('frequency', 'weekly')->values()->all(),
            'special' => $playerQuests->where('frequency', 'special')->values()->all(),
            'levelInfo' => $this->levelCalculator->describe($xp['total_xp']),
            'totalXp' => $xp['total_xp'],
            'availableXp' => $xp['available_xp'],
            'spentXp' => $xp['spent_xp'],
        ]);
    }

    public function claimQuest(Request $request, PlayerQuest $playerQuest): RedirectResponse
    {
        Gate::authorize('claim', $playerQuest);

        $player = $this->familyContext->activePlayerProfile($request->user());
        $beforeXp = (int) ($player?->total_xp ?? 0);
        $beforeLevel = (int) ($player?->current_level ?? 1);
        $beforeBadges = $player ? PlayerAchievement::query()->where('player_id', $player->id)->count() : 0;

        $claimed = $this->questService->claimReward($request->user(), $playerQuest, $request->ip());
        $claimed->loadMissing('quest');

        $parts = ["Hadiah misi \"{$claimed->quest->title}\" diklaim!"];
        if ($player) {
            $after = $player->fresh();
            $deltaXp = (int) $after->total_xp - $beforeXp;
            if ($deltaXp > 0) {
                $parts[] = "+{$deltaXp} XP.";
            }
            if ((int) $claimed->quest->vrp_reward > 0) {
                $parts[] = '+'.CurrencyHelper::formatVrp((int) $claimed->quest->vrp_reward).'.';
            }
            if ((int) $after->current_level > $beforeLevel) {
                $parts[] = "Naik ke Level {$after->current_level}!";
            }
            $newBadges = PlayerAchievement::query()->where('player_id', $player->id)->count() - $beforeBadges;
            if ($newBadges > 0) {
                $parts[] = "{$newBadges} badge baru terbuka!";
            }
        }

        return back()->with('success', implode(' ', $parts));
    }

    public function achievements(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $this->achievementService->evaluateForPlayer($player);
        $family = $this->familyContext->activeFamily($request->user());
        $metrics = $this->achievementService->collectMetrics($player->fresh());
        $xp = $this->xpBalance->summary($player->fresh());

        $awards = PlayerAchievement::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->get()
            ->keyBy('achievement_id');

        $achievements = Achievement::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(function (Achievement $ach) use ($awards, $family, $metrics): array {
                $award = $awards->get($ach->id);
                $target = max(1, (int) $ach->criteria_value);
                $current = (int) ($metrics[$ach->criteria_type] ?? 0);
                $progressPercent = $award !== null ? 100 : (int) min(100, round(($current / $target) * 100));

                return [
                    'id' => $ach->id,
                    'title' => $ach->title,
                    'description' => $ach->description,
                    'badge_color' => $ach->badge_color,
                    'is_unlocked' => $award !== null,
                    'current_value' => min($current, $target),
                    'target_value' => $target,
                    'progress_percent' => $progressPercent,
                    'awarded_at_label' => $award ? TimeHelper::formatOperational($award->awarded_at, 'd M Y', $family?->timezone) : null,
                ];
            });

        $recentXp = XpTransaction::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('created_at')
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (XpTransaction $tx) => [
                'id' => $tx->id,
                'amount' => (int) $tx->amount,
                'reason' => $tx->reason,
                'created_at_label' => TimeHelper::formatOperational($tx->created_at, 'd M Y H:i', $family?->timezone),
            ]);

        return Inertia::render('Child/Achievements/Index', [
            'levelInfo' => $this->levelCalculator->describe($xp['total_xp']),
            'totalXp' => $xp['total_xp'],
            'availableXp' => $xp['available_xp'],
            'spentXp' => $xp['spent_xp'],
            'achievements' => $achievements,
            'unlockedCount' => $awards->count(),
            'totalCount' => $achievements->count(),
            'recentXp' => $recentXp,
        ]);
    }

    public function leaderboard(Request $request, GenerateFamilyLeaderboardAction $generator): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $periodKey = TimeHelper::nowUtc()->setTimezone($family->timezone)->format('Y-m-d');

        // Refresh snapshot harian hanya untuk keluarga pemain saat ini.
        $generator->execute($family);

        $categories = LeaderboardCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $snapshots = LeaderboardSnapshot::query()
            ->with(['entries.player'])
            ->where('family_id', $family->id)
            ->where('period_key', $periodKey)
            ->get()
            ->keyBy('leaderboard_category_id');

        $boards = $categories->map(function (LeaderboardCategory $cat) use ($snapshots, $player): array {
            $snapshot = $snapshots->get($cat->id);

            return [
                'id' => $cat->id,
                'code' => $cat->code,
                'title' => $cat->title,
                'description' => $cat->description,
                'entries' => $snapshot
                    ? $snapshot->entries
                        ->where('family_id', $player->family_id)
                        ->values()
                        ->map(fn ($entry) => [
                            'rank' => (int) $entry->rank,
                            'player_id' => (int) $entry->player_id,
                            'display_name' => $entry->player?->display_name ?? '-',
                            'avatar_key' => $entry->player?->avatar_key ?? 'penjelajah_1',
                            'level' => (int) ($entry->player?->current_level ?? 1),
                            'display_value' => $entry->display_value,
                            'is_me' => (int) $entry->player_id === (int) $player->id,
                        ])->all()
                    : [],
            ];
        })->values()->all();

        return Inertia::render('Child/Leaderboard/Index', [
            'familyName' => $family->name,
            'periodKey' => $periodKey,
            'boards' => $boards,
            'avatars' => config('finquest.avatars', []),
        ]);
    }
}
