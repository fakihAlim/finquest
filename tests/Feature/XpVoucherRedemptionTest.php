<?php

namespace Tests\Feature;

use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Finance\Models\Wallet;
use App\Domain\Finance\Services\ReconcileLedgerService;
use App\Domain\Gamification\Actions\RedeemXpVoucherAction;
use App\Domain\Gamification\Models\XpRedemption;
use App\Domain\Gamification\Services\XpService;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Database\Seeders\FinancialFoundationSeeder;
use Database\Seeders\GamificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class XpVoucherRedemptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FinancialFoundationSeeder::class);
        $this->seed(GamificationSeeder::class);
    }

    public function test_child_can_redeem_xp_multiples_without_losing_level_and_ledger_reconciles(): void
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Voucher');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Tania',
            'login_username' => 'tania_xp',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        // Beri 350 XP (Level 3).
        app(XpService::class)->award($player, 350, 'test', 1, 'Hadiah belajar', 'test:xp:tania:1');
        $player->refresh();
        $this->assertSame(350, (int) $player->total_xp);
        $this->assertSame(3, (int) $player->current_level);

        $key = (string) Str::uuid();
        $this->actingAs($player->user)->post(route('play.vouchers.redeem'), [
            'xp_amount' => 300,
            'idempotency_key' => $key,
        ])->assertRedirect();

        // Duplikat idempotency tidak boleh menggandakan voucher/saldo.
        $this->actingAs($player->user)->post(route('play.vouchers.redeem'), [
            'xp_amount' => 300,
            'idempotency_key' => $key,
        ])->assertRedirect();

        $player->refresh();
        $wallet = Wallet::query()->where('player_id', $player->id)->firstOrFail();

        $this->assertSame(3000, (int) $wallet->cached_balance);
        $this->assertSame(350, (int) $player->total_xp); // Lifetime XP tetap aman!
        $this->assertSame(3, (int) $player->current_level); // Level tidak turun!
        $this->assertSame(1, XpRedemption::query()->where('player_id', $player->id)->count());
        $this->assertTrue(app(ReconcileLedgerService::class)->reconcile()['is_healthy']);

        // Sisa 50 XP tidak cukup untuk menukar 100 XP lagi.
        $this->expectException(ValidationException::class);
        app(RedeemXpVoucherAction::class)->execute($player->user, $player, 100, (string) Str::uuid());
    }

    public function test_redeem_rejects_non_multiples_of_100_xp(): void
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Kelipatan');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Dito',
            'login_username' => 'dito_xp',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_2',
        ]);

        app(XpService::class)->award($player, 500, 'test', 2, 'Bonus', 'test:xp:dito:1');

        $this->expectException(ValidationException::class);
        app(RedeemXpVoucherAction::class)->execute($player->user, $player, 150, (string) Str::uuid());
    }
}
