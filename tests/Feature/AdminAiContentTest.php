<?php

namespace Tests\Feature;

use App\Domain\AI\Models\AiSetting;
use App\Domain\Identity\Enums\PlatformRole;
use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAiContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_ai_settings_or_generate(): void
    {
        $user = User::factory()->create(['platform_role' => PlatformRole::User]);

        $this->actingAs($user)->get(route('admin.ai.index'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.ai.settings.update'), [
            'model' => 'gemini-4-hydrogen',
            'thinking_level' => 'low',
            'is_enabled' => true,
        ])->assertForbidden();
    }

    public function test_admin_api_key_is_encrypted_masked_and_tested_via_hydrogen_endpoint(): void
    {
        $admin = User::factory()->create(['platform_role' => PlatformRole::Admin]);
        $secretKey = 'AIzaSyTestSecretKey1234567890';

        $this->actingAs($admin)->patch(route('admin.ai.settings.update'), [
            'model' => 'gemini-4-hydrogen',
            'thinking_level' => 'low',
            'is_enabled' => true,
            'api_key' => $secretKey,
        ])->assertRedirect();

        // Nilai mentah di database wajib terenkripsi.
        $rawEncrypted = (string) DB::table('ai_settings')->where('provider', 'gemini')->value('api_key_encrypted');
        $this->assertNotSame($secretKey, $rawEncrypted);
        $this->assertNotEmpty($rawEncrypted);

        // Props Inertia tidak pernah mengirim API key asli.
        $this->actingAs($admin)->get(route('admin.ai.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('aiSetting.has_api_key', true)
                ->where('aiSetting.model', 'gemini-4-hydrogen')
                ->where('aiSetting.masked_api_key', fn ($val) => is_string($val) && str_contains($val, '•') && $val !== $secretKey));

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'OK']]]],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)->post(route('admin.ai.test'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSent(fn (ClientRequest $req) => $req->hasHeader('x-goog-api-key', $secretKey)
            && ! str_contains($req->url(), $secretKey));
    }

    public function test_admin_can_generate_full_module_package_with_gemini_hydrogen(): void
    {
        $admin = User::factory()->create(['platform_role' => PlatformRole::Admin]);
        $category = LearningCategory::query()->create([
            'title' => 'Dasar Uang',
            'slug' => 'dasar-uang',
            'description' => 'Pengenalan uang',
            'icon_key' => 'book',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        AiSetting::query()->create([
            'provider' => 'gemini',
            'model' => 'gemini-4-hydrogen',
            'api_key_encrypted' => 'AIzaSyFakeKeyForModuleTest999',
            'thinking_level' => 'low',
            'is_enabled' => true,
        ]);

        $payload = json_encode([
            'module' => [
                'title' => 'Belanja Cerdas di Kantin',
                'summary' => 'Belajar memilih jajan sehat sesuai anggaran VRp.',
                'difficulty' => 'pemula',
            ],
            'lessons' => [
                [
                    'title' => 'Membuat Daftar Jajan',
                    'content_type' => 'article',
                    'estimated_minutes' => 4,
                    'body' => "Paragraf satu.\n\nParagraf dua VRp10.000.\n\nParagraf tiga.",
                ],
                [
                    'title' => 'Menahan Jajan Dadakan',
                    'content_type' => 'interactive',
                    'estimated_minutes' => 5,
                    'body' => "P1.\n\nP2.\n\nP3.",
                ],
            ],
            'quiz' => [
                'title' => 'Kuis Belanja Cerdas',
                'description' => 'Uji pilihanmu.',
                'pass_score' => 75,
                'questions' => [
                    [
                        'question_text' => 'Apa langkah pertama sebelum jajan?',
                        'option_a' => 'Bikin anggaran',
                        'option_b' => 'Habiskan semua VRp',
                        'option_c' => 'Pinjam teman',
                        'option_d' => 'Tidak tahu',
                        'correct_option' => 'a',
                        'explanation' => 'Anggaran membantu uang cukup.',
                    ],
                    [
                        'question_text' => 'Sisa uang saku sebaiknya?',
                        'option_a' => 'Dibuang',
                        'option_b' => 'Ditabung',
                        'option_c' => 'Hilang',
                        'option_d' => 'Dipakai semua',
                        'correct_option' => 'b',
                        'explanation' => 'Menabung melatih tujuan masa depan.',
                    ],
                ],
            ],
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [
                        ['thought' => true, 'text' => 'Saya sedang menyusun modul ini...'],
                        ['text' => $payload],
                    ]]],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)->post(route('admin.ai.generate'), [
            'mode' => 'module_package',
            'topic' => 'Belanja cerdas di kantin sekolah',
            'category_id' => $category->id,
            'difficulty' => 'pemula',
            'lesson_count' => 2,
            'question_count' => 2,
            'publish_immediately' => true,
        ])->assertRedirect(route('admin.learning.index'))
            ->assertSessionHas('success');

        $module = LearningModule::query()->where('title', 'Belanja Cerdas di Kantin')->firstOrFail();
        $this->assertTrue($module->is_published);
        $this->assertSame(2, LearningLesson::query()->where('module_id', $module->id)->count());
        $quiz = Quiz::query()->where('module_id', $module->id)->firstOrFail();
        $this->assertSame(2, QuizQuestion::query()->where('quiz_id', $quiz->id)->count());
    }

    public function test_api_key_rejects_whitespace_or_multiline_error_text(): void
    {
        $admin = User::factory()->create(['platform_role' => PlatformRole::Admin]);

        $this->actingAs($admin)->patch(route('admin.ai.settings.update'), [
            'model' => 'gemini-4-hydrogen',
            'thinking_level' => 'low',
            'is_enabled' => true,
            'api_key' => "Illuminate\\Foundation\\ViteManifestNotFoundException\nvendor\\file.php",
        ])->assertSessionHasErrors('api_key');
    }
}
