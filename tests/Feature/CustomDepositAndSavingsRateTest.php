<?php

namespace Tests\Feature;

use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Finance\Actions\OpenDepositAction;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\TransferWalletToSavingsAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\InterestAccrual;
use App\Domain\Gamification\Models\LevelThreshold;
use App\Domain\Gamification\Models\XpRule;
use App\Domain\Identity\Enums\PlatformRole;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Database\Seeders\FinancialFoundationSeeder;
use Database\Seeders\GamificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomDepositAndSavingsRateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FinancialFoundationSeeder::class);
    }

    public function test_admin_can_create_global_custom_deposit_and_child_can_open_it(): void
    {
        $admin = User::factory()->create(['platform_role' => PlatformRole::Admin]);
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Global');
        $child = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Raka',
            'login_username' => 'raka90',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);
        app(GrantManualAllowanceAction::class)->execute($parent, $child, 200000, 'Modal', (string) Str::uuid());

        $this->actingAs($admin)->post(route('admin.economy.products.store'), [
            'name' => 'Deposito 90 Hari Spesial',
            'tenor_days' => 90,
            'rate_percent' => 7.5,
            'min_amount' => 50000,
        ])->assertRedirect();

        $this->actingAs($child->user)->get(route('play.finbank.deposits'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products', fn ($products) => collect($products)->contains('tenor_days', 90)));

        $deposit = app(OpenDepositAction::class)->execute($child->user, $child, 90, 100000, (string) Str::uuid());
        $this->assertSame(90, (int) $deposit->tenor_days);
        $this->assertSame('0.075000', (string) $deposit->annual_interest_rate);
    }

    public function test_admin_savings_rate_change_syncs_existing_accounts_while_deposits_stay_locked(): void
    {
        $admin = User::factory()->create(['platform_role' => PlatformRole::Admin]);
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Bunga');
        $child = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Nadia',
            'login_username' => 'nadia1',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        app(GrantManualAllowanceAction::class)->execute($parent, $child, 200000, 'Modal', (string) Str::uuid());
        app(TransferWalletToSavingsAction::class)->execute($child->user, $child, 100000, (string) Str::uuid());
        $deposit = app(OpenDepositAction::class)->execute($child->user, $child, 30, 50000, (string) Str::uuid());

        $savings = app(ProvisionPlayerSavingsAction::class)->execute($child);
        $savings->update(['last_accrued_at' => now()->subDays(10)]);

        $savingsProduct = FinancialProduct::query()->where('code', 'savings_default')->firstOrFail();
        $depositProduct = FinancialProduct::query()->where('code', 'deposit_30d')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.economy.products.update', $savingsProduct->id), [
            'rate_percent' => 6,
            'min_amount' => 1000,
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('admin.economy.products.update', $depositProduct->id), [
            'rate_percent' => 9,
            'min_amount' => 25000,
            'is_active' => true,
        ])->assertRedirect();

        $savings->refresh();
        $deposit->refresh();

        $this->assertSame('0.060000', (string) $savings->interest_rate);
        $this->assertTrue(InterestAccrual::query()->where('savings_account_id', $savings->id)->exists());
        // Deposito lama wajib tetap terkunci di 96%.
        $this->assertSame('0.960000', (string) Deposit::query()->findOrFail($deposit->id)->annual_interest_rate);
    }

    public function test_parent_custom_deposit_scheme_is_isolated_per_family(): void
    {
        $parentA = User::factory()->create();
        $familyA = app(CreateFamilyAction::class)->execute($parentA, 'Keluarga A');
        $childA = app(CreateChildAccountAction::class)->execute($parentA, $familyA, [
            'display_name' => 'Ayu',
            'login_username' => 'ayu1',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);
        app(GrantManualAllowanceAction::class)->execute($parentA, $childA, 150000, 'Modal A', (string) Str::uuid());

        $parentB = User::factory()->create();
        $familyB = app(CreateFamilyAction::class)->execute($parentB, 'Keluarga B');
        $childB = app(CreateChildAccountAction::class)->execute($parentB, $familyB, [
            'display_name' => 'Bima',
            'login_username' => 'bima1',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_2',
        ]);
        app(GrantManualAllowanceAction::class)->execute($parentB, $childB, 150000, 'Modal B', (string) Str::uuid());

        $this->actingAs($parentA)->post(route('parent.economy.products.store'), [
            'name' => 'Tabungan Kurban 45 Hari',
            'tenor_days' => 45,
            'rate_percent' => 8,
            'min_amount' => 25000,
        ])->assertRedirect();

        $customProduct = FinancialProduct::query()->where('family_id', $familyA->id)->firstOrFail();

        // Keluarga B tidak boleh mengubah skema milik keluarga A.
        $this->actingAs($parentB)->patch(route('parent.economy.products.update', $customProduct->id), [
            'name' => 'Hack',
            'rate_percent' => 50,
            'min_amount' => 1,
            'is_active' => true,
        ])->assertForbidden();

        // Keluarga A melihat dan bisa membuka tenor 45 hari.
        $this->actingAs($childA->user)->get(route('play.finbank.deposits'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products', fn ($products) => collect($products)->contains('tenor_days', 45)));

        $depositA = app(OpenDepositAction::class)->execute($childA->user, $childA, 45, 50000, (string) Str::uuid());
        $this->assertSame('0.080000', (string) $depositA->annual_interest_rate);

        // Keluarga B tidak melihat dan tidak bisa membuka tenor 45 hari milik Keluarga A.
        $this->actingAs($childB->user)->get(route('play.finbank.deposits'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products', fn ($products) => ! collect($products)->contains('tenor_days', 45)));

        $this->expectException(ValidationException::class);
        app(OpenDepositAction::class)->execute($childB->user, $childB, 45, 50000, (string) Str::uuid());
    }

    public function test_admin_can_bulk_save_economy_xp_rules_and_levels_atomically(): void
    {
        $this->seed(GamificationSeeder::class);

        $admin = User::factory()->create(['platform_role' => PlatformRole::Admin]);
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Bulk');
        $child = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Dina',
            'login_username' => 'dina_bulk',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        app(GrantManualAllowanceAction::class)->execute($parent, $child, 200000, 'Modal Bulk', (string) Str::uuid());
        app(TransferWalletToSavingsAction::class)->execute($child->user, $child, 100000, (string) Str::uuid());
        $deposit = app(OpenDepositAction::class)->execute($child->user, $child, 30, 50000, (string) Str::uuid());

        $savings = app(ProvisionPlayerSavingsAction::class)->execute($child);
        $savings->update(['last_accrued_at' => now()->subDays(5)]);

        $savingsProduct = FinancialProduct::query()->where('code', 'savings_default')->firstOrFail();
        $depositProduct = FinancialProduct::query()->where('code', 'deposit_30d')->firstOrFail();
        $xpRule = XpRule::query()->where('code', 'lesson_completed')->firstOrFail();
        $level = LevelThreshold::query()->where('level', 2)->firstOrFail();

        // Buat produk keluarga untuk memastikan endpoint bulk mengabaikannya.
        $familyProduct = FinancialProduct::query()->create([
            'family_id' => $family->id,
            'code' => 'family_custom_bulk',
            'name' => 'Khusus Keluarga',
            'product_type' => 'deposit',
            'annual_interest_rate' => '0.040000',
            'tenor_days' => 20,
            'min_amount' => 10000,
            'max_amount' => null,
            'is_active' => true,
        ]);

        // Orang tua dilarang mengakses bulk update admin.
        $this->actingAs($parent)->patch(route('admin.economy.bulk-update'), [
            'products' => [],
            'xp_rules' => [],
            'levels' => [],
        ])->assertForbidden();

        // Validasi max_amount < min_amount wajib gagal.
        $this->actingAs($admin)->patch(route('admin.economy.bulk-update'), [
            'products' => [
                [
                    'id' => $savingsProduct->id,
                    'rate_percent' => 6.5,
                    'min_amount' => 50000,
                    'max_amount' => 10000,
                    'is_active' => true,
                ],
            ],
            'xp_rules' => [
                ['id' => $xpRule->id, 'xp_amount' => 25, 'is_active' => true],
            ],
            'levels' => [
                ['id' => $level->id, 'min_xp' => 150, 'title' => 'Penabung Andal'],
            ],
        ])->assertSessionHasErrors('products.0.max_amount');

        // Bulk update valid termasuk max_amount kosong ('') berhasil atomik.
        $this->actingAs($admin)->patch(route('admin.economy.bulk-update'), [
            'products' => [
                [
                    'id' => $savingsProduct->id,
                    'rate_percent' => 6.5,
                    'min_amount' => 2000,
                    'max_amount' => '',
                    'is_active' => true,
                ],
                [
                    'id' => $depositProduct->id,
                    'rate_percent' => 8.5,
                    'min_amount' => 30000,
                    'max_amount' => 500000,
                    'is_active' => true,
                ],
                [
                    'id' => $familyProduct->id,
                    'rate_percent' => 45,
                    'min_amount' => 1,
                    'max_amount' => '',
                    'is_active' => false,
                ],
            ],
            'xp_rules' => [
                ['id' => $xpRule->id, 'xp_amount' => 25, 'is_active' => false],
            ],
            'levels' => [
                ['id' => $level->id, 'min_xp' => 150, 'title' => 'Penabung Andal'],
            ],
        ])->assertRedirect();

        $this->assertSame('0.065000', (string) $savingsProduct->fresh()->annual_interest_rate);
        $this->assertNull($savingsProduct->fresh()->max_amount);
        $this->assertSame('0.065000', (string) $savings->fresh()->interest_rate);
        $this->assertTrue(InterestAccrual::query()->where('savings_account_id', $savings->id)->exists());

        $this->assertSame('0.085000', (string) $depositProduct->fresh()->annual_interest_rate);
        $this->assertSame(500000, (int) $depositProduct->fresh()->max_amount);
        $this->assertSame('0.960000', (string) $deposit->fresh()->annual_interest_rate);

        // Produk khusus keluarga tidak boleh diubah oleh bulk update global.
        $this->assertSame('0.040000', (string) $familyProduct->fresh()->annual_interest_rate);
        $this->assertTrue((bool) $familyProduct->fresh()->is_active);

        $this->assertSame(25, (int) $xpRule->fresh()->xp_amount);
        $this->assertFalse((bool) $xpRule->fresh()->is_active);

        $this->assertSame(150, (int) $level->fresh()->min_xp);
        $this->assertSame('Penabung Andal', $level->fresh()->title);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.economy_bulk_updated',
            'actor_user_id' => $admin->id,
        ]);
    }
}
