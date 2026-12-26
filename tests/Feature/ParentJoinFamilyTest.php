<?php

namespace Tests\Feature;

use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ParentJoinFamilyTest extends TestCase
{
    use RefreshDatabase;

    public function test_second_parent_can_join_existing_family_via_code_and_view_children(): void
    {
        $ayah = User::factory()->create(['name' => 'Ayah Budi']);
        $family = app(CreateFamilyAction::class)->execute($ayah, 'Keluarga Harmoni');
        $child = app(CreateChildAccountAction::class)->execute($ayah, $family, [
            'display_name' => 'Salsa',
            'login_username' => 'salsa_h',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        $ibu = User::factory()->create(['name' => 'Ibu Rina']);

        // Ibu masuk menggunakan kode keluarga huruf kecil (case-insensitive).
        $this->actingAs($ibu)
            ->post(route('parent.families.join'), [
                'family_code' => strtolower($family->family_code),
            ])
            ->assertRedirect(route('parent.dashboard'));

        // Ibu langsung bisa melihat anak di dashboard dan halaman detail anak.
        $this->actingAs($ibu)->get(route('parent.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('family.id', $family->id)
                ->has('players', 1));

        $this->actingAs($ibu)->get(route('parent.players.show', $child->id))
            ->assertOk();

        // Ayah mendapat notifikasi saat Ibu bergabung.
        $this->assertTrue(
            AppNotification::query()
                ->where('family_id', $family->id)
                ->where('user_id', $ayah->id)
                ->where('type', 'parent_joined_family')
                ->exists(),
        );
    }

    public function test_parent_cannot_join_invalid_code_or_switch_away_when_family_has_children(): void
    {
        $ayah = User::factory()->create();
        $familyA = app(CreateFamilyAction::class)->execute($ayah, 'Keluarga A');
        app(CreateChildAccountAction::class)->execute($ayah, $familyA, [
            'display_name' => 'Raka',
            'login_username' => 'raka_a',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        $ibu = User::factory()->create();
        $this->actingAs($ibu)->post(route('parent.families.join'), [
            'family_code' => 'FQ-ZZZZ',
        ])->assertSessionHasErrors('family_code');

        // Ibu sempat membuat keluarga kosong lalu pindah ke Keluarga A -> diperbolehkan.
        app(CreateFamilyAction::class)->execute($ibu, 'Keluarga Sementara');
        $this->actingAs($ibu)->post(route('parent.families.join'), [
            'family_code' => $familyA->family_code,
        ])->assertRedirect(route('parent.dashboard'));

        // Ayah (yang keluarganya punya anak) tidak boleh pindah ke keluarga lain.
        $other = User::factory()->create();
        $familyB = app(CreateFamilyAction::class)->execute($other, 'Keluarga B');
        $this->actingAs($ayah)->post(route('parent.families.join'), [
            'family_code' => $familyB->family_code,
        ])->assertSessionHasErrors('family_code');
    }
}
