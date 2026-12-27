<?php

namespace Tests\Feature;

use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Family\Models\FamilyReward;
use App\Domain\Finance\Models\SavingsGoal;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Database\Seeders\FinancialFoundationSeeder;
use Database\Seeders\GamificationSeeder;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UxAndHardeningTest extends TestCase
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

    public function test_security_headers_and_custom_error_pages_work(): void
    {
        $res = $this->get('/');
        $res->assertOk();
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $notFound = $this->get('/halaman-tidak-ada-xyz');
        $notFound->assertNotFound();
        $this->assertSame('Error', $notFound->viewData('page')['component']);
        $this->assertSame(404, $notFound->viewData('page')['props']['status']);
    }

    public function test_instant_xp_feedback_and_parent_notifications_on_quiz_pass(): void
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Notif');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Laras',
            'login_username' => 'laras',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        $module = LearningModule::query()->with(['lessons', 'quizzes.questions'])->firstOrFail();
        $lesson = $module->lessons->first();

        $completeRes = $this->actingAs($player->user)->post("/play/learning/lessons/{$lesson->id}/complete");
        $completeRes->assertSessionHas('success', fn (string $msg) => str_contains($msg, '+25 XP'));

        $quiz = $module->quizzes->first();
        $answers = [];
        foreach ($quiz->questions as $q) {
            $answers[$q->id] = $q->correct_option;
        }
        $quizRes = $this->actingAs($player->user)->post("/play/learning/quizzes/{$quiz->id}/submit", ['answers' => $answers]);
        $quizRes->assertSessionHas('success', fn (string $msg) => str_contains($msg, '+90 XP'));

        // Orang tua menerima notifikasi kelulusan kuis.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $parent->id,
            'family_id' => $family->id,
            'type' => 'child_quiz_passed',
        ]);

        $this->actingAs($parent)->get('/parent/notifications')->assertOk();
        $this->actingAs($parent)->post('/parent/notifications/read-all')->assertRedirect();
        $this->assertSame(0, AppNotification::query()->where('user_id', $parent->id)->whereNull('read_at')->count());
    }

    public function test_savings_goals_and_family_rewards_are_isolated_per_family(): void
    {
        $parentA = User::factory()->create();
        $familyA = app(CreateFamilyAction::class)->execute($parentA, 'Keluarga A');
        $playerA = app(CreateChildAccountAction::class)->execute($parentA, $familyA, [
            'display_name' => 'Bima',
            'login_username' => 'bima',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        $parentB = User::factory()->create();
        $familyB = app(CreateFamilyAction::class)->execute($parentB, 'Keluarga B');
        $playerB = app(CreateChildAccountAction::class)->execute($parentB, $familyB, [
            'display_name' => 'Rina',
            'login_username' => 'rina',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_2',
        ]);

        // Savings goal anak A
        $this->actingAs($playerA->user)->post('/play/finbank/savings/goals', [
            'title' => 'Beli Sepeda Virtual',
            'target_amount' => 100000,
        ])->assertRedirect();
        $goalA = SavingsGoal::query()->where('player_id', $playerA->id)->firstOrFail();

        // Anak B tidak boleh menghapus/menyelesaikan target tabungan anak A.
        $this->actingAs($playerB->user)->delete("/play/finbank/savings/goals/{$goalA->id}")->assertForbidden();
        $this->actingAs($playerB->user)->post("/play/finbank/savings/goals/{$goalA->id}/complete")->assertForbidden();

        // Family reward oleh parent A
        app(GrantManualAllowanceAction::class)->execute($parentA, $playerA, 50000, 'Modal', (string) Str::uuid());
        $this->actingAs($parentA)->get('/parent/rewards')->assertOk();
        $this->actingAs($parentA)->post('/parent/rewards', [
            'player_id' => $playerA->id,
            'title' => 'Pilih menu makan malam',
            'target_type' => 'total_xp',
            'target_value' => 10,
        ])->assertRedirect();
        $rewardA = FamilyReward::query()->where('family_id', $familyA->id)->firstOrFail();

        // Parent B tidak boleh menandai reward keluarga A sebagai diberikan.
        $this->actingAs($parentB)->post("/parent/rewards/{$rewardA->id}/fulfill")->assertForbidden();
        $this->actingAs($parentA)->post("/parent/rewards/{$rewardA->id}/fulfill")->assertRedirect();
        $this->assertSame('fulfilled', $rewardA->fresh()->status);

        // Parent dashboard & allowances preselect render OK.
        $this->actingAs($parentA)->get('/parent/dashboard')->assertOk();
        $this->actingAs($parentA)->get("/parent/allowances?player={$playerA->id}")->assertOk();
        $this->actingAs($playerA->user)->get('/play/home')->assertOk();
        $this->actingAs($playerA->user)->get('/play/finbank/savings')->assertOk();
    }

    public function test_inertia_version_includes_manifest_hash_even_when_asset_url_is_set(): void
    {
        $assetUrl = 'https://yodi.my.id/money';
        config(['app.asset_url' => $assetUrl]);

        $manifest = public_path('build/manifest.json');
        $this->assertFileExists($manifest);

        $staleAssetOnlyVersion = hash('xxh128', $assetUrl);
        $expectedVersion = hash('xxh128', $assetUrl.'|'.hash_file('xxh128', $manifest));

        $staleResponse = $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $staleAssetOnlyVersion,
        ])->get('/child/login');

        $staleResponse->assertStatus(409);
        $staleResponse->assertHeader('X-Inertia-Location');

        $freshResponse = $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $expectedVersion,
        ])->get('/child/login');

        $freshResponse->assertOk();
        $freshResponse->assertJsonPath('version', $expectedVersion);
    }
}
