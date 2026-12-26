<?php

namespace App\Http\Controllers\Parent;

use App\Domain\Allowance\Models\AllowancePayment;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\EnsureFamilyEconomicSettingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\InterestAccrual;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Models\PlayerQuest;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FamilyInsightsController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly EnsureFamilyEconomicSettingsAction $familySettings,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function editEconomy(Request $request): Response|RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('update', $family);
        $settings = $this->familySettings->execute($family);

        return Inertia::render('Parent/EconomySettings', [
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
            ],
            'settings' => [
                'max_manual_allowance' => (int) $settings->max_manual_allowance,
                'max_scheduled_allowance' => (int) $settings->max_scheduled_allowance,
                'allow_child_deposits' => (bool) $settings->allow_child_deposits,
            ],
        ]);
    }

    public function updateEconomy(Request $request): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('update', $family);

        $validated = $request->validate([
            'max_manual_allowance' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'max_scheduled_allowance' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'allow_child_deposits' => ['required', 'boolean'],
        ], [
            'max_manual_allowance.min' => 'Batas uang saku manual minimal VRp1.000.',
            'max_scheduled_allowance.min' => 'Batas uang saku terjadwal minimal VRp1.000.',
        ]);

        $settings = $this->familySettings->execute($family);
        $settings->update($validated);

        $this->auditLogger->log(
            action: 'family.economy_settings_updated',
            actor: $request->user(),
            familyId: $family->id,
            subject: $settings,
            metadata: $validated,
            ipAddress: $request->ip(),
        );

        return back()->with('success', 'Pengaturan ekonomi keluarga berhasil disimpan.');
    }

    public function reports(Request $request): Response|RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('view', $family);

        $totalPublishedLessons = LearningLesson::query()->where('is_published', true)->count();

        $players = PlayerProfile::query()
            ->with(['wallet', 'savingsAccount'])
            ->withSum(['deposits as active_deposits_total' => fn ($q) => $q->where('status', 'active')], 'principal_amount')
            ->forFamily($family->id)
            ->orderBy('display_name')
            ->get()
            ->map(function (PlayerProfile $p) use ($totalPublishedLessons): array {
                $wallet = $p->wallet ?? $this->provisionWallet->execute($p);
                $savings = $p->savingsAccount ?? $this->provisionSavings->execute($p);
                $deposits = (int) ($p->active_deposits_total ?? 0);

                $allowanceTotal = (int) AllowancePayment::query()
                    ->where('family_id', $p->family_id)
                    ->where('player_id', $p->id)
                    ->where('status', 'paid')
                    ->sum('amount');

                $interestTotal = (int) InterestAccrual::query()
                    ->where('savings_account_id', $savings->id)
                    ->sum('interest_amount')
                    + (int) Deposit::query()
                        ->where('family_id', $p->family_id)
                        ->where('player_id', $p->id)
                        ->where('status', 'matured')
                        ->sum('actual_interest');

                $lessonsDone = LearningProgress::query()
                    ->where('player_id', $p->id)
                    ->where('status', 'completed')
                    ->count();

                $quizzesPassed = QuizAttempt::query()
                    ->where('player_id', $p->id)
                    ->where('is_passed', true)
                    ->distinct('quiz_id')
                    ->count('quiz_id');

                $questsDone = PlayerQuest::query()
                    ->where('player_id', $p->id)
                    ->whereIn('status', ['completed', 'rewarded'])
                    ->count();

                $badgesCount = PlayerAchievement::query()
                    ->where('player_id', $p->id)
                    ->count();

                $totalAssets = (int) $wallet->cached_balance + (int) $savings->cached_balance + $deposits;

                return [
                    'id' => $p->id,
                    'display_name' => $p->display_name,
                    'wallet' => (int) $wallet->cached_balance,
                    'savings' => (int) $savings->cached_balance,
                    'deposits' => $deposits,
                    'total_assets' => $totalAssets,
                    'total_assets_label' => CurrencyHelper::formatVrp($totalAssets),
                    'wallet_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
                    'savings_label' => CurrencyHelper::formatVrp((int) $savings->cached_balance),
                    'deposits_label' => CurrencyHelper::formatVrp($deposits),
                    'allowance_label' => CurrencyHelper::formatVrp($allowanceTotal),
                    'interest_label' => CurrencyHelper::formatVrp($interestTotal),
                    'lessons_label' => "{$lessonsDone} / {$totalPublishedLessons}",
                    'quizzes_passed' => $quizzesPassed,
                    'quests_done' => $questsDone,
                    'badges_count' => $badgesCount,
                    'total_xp' => (int) $p->total_xp,
                    'current_level' => (int) $p->current_level,
                ];
            });

        $totals = [
            'assets' => CurrencyHelper::formatVrp((int) $players->sum('total_assets')),
            'wallet' => CurrencyHelper::formatVrp((int) $players->sum('wallet')),
            'savings' => CurrencyHelper::formatVrp((int) $players->sum('savings')),
            'deposits' => CurrencyHelper::formatVrp((int) $players->sum('deposits')),
        ];

        return Inertia::render('Parent/Reports', [
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
                'timezone' => $family->timezone,
            ],
            'totals' => $totals,
            'players' => $players,
        ]);
    }
}
