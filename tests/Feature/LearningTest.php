<?php

namespace Tests\Feature;

use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Learning\Events\LessonCompleted;
use App\Domain\Learning\Events\ModuleCompleted;
use App\Domain\Learning\Events\QuizCompleted;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LearningContentSeeder::class);
    }

    private function createFamilyWithChild(string $familyName = 'Keluarga Belajar', string $username = 'siti'): array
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

    public function test_seeder_is_idempotent_and_child_can_browse_and_complete_module(): void
    {
        // Seeder aman dijalankan ulang tanpa duplikasi.
        $this->seed(LearningContentSeeder::class);
        $this->assertSame(4, LearningModule::query()->count());
        $this->assertSame(8, LearningLesson::query()->count());
        $this->assertSame(4, Quiz::query()->count());

        Event::fake([LessonCompleted::class, ModuleCompleted::class]);

        [$parent, , $player] = $this->createFamilyWithChild();
        $module = LearningModule::query()->with('lessons')->firstOrFail();

        $this->actingAs($player->user)->get('/play/learning')->assertOk();
        $this->actingAs($player->user)->get("/play/learning/modules/{$module->slug}")->assertOk();

        foreach ($module->lessons as $lesson) {
            $this->actingAs($player->user)->get("/play/learning/lessons/{$lesson->id}")->assertOk();
            $this->actingAs($player->user)->post("/play/learning/lessons/{$lesson->id}/complete")->assertRedirect();
        }

        Event::assertDispatched(LessonCompleted::class, fn (LessonCompleted $e) => $e->firstTime === true);
        Event::assertDispatched(ModuleCompleted::class, 1);

        // Mengulang penyelesaian pelajaran tidak memicu firstTime=true atau ModuleCompleted kedua.
        $firstLesson = $module->lessons->first();
        $this->actingAs($player->user)->post("/play/learning/lessons/{$firstLesson->id}/complete")->assertRedirect();

        Event::assertDispatched(LessonCompleted::class, fn (LessonCompleted $e) => $e->firstTime === false);
        Event::assertDispatched(ModuleCompleted::class, 1);

        $this->assertSame(2, LearningProgress::query()->where('player_id', $player->id)->count());

        // Orang tua dapat melihat progress belajar anak di halaman detail.
        $this->actingAs($parent)->get("/parent/players/{$player->id}")->assertOk();
    }

    public function test_quiz_hides_answers_grades_server_side_and_blocks_cross_family_attempt_view(): void
    {
        Event::fake([QuizCompleted::class]);

        [, , $playerA] = $this->createFamilyWithChild('Keluarga A', 'anaka');
        [, , $playerB] = $this->createFamilyWithChild('Keluarga B', 'anakb');
        $quiz = Quiz::query()->with('questions')->firstOrFail();

        // Pastikan correct_option tidak pernah dikirim pada halaman kuis sebelum submit.
        $quizPage = $this->actingAs($playerA->user)->get("/play/learning/quizzes/{$quiz->id}");
        $quizPage->assertOk();
        $pageData = $quizPage->viewData('page')['props'];
        foreach ($pageData['questions'] as $question) {
            $this->assertArrayNotHasKey('correct_option', $question);
            $this->assertArrayNotHasKey('explanation', $question);
        }

        // Kirim jawaban salah tetapi coba manipulasi score=100 & is_passed=true dari klien.
        $wrongAnswers = [];
        foreach ($quiz->questions as $q) {
            $wrongAnswers[$q->id] = $q->correct_option === 'a' ? 'b' : 'a';
        }

        $submit = $this->actingAs($playerA->user)->post("/play/learning/quizzes/{$quiz->id}/submit", [
            'answers' => $wrongAnswers,
            'score' => 100,
            'is_passed' => true,
        ]);

        $attempt = QuizAttempt::query()->where('player_id', $playerA->id)->firstOrFail();
        $submit->assertRedirect(route('play.learning.attempts.show', $attempt->id));

        $this->assertSame(0, (int) $attempt->score);
        $this->assertFalse($attempt->is_passed);
        $this->assertFalse($attempt->is_perfect);
        Event::assertDispatched(QuizCompleted::class, 1);

        // Anak keluarga B tidak boleh melihat hasil kuis anak keluarga A.
        $this->actingAs($playerB->user)
            ->get("/play/learning/attempts/{$attempt->id}")
            ->assertForbidden();

        // Kirim jawaban benar semua -> nilai 100, lulus & sempurna.
        $correctAnswers = [];
        foreach ($quiz->questions as $q) {
            $correctAnswers[$q->id] = $q->correct_option;
        }
        $this->actingAs($playerA->user)->post("/play/learning/quizzes/{$quiz->id}/submit", [
            'answers' => $correctAnswers,
        ])->assertRedirect();

        $perfect = QuizAttempt::query()->where('player_id', $playerA->id)->latest('id')->firstOrFail();
        $this->assertSame(100, (int) $perfect->score);
        $this->assertTrue($perfect->is_passed);
        $this->assertTrue($perfect->is_perfect);
        $this->assertSame(2, (int) $perfect->attempt_number);

        $this->actingAs($playerA->user)->get("/play/learning/attempts/{$perfect->id}")->assertOk();
    }

    public function test_quiz_enforces_max_attempts_and_unpublished_lesson_returns_404(): void
    {
        [, , $player] = $this->createFamilyWithChild();
        $quiz = Quiz::query()->with('questions')->firstOrFail();
        $quiz->update(['max_attempts' => 1]);

        $answers = [];
        foreach ($quiz->questions as $q) {
            $answers[$q->id] = $q->correct_option;
        }

        $this->actingAs($player->user)->post("/play/learning/quizzes/{$quiz->id}/submit", ['answers' => $answers])->assertRedirect();
        $this->actingAs($player->user)->post("/play/learning/quizzes/{$quiz->id}/submit", ['answers' => $answers])->assertSessionHasErrors('answers');

        $lesson = LearningLesson::query()->firstOrFail();
        $lesson->update(['is_published' => false]);
        $this->actingAs($player->user)->get("/play/learning/lessons/{$lesson->id}")->assertNotFound();
    }
}
