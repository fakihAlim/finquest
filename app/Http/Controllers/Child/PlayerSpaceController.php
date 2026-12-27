<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Models\FamilyReward;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\SavingsGoal;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Gamification\Models\PlayerDailyChallenge;
use App\Domain\Gamification\Services\DailyStreakService;
use App\Domain\Gamification\Services\LevelCalculatorService;
use App\Domain\Gamification\Services\PlayerXpBalanceService;
use App\Domain\Gamification\Services\XpService;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Notification\Services\FamilyNotifier;
use App\Domain\Player\Actions\UpdatePlayerProfileAction;
use App\Domain\Quest\Models\PlayerQuest;
use App\Domain\Quest\Services\QuestService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\UpdateOwnProfileRequest;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PlayerSpaceController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
        private readonly LevelCalculatorService $levelCalculator,
        private readonly QuestService $questService,
        private readonly PlayerXpBalanceService $xpBalance,
        private readonly DailyStreakService $streakService,
    ) {}

    public function home(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $timezone = $family?->timezone ?? 'Asia/Jakarta';
        $wallet = $this->provisionWallet->execute($player);
        $savings = $this->provisionSavings->execute($player);
        $activeDepositsTotal = (int) Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'active')
            ->sum('principal_amount');

        $totalLessons = LearningLesson::query()
            ->where('is_published', true)
            ->whereHas('module', fn ($m) => $m->where('is_published', true)->visibleToFamily($player->family_id))
            ->count();
        $completedLessons = LearningProgress::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'completed')
            ->count();

        $this->questService->ensureActiveQuestsForPlayer($player);
        $dailyKey = $this->questService->periodKey('daily', $timezone);
        $weeklyKey = $this->questService->periodKey('weekly', $timezone);
        $activeQuestsCount = PlayerQuest::query()
            ->where('player_id', $player->id)
            ->whereIn('period_key', [$dailyKey, $weeklyKey, 'special'])
            ->whereIn('status', ['active', 'completed'])
            ->count();
        $claimableQuestsCount = PlayerQuest::query()
            ->where('player_id', $player->id)
            ->whereIn('period_key', [$dailyKey, $weeklyKey, 'special'])
            ->where('status', 'completed')
            ->count();
        $achievementsCount = PlayerAchievement::query()
            ->where('player_id', $player->id)
            ->count();

        $savingsGoals = SavingsGoal::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'active')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(function (SavingsGoal $g) use ($savings): array {
                $target = (int) $g->target_amount;
                $bal = (int) $savings->cached_balance;

                return [
                    'id' => $g->id,
                    'title' => $g->title,
                    'target_label' => CurrencyHelper::formatVrp($target),
                    'shortfall_label' => CurrencyHelper::formatVrp(max(0, $target - $bal)),
                    'progress_percent' => $target > 0 ? (int) min(100, round(($bal / $target) * 100)) : 0,
                ];
            });

        $familyRewards = FamilyReward::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'active')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(function (FamilyReward $r) use ($savings, $player, $completedLessons): array {
                $cur = match ($r->target_type) {
                    'savings_balance' => (int) $savings->cached_balance,
                    'total_xp' => (int) $player->total_xp,
                    'lessons_completed' => $completedLessons,
                    default => 0,
                };
                $target = (int) $r->target_value;

                return [
                    'id' => $r->id,
                    'title' => $r->title,
                    'description' => $r->description,
                    'progress_percent' => $target > 0 ? (int) min(100, round(($cur / $target) * 100)) : 0,
                    'target_label' => $r->target_type === 'savings_balance' ? CurrencyHelper::formatVrp($target) : (string) $target,
                    'is_reached' => $cur >= $target,
                    'is_requested' => $r->requested_at !== null,
                ];
            });

        $xp = $this->xpBalance->summary($player);
        $streak = $this->streakService->summary($player, $timezone);
        $dailyChallenge = $this->buildDailyChallengePayload($player, $timezone);

        $themeItem = $player->equipped_theme_key
            ? collect(config('finquest_shop.items', []))->firstWhere('key', $player->equipped_theme_key)
            : null;

        return Inertia::render('Child/Home', [
            'player' => [
                'id' => $player->id,
                'display_name' => $player->display_name,
                'login_username' => $player->login_username,
                'avatar_key' => $player->avatar_key,
                'equipped_frame_key' => $player->equipped_frame_key,
                'equipped_theme_bg' => $themeItem['banner_bg'] ?? null,
                'total_xp' => $xp['total_xp'],
                'available_xp' => $xp['available_xp'],
                'spent_xp' => $xp['spent_xp'],
                'current_level' => $player->current_level,
            ],
            'streak' => $streak,
            'dailyChallenge' => $dailyChallenge,
            'levelInfo' => $this->levelCalculator->describe($xp['total_xp']),
            'wallet' => [
                'balance' => (int) $wallet->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
            ],
            'banking' => [
                'savings_label' => CurrencyHelper::formatVrp((int) $savings->cached_balance),
                'deposits_label' => CurrencyHelper::formatVrp($activeDepositsTotal),
            ],
            'learning' => [
                'completed_lessons' => $completedLessons,
                'total_lessons' => $totalLessons,
            ],
            'gamification' => [
                'active_quests' => $activeQuestsCount,
                'claimable_quests' => $claimableQuestsCount,
                'achievements_count' => $achievementsCount,
            ],
            'savingsGoals' => $savingsGoals,
            'familyRewards' => $familyRewards,
            'familyName' => $family?->name,
            'avatars' => config('finquest.avatars', []),
        ]);
    }

    public function answerDailyChallenge(Request $request, XpService $xpService): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403);

        $family = $this->familyContext->activeFamily($request->user());
        $timezone = $family?->timezone ?? 'Asia/Jakarta';
        $today = TimeHelper::nowUtc()->setTimezone($timezone);
        $todayDate = $today->format('Y-m-d');
        $scenario = $this->pickDailyScenario($today->dayOfYear);

        $validKeys = array_column($scenario['options'], 'key');
        $validated = $request->validate([
            'selected_option' => ['required', 'string', 'in:'.implode(',', $validKeys)],
        ], [
            'selected_option.required' => 'Pilih salah satu jawaban terlebih dahulu.',
        ]);

        $selected = (string) $validated['selected_option'];
        $isCorrect = $selected === $scenario['correct_option'];
        $xpReward = $isCorrect ? (int) config('finquest_daily_challenges.xp_reward', 10) : 0;

        try {
            DB::transaction(function () use ($player, $todayDate, $scenario, $selected, $isCorrect, $xpReward, $xpService): void {
                $challenge = PlayerDailyChallenge::query()->create([
                    'family_id' => $player->family_id,
                    'player_id' => $player->id,
                    'challenge_date' => $todayDate,
                    'scenario_key' => $scenario['key'],
                    'selected_option' => $selected,
                    'is_correct' => $isCorrect,
                    'xp_awarded' => $xpReward,
                    'answered_at' => TimeHelper::nowUtc(),
                ]);

                if ($xpReward > 0) {
                    $xpService->award(
                        player: $player,
                        amount: $xpReward,
                        sourceType: PlayerDailyChallenge::class,
                        sourceId: $challenge->id,
                        reason: 'Tebak Pilihan Hari Ini benar',
                        idempotencyKey: "daily_challenge:{$player->id}:{$todayDate}",
                    );
                }
            });
        } catch (UniqueConstraintViolationException) {
            return back()->with('error', 'Tebak Pilihan Hari Ini sudah kamu jawab.');
        }

        $msg = $isCorrect
            ? "Jawaban tepat! +{$xpReward} XP diperoleh."
            : 'Belum tepat, baca penjelasannya dan coba lagi besok!';

        return back()->with('success', $msg);
    }

    public function requestReward(Request $request, FamilyReward $reward, FamilyNotifier $notifier): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null || (int) $reward->family_id !== (int) $player->family_id || (int) $reward->player_id !== (int) $player->id, 403);

        if ($reward->status !== 'active') {
            return back()->with('error', 'Hadiah ini sudah dipenuhi.');
        }
        if ($reward->requested_at !== null) {
            return back()->with('error', 'Permintaan hadiah ini sudah dikirim ke orang tua.');
        }

        $savings = $this->provisionSavings->execute($player);
        $completedLessons = LearningProgress::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'completed')
            ->count();

        $cur = match ($reward->target_type) {
            'savings_balance' => (int) $savings->cached_balance,
            'total_xp' => (int) $player->total_xp,
            'lessons_completed' => $completedLessons,
            default => 0,
        };

        if ($cur < (int) $reward->target_value) {
            return back()->with('error', 'Target hadiah belum tercapai sepenuhnya.');
        }

        $reward->update(['requested_at' => TimeHelper::nowUtc()]);

        $notifier->notifyParents(
            familyId: (int) $player->family_id,
            type: 'reward_requested',
            title: 'Permintaan Klaim Hadiah',
            body: "{$player->display_name} telah mencapai target hadiah \"{$reward->title}\" dan meminta klaim hadiah!",
            data: ['reward_id' => $reward->id, 'player_id' => $player->id],
        );

        return back()->with('success', "Permintaan hadiah \"{$reward->title}\" sudah dikirim ke orang tua!");
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildDailyChallengePayload($player, string $timezone): ?array
    {
        $scenarios = config('finquest_daily_challenges.scenarios', []);
        if ($scenarios === []) {
            return null;
        }

        $today = TimeHelper::nowUtc()->setTimezone($timezone);
        $todayDate = $today->format('Y-m-d');
        $scenario = $this->pickDailyScenario($today->dayOfYear);

        $existing = PlayerDailyChallenge::query()
            ->where('player_id', $player->id)
            ->whereDate('challenge_date', $todayDate)
            ->first();

        $payload = [
            'date' => $todayDate,
            'question' => $scenario['question'],
            'options' => $scenario['options'],
            'xp_reward' => (int) config('finquest_daily_challenges.xp_reward', 25),
            'submit_url' => route('play.daily-challenge.answer'),
            'answered' => $existing !== null,
        ];

        if ($existing !== null) {
            $payload['selected_option'] = $existing->selected_option;
            $payload['is_correct'] = (bool) $existing->is_correct;
            $payload['xp_awarded'] = (int) $existing->xp_awarded;
            $payload['correct_option'] = $scenario['correct_option'];
            $payload['explanation'] = $scenario['explanation'];
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function pickDailyScenario(int $dayOfYear): array
    {
        $scenarios = config('finquest_daily_challenges.scenarios', []);

        return $scenarios[$dayOfYear % count($scenarios)];
    }

    public function editProfile(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        Gate::authorize('updateOwnProfile', $player);

        return Inertia::render('Child/Profile', [
            'player' => [
                'id' => $player->id,
                'display_name' => $player->display_name,
                'login_username' => $player->login_username,
                'avatar_key' => $player->avatar_key,
                'total_xp' => $player->total_xp,
                'current_level' => $player->current_level,
            ],
            'avatars' => config('finquest.avatars', []),
        ]);
    }

    public function updateProfile(
        UpdateOwnProfileRequest $request,
        UpdatePlayerProfileAction $action,
    ): RedirectResponse {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        Gate::authorize('updateOwnProfile', $player);

        $action->execute(
            child: $request->user(),
            player: $player,
            displayName: $request->validated('display_name'),
            avatarKey: $request->validated('avatar_key'),
            ipAddress: $request->ip(),
        );

        return back()->with('success', 'Profil kamu berhasil disimpan.');
    }
}
