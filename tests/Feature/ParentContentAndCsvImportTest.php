<?php

namespace Tests\Feature;

use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizQuestion;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Database\Seeders\FinancialFoundationSeeder;
use Database\Seeders\GamificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ParentContentAndCsvImportTest extends TestCase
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

    public function test_admin_and_parent_can_download_csv_template(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $parent = User::factory()->create();
        app(CreateFamilyAction::class)->execute($parent, 'Keluarga Template');

        foreach (['admin.learning.csv-template', 'parent.learning.csv-template'] as $idx => $routeName) {
            $actor = $idx === 0 ? $admin : $parent;
            $response = $this->actingAs($actor)->get(route($routeName));
            $response->assertOk();
            $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
            $content = $response->getContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
            $this->assertStringContainsString('row_type,category_title,module_title', $content);
        }
    }

    public function test_admin_csv_import_creates_global_content_and_rejects_invalid_rows_atomically(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga A');
        $child = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Alya',
            'login_username' => 'alya_csv',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        // Test semicolon delimiter (umum dari Excel locale Indonesia).
        $validCsv = implode("\n", [
            'row_type;category_title;module_title;module_difficulty;module_summary;lesson_title;lesson_type;lesson_minutes;lesson_body;quiz_title;quiz_pass_score;question_text;option_a;option_b;option_c;option_d;correct_option;explanation',
            'lesson;Uang Saku;Atur Uang Mingguan;pemula;Ringkasan;Catat Jajan;article;5;Paragraf 1.\\n\\nParagraf 2 VRp5.000.;;;;;;;;;',
            'question;Uang Saku;Atur Uang Mingguan;pemula;Ringkasan;;;;;Kuis Mingguan;80;Apa gunanya mencatat jajan?;Tahu alur uang;Boros;Lupa;Bingung;a;Agar hemat',
        ]);

        $file = UploadedFile::fake()->createWithContent('konten.csv', $validCsv);

        $this->actingAs($admin)->post(route('admin.learning.import-csv'), ['csv_file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $module = LearningModule::query()->where('title', 'Atur Uang Mingguan')->firstOrFail();
        $this->assertNull($module->family_id);
        $this->assertSame('global', $module->public_status);
        $this->assertSame(1, LearningLesson::query()->where('module_id', $module->id)->count());
        $quiz = Quiz::query()->where('module_id', $module->id)->firstOrFail();
        $this->assertSame(1, QuizQuestion::query()->where('quiz_id', $quiz->id)->count());

        // Anak bisa melihat modul global hasil import CSV.
        $this->actingAs($child->user)->get(route('play.learning.modules.show', $module->slug))->assertOk();

        // Baris invalid wajib ditolak penuh tanpa menyimpan baris valid sebelumnya.
        $badCsv = implode("\n", [
            'row_type,category_title,module_title,module_difficulty,module_summary,lesson_title,lesson_type,lesson_minutes,lesson_body,quiz_title,quiz_pass_score,question_text,option_a,option_b,option_c,option_d,correct_option,explanation',
            'lesson,Kategori Gagal,Modul Gagal,pemula,Ringkas,Judul OK,article,4,Isi cukup panjang,,,,,,,,',
            'question,Kategori Gagal,Modul Gagal,pemula,Ringkas,,,,,Kuis Gagal,75,Pertanyaan?,A,B,C,D,z,Salah huruf',
        ]);
        $badFile = UploadedFile::fake()->createWithContent('rusak.csv', $badCsv);

        $this->actingAs($admin)->post(route('admin.learning.import-csv'), ['csv_file' => $badFile])
            ->assertSessionHasErrors('csv_file');

        $this->assertDatabaseMissing('learning_modules', ['title' => 'Modul Gagal']);
    }

    public function test_parent_private_content_isolation_and_public_approval_workflow(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $parentA = User::factory()->create();
        $familyA = app(CreateFamilyAction::class)->execute($parentA, 'Keluarga A');
        $childA = app(CreateChildAccountAction::class)->execute($parentA, $familyA, [
            'display_name' => 'Ani',
            'login_username' => 'ani_priv',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        $parentB = User::factory()->create();
        $familyB = app(CreateFamilyAction::class)->execute($parentB, 'Keluarga B');
        $childB = app(CreateChildAccountAction::class)->execute($parentB, $familyB, [
            'display_name' => 'Budi',
            'login_username' => 'budi_priv',
            'pin' => '4829',
            'avatar_key' => 'penjelajah_2',
        ]);

        $csv = implode("\n", [
            'row_type,category_title,module_title,module_difficulty,module_summary,lesson_title,lesson_type,lesson_minutes,lesson_body,quiz_title,quiz_pass_score,question_text,option_a,option_b,option_c,option_d,correct_option,explanation',
            'lesson,Kategori Privat A,Misi Tabungan Keluarga A,pemula,Khusus keluarga A,Menyisihkan Uang Lebaran,article,5,Simpan separuh uang lebaran di Tabungan Pintar.,,,,,,,,,',
            'question,Kategori Privat A,Misi Tabungan Keluarga A,pemula,Khusus keluarga A,,,,,Kuis Uang Lebaran,70,Berapa sebaiknya yang ditabung?,Separuh,Tidak ada,Semua dihabiskan,Dibuang,a,Bagus untuk masa depan',
        ]);
        $file = UploadedFile::fake()->createWithContent('keluarga_a.csv', $csv);

        $this->actingAs($parentA)->post(route('parent.learning.import-csv'), ['csv_file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $module = LearningModule::query()->where('title', 'Misi Tabungan Keluarga A')->firstOrFail();
        $lesson = LearningLesson::query()->where('module_id', $module->id)->firstOrFail();
        $quiz = Quiz::query()->where('module_id', $module->id)->firstOrFail();
        $question = QuizQuestion::query()->where('quiz_id', $quiz->id)->firstOrFail();

        $this->assertSame($familyA->id, (int) $module->family_id);
        $this->assertSame('private', $module->public_status);

        // Anak A dapat membuka modul, pelajaran, dan kuis keluarganya.
        $this->actingAs($childA->user)->get(route('play.learning.modules.show', $module->slug))->assertOk();
        $this->actingAs($childA->user)->get(route('play.learning.lessons.show', $lesson))->assertOk();
        $this->actingAs($childA->user)->get(route('play.learning.quizzes.show', $quiz))->assertOk();

        // Anak B tidak boleh melihat maupun mengakses konten privat Keluarga A.
        $this->actingAs($childB->user)->get(route('play.learning.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories', fn ($cats) => collect($cats)->every(fn ($c) => collect($c['modules'])->every(fn ($m) => $m['id'] !== $module->id))));
        $this->actingAs($childB->user)->get(route('play.learning.modules.show', $module->slug))->assertNotFound();
        $this->actingAs($childB->user)->get(route('play.learning.lessons.show', $lesson))->assertNotFound();
        $this->actingAs($childB->user)->post(route('play.learning.lessons.complete', $lesson))->assertNotFound();
        $this->actingAs($childB->user)->get(route('play.learning.quizzes.show', $quiz))->assertNotFound();
        $this->actingAs($childB->user)->post(route('play.learning.quizzes.submit', $quiz), [
            'answers' => [$question->id => 'a'],
        ])->assertNotFound();

        // Orang tua B dilarang memodifikasi / share / hapus modul Keluarga A.
        $this->actingAs($parentB)->post(route('parent.learning.modules.share-public', $module))->assertForbidden();
        $this->actingAs($parentB)->delete(route('parent.learning.modules.destroy', $module))->assertForbidden();

        // Orang tua A mengajukan ke publik -> status pending, Anak B tetap belum bisa melihat.
        $this->actingAs($parentA)->post(route('parent.learning.modules.share-public', $module))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('pending', $module->fresh()->public_status);
        $this->actingAs($childB->user)->get(route('play.learning.modules.show', $module->slug))->assertNotFound();

        // Admin menolak dulu dengan catatan -> tetap tersembunyi dari Anak B, Orang Tua A mendapat notifikasi.
        $this->actingAs($admin)->post(route('admin.learning.modules.reject-public', $module), [
            'review_note' => 'Tambahkan contoh angka VRp.',
        ])->assertRedirect();
        $this->assertSame('rejected', $module->fresh()->public_status);
        $this->assertSame('Tambahkan contoh angka VRp.', $module->fresh()->review_note);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $parentA->id,
            'type' => 'learning_public_rejected',
        ]);
        $this->actingAs($childB->user)->get(route('play.learning.modules.show', $module->slug))->assertNotFound();

        // Orang tua A mengajukan ulang, lalu admin menyetujui -> kini Anak B BISA mengakses!
        $this->actingAs($parentA)->post(route('parent.learning.modules.share-public', $module))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.learning.modules.approve-public', $module), [
            'review_note' => 'Bagus dan bermanfaat!',
        ])->assertRedirect();

        $this->assertSame('approved', $module->fresh()->public_status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $parentA->id,
            'type' => 'learning_public_approved',
        ]);
        $this->actingAs($childB->user)->get(route('play.learning.modules.show', $module->slug))->assertOk();
        $this->actingAs($childB->user)->get(route('play.learning.lessons.show', $lesson))->assertOk();
        $this->actingAs($childB->user)->get(route('play.learning.quizzes.show', $quiz))->assertOk();

        // Parent A tidak boleh menghapus modul yang sudah disetujui untuk publik.
        $this->actingAs($parentA)->delete(route('parent.learning.modules.destroy', $module))->assertSessionHas('error');
        $this->assertDatabaseHas('learning_modules', ['id' => $module->id]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'parent.learning_csv_imported']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'parent.learning_module_shared_public']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.learning_module_rejected']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.learning_module_approved']);
    }
}
