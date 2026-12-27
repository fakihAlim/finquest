<?php

namespace App\Http\Controllers\Parent;

use App\Domain\Allowance\Models\AllowancePayment;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\EnsureFamilyEconomicSettingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\InterestAccrual;
use App\Domain\Finance\Models\InterestRateRule;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Models\PlayerQuest;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

        $customProducts = FinancialProduct::query()
            ->where('family_id', $family->id)
            ->where('product_type', 'deposit')
            ->orderBy('tenor_days')
            ->get()
            ->map(fn (FinancialProduct $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'tenor_days' => (int) $p->tenor_days,
                'rate_percent' => rtrim(rtrim(bcmul((string) $p->annual_interest_rate, '100', 4), '0'), '.'),
                'min_amount' => (int) $p->min_amount,
                'max_amount' => $p->max_amount !== null ? (int) $p->max_amount : null,
                'is_active' => (bool) $p->is_active,
            ]);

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
            'customProducts' => $customProducts,
        ]);
    }

    public function storeFamilyDepositProduct(Request $request): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('update', $family);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'tenor_days' => ['required', 'integer', 'min:1', 'max:365'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:200'],
            'min_amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'max_amount' => ['nullable', 'integer', 'gte:min_amount', 'max:100000000'],
        ], [
            'name.required' => 'Nama skema deposito keluarga wajib diisi.',
            'tenor_days.min' => 'Durasi minimal 1 hari.',
            'tenor_days.max' => 'Durasi maksimal 365 hari.',
            'max_amount.gte' => 'Nominal maksimal harus lebih besar atau sama dengan minimal.',
        ]);

        $tenor = (int) $validated['tenor_days'];
        $exists = FinancialProduct::query()
            ->where('family_id', $family->id)
            ->where('product_type', 'deposit')
            ->where('tenor_days', $tenor)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'tenor_days' => "Keluarga Anda sudah memiliki skema deposito khusus untuk durasi {$tenor} hari.",
            ]);
        }

        $decimalRate = bcdiv((string) $validated['rate_percent'], '100', 6);
        $now = TimeHelper::nowUtc();

        DB::transaction(function () use ($request, $family, $validated, $tenor, $decimalRate, $now): void {
            $product = FinancialProduct::query()->create([
                'family_id' => $family->id,
                'code' => "family_{$family->id}_deposit_{$tenor}d_".Str::lower(Str::random(4)),
                'name' => trim($validated['name']),
                'product_type' => 'deposit',
                'annual_interest_rate' => $decimalRate,
                'tenor_days' => $tenor,
                'min_amount' => (int) $validated['min_amount'],
                'max_amount' => isset($validated['max_amount']) && $validated['max_amount'] !== '' ? (int) $validated['max_amount'] : null,
                'is_active' => true,
            ]);

            InterestRateRule::query()->create([
                'financial_product_id' => $product->id,
                'annual_interest_rate' => $decimalRate,
                'effective_from' => $now,
                'effective_until' => null,
                'created_by' => $request->user()->id,
            ]);

            $this->auditLogger->log(
                action: 'family.deposit_product_created',
                actor: $request->user(),
                familyId: $family->id,
                subject: $product,
                metadata: [
                    'tenor_days' => $tenor,
                    'rate' => $decimalRate,
                    'min_amount' => (int) $validated['min_amount'],
                ],
                ipAddress: $request->ip(),
            );
        });

        return back()->with('success', "Skema deposito keluarga \"{$validated['name']}\" ({$tenor} hari) berhasil dibuat.");
    }

    public function updateFamilyDepositProduct(Request $request, FinancialProduct $product): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if(
            $family === null || $product->family_id !== $family->id || $product->product_type !== 'deposit',
            403,
        );

        Gate::authorize('update', $family);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:200'],
            'min_amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'max_amount' => ['nullable', 'integer', 'gte:min_amount', 'max:100000000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $decimalRate = bcdiv((string) $validated['rate_percent'], '100', 6);
        $now = TimeHelper::nowUtc();

        DB::transaction(function () use ($request, $family, $product, $validated, $decimalRate, $now): void {
            $beforeRate = (string) $product->annual_interest_rate;

            $product->update([
                'name' => trim($validated['name']),
                'annual_interest_rate' => $decimalRate,
                'min_amount' => (int) $validated['min_amount'],
                'max_amount' => isset($validated['max_amount']) && $validated['max_amount'] !== '' ? (int) $validated['max_amount'] : null,
                'is_active' => (bool) $validated['is_active'],
            ]);

            if (bccomp($beforeRate, $decimalRate, 6) !== 0) {
                InterestRateRule::query()
                    ->where('financial_product_id', $product->id)
                    ->whereNull('effective_until')
                    ->update(['effective_until' => $now]);

                InterestRateRule::query()->create([
                    'financial_product_id' => $product->id,
                    'annual_interest_rate' => $decimalRate,
                    'effective_from' => $now,
                    'effective_until' => null,
                    'created_by' => $request->user()->id,
                ]);
            }

            $this->auditLogger->log(
                action: 'family.deposit_product_updated',
                actor: $request->user(),
                familyId: $family->id,
                subject: $product,
                metadata: [
                    'before_rate' => $beforeRate,
                    'after_rate' => $decimalRate,
                    'is_active' => (bool) $validated['is_active'],
                ],
                ipAddress: $request->ip(),
            );
        });

        return back()->with('success', "Skema deposito keluarga \"{$validated['name']}\" diperbarui. Deposito yang sudah berjalan tidak terpengaruh.");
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
