<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\InterestRateRule;
use App\Domain\Gamification\Models\LevelThreshold;
use App\Domain\Gamification\Models\XpRule;
use App\Http\Controllers\Controller;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class EconomyAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        $products = FinancialProduct::query()->orderBy('product_type')->orderBy('tenor_days')->get()->map(fn (FinancialProduct $p) => [
            'id' => $p->id,
            'code' => $p->code,
            'name' => $p->name,
            'product_type' => $p->product_type,
            'tenor_days' => $p->tenor_days,
            'annual_interest_rate_percent' => rtrim(rtrim(bcmul((string) $p->annual_interest_rate, '100', 4), '0'), '.'),
            'annual_interest_rate' => (string) $p->annual_interest_rate,
            'min_amount' => (int) $p->min_amount,
            'is_active' => $p->is_active,
        ]);

        $xpRules = XpRule::query()->orderBy('id')->get()->map(fn (XpRule $r) => [
            'id' => $r->id,
            'code' => $r->code,
            'label' => $r->label,
            'xp_amount' => (int) $r->xp_amount,
            'is_active' => $r->is_active,
        ]);

        $levels = LevelThreshold::query()->orderBy('level')->get()->map(fn (LevelThreshold $l) => [
            'id' => $l->id,
            'level' => (int) $l->level,
            'min_xp' => (int) $l->min_xp,
            'title' => $l->title,
        ]);

        return Inertia::render('Admin/Economy', [
            'products' => $products,
            'xpRules' => $xpRules,
            'levels' => $levels,
        ]);
    }

    public function updateProduct(Request $request, FinancialProduct $product): RedirectResponse
    {
        $validated = $request->validate([
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'min_amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $decimalRate = bcdiv((string) $validated['rate_percent'], '100', 6);
        $now = TimeHelper::nowUtc();

        DB::transaction(function () use ($request, $product, $validated, $decimalRate, $now): void {
            $beforeRate = (string) $product->annual_interest_rate;

            $product->update([
                'annual_interest_rate' => $decimalRate,
                'min_amount' => (int) $validated['min_amount'],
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
                action: 'admin.financial_product_updated',
                actor: $request->user(),
                familyId: null,
                subject: $product,
                metadata: [
                    'code' => $product->code,
                    'before_rate' => $beforeRate,
                    'after_rate' => $decimalRate,
                    'min_amount' => (int) $validated['min_amount'],
                    'is_active' => (bool) $validated['is_active'],
                ],
                ipAddress: $request->ip(),
            );
        });

        return back()->with('success', "Produk {$product->name} diperbarui. Kontrak deposito yang sudah berjalan tidak terpengaruh.");
    }

    public function updateXpRule(Request $request, XpRule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'xp_amount' => ['required', 'integer', 'min:0', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $rule->update($validated);
        $this->auditLogger->log('admin.xp_rule_updated', $request->user(), null, $rule, ['code' => $rule->code, ...$validated], $request->ip());

        return back()->with('success', "Aturan XP \"{$rule->label}\" diperbarui.");
    }

    public function updateLevel(Request $request, LevelThreshold $threshold): RedirectResponse
    {
        $validated = $request->validate([
            'min_xp' => ['required', 'integer', 'min:0', 'max:1000000'],
            'title' => ['required', 'string', 'max:80'],
        ]);

        $threshold->update($validated);
        $this->auditLogger->log('admin.level_threshold_updated', $request->user(), null, $threshold, ['level' => $threshold->level, ...$validated], $request->ip());

        return back()->with('success', "Ambang Level {$threshold->level} diperbarui.");
    }
}
