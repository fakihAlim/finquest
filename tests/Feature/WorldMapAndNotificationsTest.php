<?php

namespace Tests\Feature;

use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Database\Seeders\FinancialFoundationSeeder;
use Database\Seeders\GamificationSeeder;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorldMapAndNotificationsTest extends TestCase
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

    private function createChild(string $familyName, string $username): array
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, $familyName);
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => ucfirst($username),
            'login_username' => $username,
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        return [$parent, $family, $player];
    }

    public function test_world_map_renders_with_accurate_stats_and_notifications_are_isolated(): void
    {
        [$parentA, , $playerA] = $this->createChild('Keluarga Peta A', 'raka');
        [, , $playerB] = $this->createChild('Keluarga Peta B', 'sinta');

        app(GrantManualAllowanceAction::class)->execute($parentA, $playerA, 75000, 'Uang saku peta', (string) Str::uuid());

        $world = $this->actingAs($playerA->user)->get('/play/world');
        $world->assertOk();
        $props = $world->viewData('page')['props'];
        $this->assertSame('VRp75.000', $props['stats']['total_assets_label']);
        $this->assertSame('Keluarga Peta A', $props['familyName']);

        $this->actingAs($playerA->user)->get('/play/home')->assertOk();
        $this->actingAs($playerA->user)->get('/play/notifications')->assertOk();

        $notificationA = AppNotification::query()->where('user_id', $playerA->user_id)->firstOrFail();
        $this->assertNull($notificationA->read_at);

        // Anak keluarga B tidak boleh menandai dibaca notifikasi anak keluarga A.
        $this->actingAs($playerB->user)
            ->post("/play/notifications/{$notificationA->id}/read")
            ->assertForbidden();
        $this->assertNull($notificationA->fresh()->read_at);

        // Orang tua tidak dapat masuk ke World Map / notifikasi anak.
        $this->actingAs($parentA)->get('/play/world')->assertForbidden();
        $this->actingAs($parentA)->get('/play/notifications')->assertForbidden();

        // Anak pemilik dapat menandai dibaca.
        $this->actingAs($playerA->user)
            ->post("/play/notifications/{$notificationA->id}/read")
            ->assertRedirect();
        $this->assertNotNull($notificationA->fresh()->read_at);
    }

    public function test_mark_all_notifications_read_only_affects_current_child(): void
    {
        [$parentA, , $playerA] = $this->createChild('Keluarga A', 'anaka');
        [$parentB, , $playerB] = $this->createChild('Keluarga B', 'anakb');

        app(GrantManualAllowanceAction::class)->execute($parentA, $playerA, 10000, 'A1', (string) Str::uuid());
        app(GrantManualAllowanceAction::class)->execute($parentA, $playerA, 20000, 'A2', (string) Str::uuid());
        app(GrantManualAllowanceAction::class)->execute($parentB, $playerB, 15000, 'B1', (string) Str::uuid());

        $this->actingAs($playerA->user)->post('/play/notifications/read-all')->assertRedirect();

        $this->assertSame(0, AppNotification::query()->where('user_id', $playerA->user_id)->whereNull('read_at')->count());
        $this->assertSame(1, AppNotification::query()->where('user_id', $playerB->user_id)->whereNull('read_at')->count());
    }
}
