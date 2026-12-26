<?php

namespace Tests\Feature;

use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\InterestRateRule;
use App\Domain\Gamification\Models\Achievement;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Gamification\Models\XpRule;
use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Domain\Quest\Models\PlayerQuest;
use App\Domain\Quest\Models\Quest;
use App\Models\User;
use Database\Seeders\FinancialFoundationSeeder;
use Database\Seeders\GamificationSeeder;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParentAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            FinancialFoundationSeeder::class,
            LearningContentSeeder::class,
            GamificationSeeder::class,
        ]);
    }

    public function test_parent_can_update_economy_settings_and_view_reports(): void
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Report');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Rafi',
            'login_username' => 'rafi',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        $this->actingAs($parent)->get('/parent/settings/economy')->assertOk();
        $this->actingAs($parent)->patch('/parent/settings/economy', [
            'max_manual_allowance' => 50000,
            'max_scheduled_allowance' => 40000,
            'allow_child_deposits' => false,
        ])->assertRedirect();

        // Melebihi batas manual baru wajib ditolak.
        $this->actingAs($parent)->post("/parent/players/{$player->id}/allowance", [
            'amount' => 75000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('amount');

        // Dalam batas berhasil.
        app(GrantManualAllowanceAction::class)->execute($parent, $player, 30000, 'OK', (string) Str::uuid());

        $this->actingAs($parent)->get('/parent/reports')->assertOk();
        $this->actingAs($parent)->get("/parent/players/{$player->id}")->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'family_id' => $family->id,
            'action' => 'family.economy_settings_updated',
        ]);
    }

    public function test_admin_can_manage_users_families_content_economy_xp_and_audit_logs(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Admin Test');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Tara',
            'login_username' => 'tara',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_2',
        ]);

        // Pastikan parent & child ditolak dari seluruh panel admin.
        $this->actingAs($parent)->get('/admin/users')->assertForbidden();
        $this->actingAs($parent)->get('/admin/economy')->assertForbidden();
        $this->actingAs($player->user)->get('/admin/audit-logs')->assertForbidden();

        // Admin membuka seluruh halaman panel admin.
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/families')->assertOk();
        $this->actingAs($admin)->get('/admin/learning')->assertOk();
        $this->actingAs($admin)->get('/admin/gamification')->assertOk();
        $this->actingAs($admin)->get('/admin/economy')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();

        // Admin tidak boleh menonaktifkan dirinya sendiri.
        $this->actingAs($admin)->patch("/admin/users/{$admin->id}", ['status' => 'suspended'])->assertSessionHas('error');

        // Admin dapat mengubah status user lain & tercatat di audit log.
        $this->actingAs($admin)->patch("/admin/users/{$parent->id}", ['status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $parent->fresh()->status->value);

        // Admin menambah konten belajar.
        $this->actingAs($admin)->post('/admin/learning/categories', ['title' => 'Perencanaan Impian', 'description' => 'Target besar'])->assertRedirect();
        $cat = LearningCategory::query()->where('title', 'Perencanaan Impian')->firstOrFail();

        $this->actingAs($admin)->post('/admin/learning/modules', [
            'category_id' => $cat->id,
            'title' => 'Target 3 Bulan',
            'difficulty' => 'pemula',
        ])->assertRedirect();
        $mod = LearningModule::query()->where('category_id', $cat->id)->firstOrFail();

        $this->actingAs($admin)->post('/admin/learning/lessons', [
            'module_id' => $mod->id,
            'title' => 'Menulis Target',
            'body' => 'Langkah pertama perencanaan keuangan adalah menuliskan target yang jelas dan terukur.',
            'content_type' => 'article',
            'estimated_minutes' => 4,
        ])->assertRedirect();
        $this->assertSame(1, LearningLesson::query()->where('module_id', $mod->id)->count());

        // Admin mengubah suku bunga produk -> membuat history di interest_rate_rules!
        $product = FinancialProduct::query()->where('code', 'deposit_30d')->firstOrFail();
        $beforeRulesCount = InterestRateRule::query()->where('financial_product_id', $product->id)->count();
        $this->actingAs($admin)->patch("/admin/economy/products/{$product->id}", [
            'rate_percent' => 6.5,
            'min_amount' => 25000,
            'is_active' => true,
        ])->assertRedirect();
        $this->assertSame('0.065000', (string) $product->fresh()->annual_interest_rate);
        $this->assertSame($beforeRulesCount + 1, InterestRateRule::query()->where('financial_product_id', $product->id)->count());

        // Admin menyesuaikan XP dengan alasan -> tercatat di XP ledger & audit log.
        $this->actingAs($admin)->post("/admin/gamification/players/{$player->id}/adjust-xp", [
            'delta' => 110,
            'reason' => 'Apresiasi partisipasi uji coba',
        ])->assertRedirect();
        $this->assertSame(110, (int) $player->fresh()->total_xp);
        $this->assertSame(2, (int) $player->fresh()->current_level);

        $rule = XpRule::query()->where('code', 'lesson_completed')->firstOrFail();
        $this->actingAs($admin)->patch("/admin/economy/xp-rules/{$rule->id}", ['xp_amount' => 15, 'is_active' => true])->assertRedirect();
        $this->assertSame(15, (int) $rule->fresh()->xp_amount);

        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.user_status_changed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.financial_product_updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'xp.adjusted']);
        $this->assertSame(0, Deposit::query()->count());
    }

    public function test_admin_can_edit_and_delete_quests_and_achievements_safely(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Gamifikasi');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Rani',
            'login_username' => 'rani_gamif',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        $unusedQuest = Quest::query()->create([
            'code' => 'quest_edit_test',
            'title' => 'Misi Awal',
            'description' => 'Deskripsi awal',
            'frequency' => 'daily',
            'rule_type' => 'complete_lesson',
            'target_value' => 1,
            'xp_reward' => 10,
            'vrp_reward' => 0,
            'is_active' => true,
        ]);

        $unusedAch = Achievement::query()->create([
            'code' => 'ach_edit_test',
            'title' => 'Badge Awal',
            'description' => 'Deskripsi badge',
            'criteria_type' => 'lessons_completed',
            'criteria_value' => 2,
            'badge_color' => '#0F5C5C',
            'is_active' => true,
        ]);

        // Non-admin ditolak.
        $this->actingAs($parent)->patch(route('admin.gamification.quests.update', $unusedQuest), [
            'title' => 'Hack',
            'description' => 'Hack',
            'frequency' => 'daily',
            'rule_type' => 'complete_lesson',
            'target_value' => 1,
            'xp_reward' => 999,
            'vrp_reward' => 0,
        ])->assertForbidden();
        $this->actingAs($parent)->delete(route('admin.gamification.quests.destroy', $unusedQuest))->assertForbidden();
        $this->actingAs($parent)->delete(route('admin.gamification.achievements.destroy', $unusedAch))->assertForbidden();

        // Admin edit misi & achievement.
        $this->actingAs($admin)->patch(route('admin.gamification.quests.update', $unusedQuest), [
            'title' => 'Misi Diedit',
            'description' => 'Deskripsi diperbarui',
            'frequency' => 'weekly',
            'rule_type' => 'savings_deposit',
            'target_value' => 3,
            'xp_reward' => 45,
            'vrp_reward' => 5000,
        ])->assertRedirect();

        $unusedQuest->refresh();
        $this->assertSame('Misi Diedit', $unusedQuest->title);
        $this->assertSame('weekly', $unusedQuest->frequency);
        $this->assertSame('savings_deposit', $unusedQuest->rule_type);
        $this->assertSame(3, (int) $unusedQuest->target_value);
        $this->assertSame(45, (int) $unusedQuest->xp_reward);
        $this->assertSame(5000, (int) $unusedQuest->vrp_reward);

        $this->actingAs($admin)->patch(route('admin.gamification.achievements.update', $unusedAch), [
            'title' => 'Badge Diedit',
            'description' => 'Kriteria baru',
            'criteria_type' => 'total_xp',
            'criteria_value' => 250,
            'badge_color' => '#D97706',
        ])->assertRedirect();

        $unusedAch->refresh();
        $this->assertSame('Badge Diedit', $unusedAch->title);
        $this->assertSame('total_xp', $unusedAch->criteria_type);
        $this->assertSame(250, (int) $unusedAch->criteria_value);
        $this->assertSame('#D97706', $unusedAch->badge_color);

        // Hapus yang belum memiliki riwayat berhasil.
        $this->actingAs($admin)->delete(route('admin.gamification.quests.destroy', $unusedQuest))->assertRedirect();
        $this->assertDatabaseMissing('quests', ['id' => $unusedQuest->id]);

        $this->actingAs($admin)->delete(route('admin.gamification.achievements.destroy', $unusedAch))->assertRedirect();
        $this->assertDatabaseMissing('achievements', ['id' => $unusedAch->id]);

        // Yang sudah memiliki riwayat progres/penghargaan wajib ditolak hapus dan tetap tersimpan.
        $usedQuest = Quest::query()->firstOrFail();
        PlayerQuest::query()->create([
            'family_id' => $family->id,
            'player_id' => $player->id,
            'quest_id' => $usedQuest->id,
            'period_key' => '2026-12-26',
            'progress_value' => 1,
            'target_value' => 1,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $usedAch = Achievement::query()->firstOrFail();
        PlayerAchievement::query()->create([
            'family_id' => $family->id,
            'player_id' => $player->id,
            'achievement_id' => $usedAch->id,
            'awarded_at' => now(),
        ]);

        $this->actingAs($admin)->delete(route('admin.gamification.quests.destroy', $usedQuest))->assertSessionHas('error');
        $this->assertDatabaseHas('quests', ['id' => $usedQuest->id]);

        $this->actingAs($admin)->delete(route('admin.gamification.achievements.destroy', $usedAch))->assertSessionHas('error');
        $this->assertDatabaseHas('achievements', ['id' => $usedAch->id]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.quest_updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.quest_deleted']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.achievement_updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.achievement_deleted']);
    }
}
