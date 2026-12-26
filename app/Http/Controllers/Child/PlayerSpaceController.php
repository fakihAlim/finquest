<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Models\FamilyReward;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\SavingsGoal;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Gamification\Services\LevelCalculatorService;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Player\Actions\UpdatePlayerProfileAction;
use App\Domain\Quest\Models\PlayerQuest;
use App\Domain\Quest\Services\QuestService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\UpdateOwnProfileRequest;
use App\Support\CurrencyHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    ) {}

    public function home(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $wallet = $this->provisionWallet->execute($player);
        $savings = $this->provisionSavings->execute($player);
        $activeDepositsTotal = (int) Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'active')
            ->sum('principal_amount');

        $totalLessons = LearningLesson::query()->where('is_published', true)->count();
        $completedLessons = LearningProgress::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'completed')
            ->count();

        $this->questService->ensureActiveQuestsForPlayer($player);
        $dailyKey = $this->questService->periodKey('daily', $family->timezone);
        $weeklyKey = $this->questService->periodKey('weekly', $family->timezone);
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
                ];
            });

        return Inertia::render('Child/Home', [
            'player' => [
                'id' => $player->id,
                'display_name' => $player->display_name,
                'login_username' => $player->login_username,
                'avatar_key' => $player->avatar_key,
                'total_xp' => $player->total_xp,
                'current_level' => $player->current_level,
            ],
            'levelInfo' => $this->levelCalculator->describe((int) $player->total_xp),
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
