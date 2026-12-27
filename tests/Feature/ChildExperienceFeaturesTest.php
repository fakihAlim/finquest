<?php

namespace Tests\Feature;

use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Family\Models\FamilyReward;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\TransferWalletToSavingsAction;
use App\Domain\Finance\Models\SavingsGoal;
use App\Domain\Finance\Models\SimulatedExpense;
use App\Domain\Gamification\Actions\RedeemXpVoucherAction;
use App\Domain\Gamification\Models\PlayerDailyChallenge;
use App\Domain\Gamification\Services\XpService;
use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use App\Support\TimeHelper;
use Database\Seeders\FinancialFoundationSeeder;
use Database\Seeders\GamificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ChildExperienceFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            FinancialFoundationSeeder::class,
            GamificationSeeder::class,
        ]);
    }

    private function createChild(int $allowance = 100000, string $username = 'kid_ux'): array
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Seru');
        $child = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Dika',
            'login_username' => $username,
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        if ($allowance > 0) {
            app(GrantManualAllowanceAction::class)->execute($parent, $child, $allowance, 'Modal UX', (string) Str::uuid());
        }

        return [$parent, $family, $child];
    }

    public function test_simulated_expenses_and_shop_purchases_post_balanced_ledger_and_block_overdraw(): void
    {
        [, , $child] = $this->createChild(60000, 'dika_exp');
        $wallet = app(ProvisionPlayerWalletAction::class)->execute($child);

        // Catat kebutuhan 15.000 & keinginan 5.000.
        $this->actingAs($child->user)->post(route('play.finbank.wallet.expenses.store'), [
            'category' => 'need',
            'title' => 'Buku tulis',
            'amount' => 15000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($child->user)->post(route('play.finbank.wallet.expenses.store'), [
            'category' => 'want',
            'title' => 'Es krim',
            'amount' => 5000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect()->assertSessionHas('success');

        // Overdraw ditolak.
        $this->actingAs($child->user)->post(route('play.finbank.wallet.expenses.store'), [
            'category' => 'want',
            'title' => 'Mainan mahal',
            'amount' => 50000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHas('error');

        $this->assertSame(40000, (int) $wallet->fresh()->cached_balance);
        $this->assertSame(2, SimulatedExpense::query()->where('player_id', $child->id)->count());

        $this->actingAs($child->user)->get(route('play.finbank.wallet'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('expenseSummary.need_percent', 75)
                ->where('expenseSummary.want_percent', 25));

        // Beli frame_gold (25.000) sambil mencoba manipulasi harga dari frontend.
        $this->actingAs($child->user)->post(route('play.shop.purchase'), [
            'item_key' => 'frame_gold',
            'price_vrp' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(15000, (int) $wallet->fresh()->cached_balance);
        $this->assertSame('frame_gold', $child->fresh()->equipped_frame_key);
        $this->assertDatabaseHas('player_shop_items', [
            'player_id' => $child->id,
            'item_key' => 'frame_gold',
            'price_vrp' => 25000,
        ]);

        // Beli ulang item yang sama ditolak.
        $this->actingAs($child->user)->post(route('play.shop.purchase'), [
            'item_key' => 'frame_gold',
        ])->assertSessionHas('error');

        // Lepas bingkai & pasang lagi berhasil.
        $this->actingAs($child->user)->post(route('play.shop.equip'), [
            'item_type' => 'frame',
            'item_key' => null,
        ])->assertRedirect();
        $this->assertNull($child->fresh()->equipped_frame_key);

        $this->artisan('finance:reconcile')->assertSuccessful();
    }

    public function test_daily_challenge_reward_request_streak_available_xp_and_badge_progress(): void
    {
        [$parent, $family, $child] = $this->createChild(50000, 'dika_home');
        [, , $otherChild] = $this->createChild(10000, 'other_kid');

        // Beri XP 250 lalu tukar 100 XP -> total 250 XP, tersedia 150 XP!
        app(XpService::class)->award($child, 250, 'test', 1, 'Seed XP', 'seed:xp:'.$child->id);
        app(RedeemXpVoucherAction::class)->execute($child->user, $child, 100, (string) Str::uuid());

        // Buat pelajaran & selesaikan untuk uji streak + badge progress.
        $cat = LearningCategory::query()->create([
            'family_id' => $family->id,
            'title' => 'Privat',
            'slug' => 'privat-'.Str::random(4),
            'is_published' => true,
        ]);
        $mod = LearningModule::query()->create([
            'category_id' => $cat->id,
            'family_id' => $family->id,
            'created_by' => $parent->id,
            'title' => 'Modul Ortu Spesial',
            'slug' => 'modul-ortu-'.Str::random(4),
            'difficulty' => 'pemula',
            'public_status' => 'private',
            'is_published' => true,
        ]);
        $lesson = LearningLesson::query()->create([
            'module_id' => $mod->id,
            'title' => 'Pelajaran 1',
            'slug' => 'pelajaran-1',
            'content_type' => 'article',
            'body' => 'Isi pelajaran singkat.',
            'estimated_minutes' => 3,
            'is_published' => true,
        ]);
        LearningProgress::query()->create([
            'family_id' => $family->id,
            'player_id' => $child->id,
            'lesson_id' => $lesson->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Tabungan goal shortfall & Family reward reached.
        app(TransferWalletToSavingsAction::class)->execute($child->user, $child, 30000, (string) Str::uuid());
        app(ProvisionPlayerSavingsAction::class)->execute($child);
        SavingsGoal::query()->create([
            'family_id' => $family->id,
            'player_id' => $child->id,
            'title' => 'Sepeda',
            'target_amount' => 50000,
            'status' => 'active',
        ]);
        $reward = FamilyReward::query()->create([
            'family_id' => $family->id,
            'player_id' => $child->id,
            'title' => 'Nonton Bareng',
            'target_type' => 'savings_balance',
            'target_value' => 25000,
            'status' => 'active',
            'created_by' => $parent->id,
        ]);

        // Home: available_xp 170 (250 + 20 bonus menabung - 100 redeem) vs total_xp 270, streak >= 1, daily challenge tanpa bocorkan correct_option.
        $this->actingAs($child->user)->get(route('play.home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('player.total_xp', 270)
                ->where('player.available_xp', 170)
                ->where('streak.current_streak', 1)
                ->where('dailyChallenge.answered', false)
                ->missing('dailyChallenge.correct_option')
                ->where('savingsGoals.0.shortfall_label', 'VRp20.000')
                ->where('familyRewards.0.is_reached', true));

        // Knowledge Center menandai modul privat orang tua.
        $this->actingAs($child->user)->get(route('play.learning.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories.0.modules.0.is_family_private', true));

        // Savings goal shortfall.
        $this->actingAs($child->user)->get(route('play.finbank.savings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('goals.0.shortfall_amount', 20000));

        // Achievements menampilkan availableXp dan progress badge terkunci.
        $this->actingAs($child->user)->get(route('play.achievements.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('totalXp', 270)
                ->where('availableXp', 170)
                ->has('achievements.0.progress_percent'));

        // Jawab Tebak Pilihan Hari Ini dengan benar.
        $today = TimeHelper::nowUtc()->setTimezone($family->timezone);
        $scenarios = config('finquest_daily_challenges.scenarios', []);
        $todayScenario = $scenarios[$today->dayOfYear % count($scenarios)];

        $this->actingAs($child->user)->post(route('play.daily-challenge.answer'), [
            'selected_option' => $todayScenario['correct_option'],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('player_daily_challenges', [
            'player_id' => $child->id,
            'is_correct' => true,
            'xp_awarded' => 25,
        ]);
        $this->assertSame(1, PlayerDailyChallenge::query()->where('player_id', $child->id)->count());

        // Tidak boleh jawab dua kali di hari sama.
        $this->actingAs($child->user)->post(route('play.daily-challenge.answer'), [
            'selected_option' => $todayScenario['correct_option'],
        ])->assertSessionHas('error');

        // Klaim hadiah ke orang tua: anak keluarga lain ditolak 403.
        $this->actingAs($otherChild->user)->post(route('play.rewards.request', $reward))->assertForbidden();

        // Anak pemilik berhasil meminta hadiah dan notifikasi masuk ke orang tua.
        $this->actingAs($child->user)->post(route('play.rewards.request', $reward))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNotNull($reward->fresh()->requested_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $parent->id,
            'type' => 'reward_requested',
        ]);

        // Permintaan ganda ditolak.
        $this->actingAs($child->user)->post(route('play.rewards.request', $reward))->assertSessionHas('error');
    }
}
