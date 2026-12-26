<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Family\Models\Family;
use App\Domain\Identity\Enums\PlatformRole;
use App\Domain\Identity\Models\UserConsent;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationAuthAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc001_parent_can_register_without_email_verification_and_consent_is_recorded(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'PasswordAman123',
            'password_confirmation' => 'PasswordAman123',
            'accept_privacy' => true,
        ]);

        $response->assertRedirect(route('parent.onboarding.family'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame(PlatformRole::User, $user->platform_role);
        $this->assertNotNull($user->email_verified_at);

        $this->assertDatabaseHas('user_consents', [
            'parent_user_id' => $user->id,
            'consent_type' => 'privacy_policy',
            'policy_version' => '1.0',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $user->id,
            'action' => 'parent.registered',
        ]);
    }

    public function test_parent_register_short_password_and_validation_use_indonesian_messages(): void
    {
        app()->setLocale('id');

        $response = $this->from('/register')->post('/register', [
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'password' => '1234',
            'password_confirmation' => '1234',
            'accept_privacy' => true,
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'password' => 'Kata sandi minimal 8 karakter.',
        ]);

        $translated = __('validation.min.string', ['attribute' => 'kata sandi', 'min' => 8]);
        $this->assertSame('Kata sandi minimal 8 karakter.', $translated);
    }

    public function test_tc002_verified_parent_can_create_family_world_with_unique_code(): void
    {
        $parent = User::factory()->create();

        $response = $this->actingAs($parent)->post('/parent/families', [
            'name' => 'Keluarga Harmoni',
            'timezone' => 'Asia/Jakarta',
        ]);

        $response->assertRedirect(route('parent.dashboard'));

        $family = Family::query()->where('created_by', $parent->id)->firstOrFail();
        $this->assertStringStartsWith('FQ-', $family->family_code);
        $this->assertSame('Asia/Jakarta', $family->timezone);

        $this->assertDatabaseHas('family_members', [
            'family_id' => $family->id,
            'user_id' => $parent->id,
            'role' => 'parent',
            'status' => 'active',
        ]);

        // Tidak boleh membuat Family World kedua untuk akun yang sama.
        $second = $this->actingAs($parent)->post('/parent/families', [
            'name' => 'Keluarga Kedua',
            'timezone' => 'Asia/Jakarta',
        ]);
        $second->assertSessionHasErrors('name');
    }

    public function test_tc003_parent_can_create_child_without_email_and_child_can_login(): void
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Maju');

        $response = $this->actingAs($parent)->post('/parent/players', [
            'display_name' => 'Raka',
            'login_username' => 'raka_01',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
            'consent_accepted' => true,
        ]);

        $response->assertRedirect(route('parent.players.index'));

        $player = PlayerProfile::query()->where('family_id', $family->id)->firstOrFail();
        $childUser = $player->user;

        $this->assertNull($childUser->email);
        $this->assertSame('raka_01', $player->login_username);
        $this->assertSame(0, $player->total_xp);
        $this->assertSame(1, $player->current_level);

        $this->assertDatabaseHas('user_consents', [
            'family_id' => $family->id,
            'parent_user_id' => $parent->id,
            'child_user_id' => $childUser->id,
            'consent_type' => 'child_account_creation',
        ]);

        // Logout parent, login sebagai anak memakai kode keluarga + username + PIN.
        $this->post('/logout');

        $loginResponse = $this->post('/child/login', [
            'family_code' => strtolower($family->family_code),
            'username' => 'RAKA_01',
            'pin' => '4829',
        ]);

        $loginResponse->assertRedirect(route('play.world'));
        $this->assertAuthenticatedAs($childUser);
    }

    public function test_child_can_login_with_username_and_pin_only_and_username_is_globally_unique(): void
    {
        $parentA = User::factory()->create();
        $familyA = app(CreateFamilyAction::class)->execute($parentA, 'Keluarga Satu');
        $player = app(CreateChildAccountAction::class)->execute($parentA, $familyA, [
            'display_name' => 'Kirana',
            'login_username' => 'kirana_unik',
            'pin' => '1234',
            'avatar_key' => 'penjelajah_1',
        ]);

        // Login hanya memakai username + PIN (tanpa kode keluarga).
        $response = $this->post('/child/login', [
            'username' => 'KIRANA_UNIK',
            'pin' => '1234',
        ]);
        $response->assertRedirect(route('play.world'));
        $this->assertAuthenticatedAs($player->user);
        $this->post('/logout');

        // PIN salah tanpa kode keluarga mengembalikan error pada field username.
        $badPin = $this->post('/child/login', [
            'username' => 'kirana_unik',
            'pin' => '9999',
        ]);
        $badPin->assertSessionHasErrors('username');
        $this->assertGuest();

        // Keluarga lain tidak boleh memakai username anak yang sama.
        $parentB = User::factory()->create();
        $familyB = app(CreateFamilyAction::class)->execute($parentB, 'Keluarga Dua');
        $this->actingAs($parentB)->post('/parent/players', [
            'display_name' => 'Kirana Lain',
            'login_username' => 'kirana_unik',
            'pin' => '5678',
            'avatar_key' => 'penjelajah_2',
        ])->assertSessionHasErrors('login_username');
    }

    public function test_child_cannot_login_when_pin_wrong_or_account_inactive(): void
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Aman');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Nadia',
            'login_username' => 'nadia',
            'pin' => '7788',
            'avatar_key' => 'penjelajah_2',
        ]);

        $badPin = $this->post('/child/login', [
            'family_code' => $family->family_code,
            'username' => 'nadia',
            'pin' => '0000',
        ]);
        $badPin->assertSessionHasErrors('family_code');
        $this->assertGuest();

        // Nonaktifkan akun anak lewat aksi orang tua.
        $this->actingAs($parent)->patch("/parent/players/{$player->id}", [
            'display_name' => 'Nadia',
            'avatar_key' => 'penjelajah_2',
            'status' => 'inactive',
        ])->assertRedirect();

        $this->post('/logout');

        $inactiveAttempt = $this->post('/child/login', [
            'family_code' => $family->family_code,
            'username' => 'nadia',
            'pin' => '7788',
        ]);
        $inactiveAttempt->assertSessionHasErrors('family_code');
        $this->assertGuest();
    }

    public function test_tc004_cross_family_access_and_family_id_spoofing_are_blocked(): void
    {
        $parentA = User::factory()->create();
        $familyA = app(CreateFamilyAction::class)->execute($parentA, 'Keluarga A');

        $parentB = User::factory()->create();
        $familyB = app(CreateFamilyAction::class)->execute($parentB, 'Keluarga B');
        $childB = app(CreateChildAccountAction::class)->execute($parentB, $familyB, [
            'display_name' => 'Anak B',
            'login_username' => 'anakb',
            'pin' => '1234',
            'avatar_key' => 'penjelajah_3',
        ]);

        // Parent A mencoba melihat detail anak keluarga B.
        $this->actingAs($parentA)
            ->get("/parent/players/{$childB->id}")
            ->assertForbidden();

        // Parent A mencoba mengubah anak keluarga B.
        $this->actingAs($parentA)
            ->patch("/parent/players/{$childB->id}", [
                'display_name' => 'Dibajak',
                'avatar_key' => 'penjelajah_1',
                'status' => 'inactive',
            ])
            ->assertForbidden();

        $this->assertSame('Anak B', $childB->fresh()->display_name);

        // Parent A mencoba menyisipkan family_id milik keluarga B saat membuat anak.
        $this->actingAs($parentA)->post('/parent/players', [
            'family_id' => $familyB->id,
            'display_name' => 'Anak A',
            'login_username' => 'anaka',
            'pin' => '5566',
            'avatar_key' => 'penjelajah_4',
            'consent_accepted' => true,
        ])->assertRedirect(route('parent.players.index'));

        $this->assertDatabaseHas('player_profiles', [
            'family_id' => $familyA->id,
            'login_username' => 'anaka',
        ]);
        $this->assertDatabaseMissing('player_profiles', [
            'family_id' => $familyB->id,
            'login_username' => 'anaka',
        ]);
    }

    public function test_tc024_role_based_access_control_enforced_for_all_roles(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga RBAC');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Dina',
            'login_username' => 'dina',
            'pin' => '4321',
            'avatar_key' => 'penjelajah_5',
        ]);
        $childUser = $player->user;

        // Anak tidak boleh masuk menu parent atau admin.
        $this->actingAs($childUser)->get('/parent/dashboard')->assertForbidden();
        $this->actingAs($childUser)->get('/parent/players')->assertForbidden();
        $this->actingAs($childUser)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($childUser)->get('/play/home')->assertOk();

        // Orang tua tidak boleh masuk menu admin atau child.
        $this->actingAs($parent)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($parent)->get('/play/home')->assertForbidden();
        $this->actingAs($parent)->get('/parent/dashboard')->assertOk();

        // Admin hanya boleh akses admin dashboard, tidak menyamar ke parent/play.
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/parent/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/play/home')->assertForbidden();
    }

    public function test_child_can_update_own_profile_and_parent_pin_reset_hashes_password(): void
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Profil');
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Seno',
            'login_username' => 'seno',
            'pin' => '1111',
            'avatar_key' => 'penjelajah_1',
        ]);

        // Anak memperbarui profilnya sendiri.
        $this->actingAs($player->user)->patch('/play/profile', [
            'display_name' => 'Seno Keren',
            'avatar_key' => 'penjelajah_6',
        ])->assertRedirect();

        $this->assertDatabaseHas('player_profiles', [
            'id' => $player->id,
            'display_name' => 'Seno Keren',
            'avatar_key' => 'penjelajah_6',
        ]);

        // Parent mereset PIN anak -> tetap ter-hash dan bisa dipakai login baru.
        $this->actingAs($parent)->patch("/parent/players/{$player->id}", [
            'display_name' => 'Seno Keren',
            'avatar_key' => 'penjelajah_6',
            'status' => 'active',
            'pin' => '9988',
        ])->assertRedirect();

        $this->post('/logout');

        $this->post('/child/login', [
            'family_code' => $family->family_code,
            'username' => 'seno',
            'pin' => '9988',
        ])->assertRedirect(route('play.world'));

        $this->assertAuthenticatedAs($player->user);

        // Audit log bersifat append-only (tidak boleh diubah atau dihapus via Eloquent).
        $log = AuditLog::query()->firstOrFail();
        $log->action = 'tampered';
        $this->assertFalse($log->save());
        $this->assertFalse($log->delete());
        $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);

        $this->assertSame(1, UserConsent::query()->where('child_user_id', $player->user_id)->count());
    }
}
