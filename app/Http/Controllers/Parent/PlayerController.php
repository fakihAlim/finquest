<?php

namespace App\Http\Controllers\Parent;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Domain\Player\Actions\UpdateChildByParentAction;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Models\PlayerQuest;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\StoreChildRequest;
use App\Http\Requests\Player\UpdateChildByParentRequest;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PlayerController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('managePlayers', $family);

        $players = PlayerProfile::query()
            ->forFamily($family->id)
            ->orderBy('display_name')
            ->get()
            ->map(fn (PlayerProfile $p) => [
                'id' => $p->id,
                'display_name' => $p->display_name,
                'login_username' => $p->login_username,
                'avatar_key' => $p->avatar_key,
                'total_xp' => $p->total_xp,
                'current_level' => $p->current_level,
                'status' => $p->status,
            ]);

        return Inertia::render('Parent/Players/Index', [
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
                'family_code' => $family->family_code,
            ],
            'players' => $players,
            'avatars' => config('finquest.avatars', []),
            'policyVersion' => config('finquest.privacy_policy_version', '1.0'),
        ]);
    }

    public function store(StoreChildRequest $request, CreateChildAccountAction $action): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('managePlayers', $family);

        $player = $action->execute(
            parent: $request->user(),
            family: $family,
            data: $request->validated(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('parent.players.index')
            ->with('success', "Akun anak \"{$player->display_name}\" berhasil dibuat (username: {$player->login_username}).");
    }

    public function show(PlayerProfile $player): Response
    {
        Gate::authorize('view', $player);
        $player->loadMissing(['family', 'wallet', 'savingsAccount']);
        $wallet = $player->wallet ?? $this->provisionWallet->execute($player);
        $savings = $player->savingsAccount ?? $this->provisionSavings->execute($player);
        $activeDepositsTotal = (int) Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'active')
            ->sum('principal_amount');

        $totalPublishedLessons = LearningLesson::query()->where('is_published', true)->count();
        $completedLessons = LearningProgress::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'completed')
            ->count();
        $totalPublishedQuizzes = Quiz::query()->where('is_published', true)->count();
        $passedQuizzes = QuizAttempt::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('is_passed', true)
            ->distinct('quiz_id')
            ->count('quiz_id');
        $recentAttempts = QuizAttempt::query()
            ->with('quiz:id,title')
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('submitted_at')
            ->limit(5)
            ->get()
            ->map(fn (QuizAttempt $a) => [
                'id' => $a->id,
                'quiz_title' => $a->quiz?->title ?? '-',
                'score' => (int) $a->score,
                'is_passed' => (bool) $a->is_passed,
                'submitted_at_label' => TimeHelper::formatOperational($a->submitted_at, 'd M Y H:i', $player->family->timezone),
            ]);

        $recentQuests = PlayerQuest::query()
            ->with('quest:id,title,frequency')
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (PlayerQuest $pq) => [
                'id' => $pq->id,
                'title' => $pq->quest?->title ?? '-',
                'frequency' => $pq->quest?->frequency ?? '-',
                'progress_value' => (int) $pq->progress_value,
                'target_value' => (int) $pq->target_value,
                'status' => $pq->status,
            ]);

        $earnedAchievements = PlayerAchievement::query()
            ->with('achievement:id,title,badge_color')
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('awarded_at')
            ->get()
            ->map(fn (PlayerAchievement $pa) => [
                'id' => $pa->id,
                'title' => $pa->achievement?->title ?? '-',
                'badge_color' => $pa->achievement?->badge_color ?? '#0F5C5C',
                'awarded_at_label' => TimeHelper::formatOperational($pa->awarded_at, 'd M Y', $player->family->timezone),
            ]);

        return Inertia::render('Parent/Players/Show', [
            'player' => [
                'id' => $player->id,
                'display_name' => $player->display_name,
                'login_username' => $player->login_username,
                'avatar_key' => $player->avatar_key,
                'date_of_birth' => $player->date_of_birth?->format('Y-m-d'),
                'total_xp' => $player->total_xp,
                'current_level' => $player->current_level,
                'status' => $player->status,
                'wallet_balance' => (int) $wallet->cached_balance,
                'wallet_balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
                'savings_balance_label' => CurrencyHelper::formatVrp((int) $savings->cached_balance),
                'deposits_balance_label' => CurrencyHelper::formatVrp($activeDepositsTotal),
            ],
            'learningProgress' => [
                'completed_lessons' => $completedLessons,
                'total_lessons' => $totalPublishedLessons,
                'passed_quizzes' => $passedQuizzes,
                'total_quizzes' => $totalPublishedQuizzes,
                'recent_attempts' => $recentAttempts,
            ],
            'recentQuests' => $recentQuests,
            'earnedAchievements' => $earnedAchievements,
            'familyCode' => $player->family->family_code,
            'avatars' => config('finquest.avatars', []),
        ]);
    }

    public function update(
        UpdateChildByParentRequest $request,
        PlayerProfile $player,
        UpdateChildByParentAction $action,
    ): RedirectResponse {
        Gate::authorize('updateByParent', $player);

        $action->execute(
            parent: $request->user(),
            player: $player,
            data: $request->validated(),
            ipAddress: $request->ip(),
        );

        return back()->with('success', 'Data akun anak berhasil diperbarui.');
    }
}
