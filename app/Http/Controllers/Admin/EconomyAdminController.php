<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Actions\AccrueSavingsInterestAction;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\InterestRateRule;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Gamification\Models\LevelThreshold;
use App\Domain\Gamification\Models\XpRule;
use App\Http\Controllers\Controller;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EconomyAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        $products = FinancialProduct::query()
            ->whereNull('family_id')
            ->orderBy('product_type')
            ->orderBy('tenor_days')
            ->get()
            ->map(fn (FinancialProduct $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'product_type' => $p->product_type,
                'tenor_days' => $p->tenor_days,
                'annual_interest_rate_percent' => rtrim(rtrim(bcmul((string) $p->annual_interest_rate, '100', 4), '0'), '.'),
                'annual_interest_rate' => (string) $p->annual_interest_rate,
                'min_amount' => (int) $p->min_amount,
                'max_amount' => $p->max_amount !== null ? (int) $p->max_amount : null,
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

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'tenor_days' => ['required', 'integer', 'min:1', 'max:365'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:200'],
            'min_amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'max_amount' => ['nullable', 'integer', 'gte:min_amount', 'max:100000000'],
        ], [
            'name.required' => 'Nama skema deposito wajib diisi.',
            'tenor_days.min' => 'Durasi minimal 1 hari.',
            'tenor_days.max' => 'Durasi maksimal 365 hari.',
            'max_amount.gte' => 'Nominal maksimal harus lebih besar atau sama dengan minimal.',
        ]);

        $tenor = (int) $validated['tenor_days'];
        $exists = FinancialProduct::query()
            ->whereNull('family_id')
            ->where('product_type', 'deposit')
            ->where('tenor_days', $tenor)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'tenor_days' => "Produk deposito global dengan durasi {$tenor} hari sudah tersedia.",
            ]);
        }

        $decimalRate = bcdiv((string) $validated['rate_percent'], '100', 6);
        $baseCode = "deposit_{$tenor}d";
        $code = FinancialProduct::query()->where('code', $baseCode)->exists()
            ? $baseCode.'_'.Str::lower(Str::random(4))
            : $baseCode;
        $now = TimeHelper::nowUtc();

        DB::transaction(function () use ($request, $validated, $tenor, $decimalRate, $code, $now): void {
            $product = FinancialProduct::query()->create([
                'family_id' => null,
                'code' => $code,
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
                action: 'admin.financial_product_created',
                actor: $request->user(),
                familyId: null,
                subject: $product,
                metadata: [
                    'code' => $product->code,
                    'tenor_days' => $tenor,
                    'rate' => $decimalRate,
                    'min_amount' => (int) $validated['min_amount'],
                ],
                ipAddress: $request->ip(),
            );
        });

        return back()->with('success', "Skema deposito global \"{$validated['name']}\" ({$tenor} hari) berhasil ditambahkan.");
    }

    public function updateProduct(Request $request, FinancialProduct $product, AccrueSavingsInterestAction $accrueSavings): RedirectResponse
    {
        abort_if($product->family_id !== null, 403);

        $validated = $request->validate([
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:200'],
            'min_amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'max_amount' => ['nullable', 'integer', 'gte:min_amount', 'max:100000000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $decimalRate = bcdiv((string) $validated['rate_percent'], '100', 6);
        $now = TimeHelper::nowUtc();
        $syncedSavingsCount = 0;

        DB::transaction(function () use ($request, $product, $validated, $decimalRate, $now, $accrueSavings, &$syncedSavingsCount): void {
            $beforeRate = (string) $product->annual_interest_rate;

            $product->update([
                'annual_interest_rate' => $decimalRate,
                'min_amount' => (int) $validated['min_amount'],
                'max_amount' => isset($validated['max_amount']) && $validated['max_amount'] !== '' ? (int) $validated['max_amount'] : null,
                'is_active' => (bool) $validated['is_active'],
            ]);

            $rateChanged = bccomp($beforeRate, $decimalRate, 6) !== 0;

            if ($rateChanged) {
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

                // Tutup akrual bunga tarif lama lalu sinkronkan semua rekening tabungan aktif ke tarif baru.
                if ($product->code === 'savings_default') {
                    SavingsAccount::query()
                        ->where('status', 'active')
                        ->chunkById(100, function ($accounts) use ($accrueSavings, $now, $decimalRate, &$syncedSavingsCount): void {
                            foreach ($accounts as $savings) {
                                $accrueSavings->execute($savings, $now);
                                $savings->update(['interest_rate' => $decimalRate]);
                                $syncedSavingsCount++;
                            }
                        });
                }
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
                    'synced_savings_accounts' => $syncedSavingsCount,
                ],
                ipAddress: $request->ip(),
            );
        });

        $message = $product->code === 'savings_default' && $syncedSavingsCount > 0
            ? "Produk {$product->name} diperbarui dan diterapkan ke {$syncedSavingsCount} rekening tabungan aktif (bunga periode lama sudah ditutup terlebih dahulu)."
            : "Produk {$product->name} diperbarui. Kontrak deposito yang sudah berjalan tidak terpengaruh.";

        return back()->with('success', $message);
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

    public function bulkUpdate(Request $request, AccrueSavingsInterestAction $accrueSavings): RedirectResponse
    {
        $validated = $request->validate([
            'products' => ['required', 'array'],
            'products.*.id' => ['required', 'integer', 'exists:financial_products,id'],
            'products.*.rate_percent' => ['required', 'numeric', 'min:0', 'max:200'],
            'products.*.min_amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'products.*.max_amount' => ['nullable', 'integer', 'gte:products.*.min_amount', 'max:100000000'],
            'products.*.is_active' => ['required', 'boolean'],
            'xp_rules' => ['required', 'array'],
            'xp_rules.*.id' => ['required', 'integer', 'exists:xp_rules,id'],
            'xp_rules.*.xp_amount' => ['required', 'integer', 'min:0', 'max:2000'],
            'xp_rules.*.is_active' => ['required', 'boolean'],
            'levels' => ['required', 'array'],
            'levels.*.id' => ['required', 'integer', 'exists:level_thresholds,id'],
            'levels.*.min_xp' => ['required', 'integer', 'min:0', 'max:1000000'],
            'levels.*.title' => ['required', 'string', 'max:80'],
        ], [
            'products.*.max_amount.gte' => 'Nominal maksimal harus lebih besar atau sama dengan minimal.',
        ]);

        $now = TimeHelper::nowUtc();
        $syncedSavingsCount = 0;

        DB::transaction(function () use ($request, $validated, $now, $accrueSavings, &$syncedSavingsCount): void {
            foreach ($validated['products'] as $row) {
                $product = FinancialProduct::query()->whereNull('family_id')->find($row['id']);
                if ($product === null) {
                    continue;
                }

                $beforeRate = (string) $product->annual_interest_rate;
                $decimalRate = bcdiv((string) $row['rate_percent'], '100', 6);
                $maxAmount = isset($row['max_amount']) && $row['max_amount'] !== '' ? (int) $row['max_amount'] : null;

                $product->update([
                    'annual_interest_rate' => $decimalRate,
                    'min_amount' => (int) $row['min_amount'],
                    'max_amount' => $maxAmount,
                    'is_active' => (bool) $row['is_active'],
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

                    if ($product->code === 'savings_default') {
                        SavingsAccount::query()
                            ->where('status', 'active')
                            ->chunkById(100, function ($accounts) use ($accrueSavings, $now, $decimalRate, &$syncedSavingsCount): void {
                                foreach ($accounts as $savings) {
                                    $accrueSavings->execute($savings, $now);
                                    $savings->update(['interest_rate' => $decimalRate]);
                                    $syncedSavingsCount++;
                                }
                            });
                    }
                }
            }

            foreach ($validated['xp_rules'] as $row) {
                XpRule::query()->where('id', $row['id'])->update([
                    'xp_amount' => (int) $row['xp_amount'],
                    'is_active' => (bool) $row['is_active'],
                ]);
            }

            foreach ($validated['levels'] as $row) {
                LevelThreshold::query()->where('id', $row['id'])->update([
                    'min_xp' => (int) $row['min_xp'],
                    'title' => trim((string) $row['title']),
                ]);
            }

            $this->auditLogger->log(
                action: 'admin.economy_bulk_updated',
                actor: $request->user(),
                familyId: null,
                subject: null,
                metadata: [
                    'products_count' => count($validated['products']),
                    'xp_rules_count' => count($validated['xp_rules']),
                    'levels_count' => count($validated['levels']),
                    'synced_savings_accounts' => $syncedSavingsCount,
                ],
                ipAddress: $request->ip(),
            );
        });

        $msg = $syncedSavingsCount > 0
            ? "Semua pengaturan berhasil disimpan ({$syncedSavingsCount} rekening tabungan aktif disinkronkan ke tarif baru; deposito berjalan tetap terkunci)."
            : 'Semua pengaturan ekonomi, bunga, aturan XP, dan level berhasil disimpan.';

        return back()->with('success', $msg);
    }
}
