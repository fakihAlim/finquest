<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Gamification\Services\LevelCalculatorService;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Quest\Models\PlayerQuest;
use App\Domain\Quest\Services\QuestService;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorldMapController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
        private readonly LevelCalculatorService $levelCalculator,
        private readonly QuestService $questService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $wallet = $this->provisionWallet->execute($player);
        $savings = $this->provisionSavings->execute($player);
        $activeDeposits = (int) Deposit::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'active')
            ->sum('principal_amount');

        $totalAssets = (int) $wallet->cached_balance + (int) $savings->cached_balance + $activeDeposits;

        $totalLessons = LearningLesson::query()->where('is_published', true)->count();
        $completedLessons = LearningProgress::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('status', 'completed')
            ->count();

        $this->questService->ensureActiveQuestsForPlayer($player);
        $dailyKey = $this->questService->periodKey('daily', $family->timezone);
        $weeklyKey = $this->questService->periodKey('weekly', $family->timezone);
        $claimableQuests = PlayerQuest::query()
            ->where('player_id', $player->id)
            ->whereIn('period_key', [$dailyKey, $weeklyKey, 'special'])
            ->where('status', 'completed')
            ->count();

        $achievementsCount = PlayerAchievement::query()
            ->where('player_id', $player->id)
            ->count();

        return Inertia::render('Child/WorldMap', [
            'familyName' => $family?->name,
            'player' => [
                'display_name' => $player->display_name,
                'avatar_key' => $player->avatar_key,
                'total_xp' => (int) $player->total_xp,
                'current_level' => (int) $player->current_level,
            ],
            'levelInfo' => $this->levelCalculator->describe((int) $player->total_xp),
            'stats' => [
                'total_assets_label' => CurrencyHelper::formatVrp($totalAssets),
                'wallet_balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
                'savings_balance_label' => CurrencyHelper::formatVrp((int) $savings->cached_balance),
                'completed_lessons' => $completedLessons,
                'total_lessons' => $totalLessons,
                'claimable_quests' => $claimableQuests,
                'achievements_count' => $achievementsCount,
            ],
            'avatars' => config('finquest.avatars', []),
        ]);
    }
}
