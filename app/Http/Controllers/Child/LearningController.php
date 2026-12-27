<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Learning\Actions\CompleteLessonAction;
use App\Domain\Learning\Actions\SubmitQuizAttemptAction;
use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizAttempt;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\SubmitQuizRequest;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function index(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $completedLessonIds = LearningProgress::query()
            ->where('player_id', $player->id)
            ->where('status', 'completed')
            ->pluck('lesson_id')
            ->all();

        $passedQuizIds = QuizAttempt::query()
            ->where('player_id', $player->id)
            ->where('is_passed', true)
            ->pluck('quiz_id')
            ->unique()
            ->all();

        $categories = LearningCategory::query()
            ->where('is_published', true)
            ->visibleToFamily($player->family_id)
            ->with([
                'modules' => fn ($q) => $q
                    ->where('is_published', true)
                    ->visibleToFamily($player->family_id)
                    ->with([
                        'lessons' => fn ($lq) => $lq->where('is_published', true)->orderBy('sort_order'),
                        'quizzes' => fn ($qq) => $qq->where('is_published', true),
                    ]),
            ])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (LearningCategory $cat) => $cat->modules->isNotEmpty())
            ->values()
            ->map(function (LearningCategory $cat) use ($completedLessonIds, $passedQuizIds): array {
                return [
                    'id' => $cat->id,
                    'title' => $cat->title,
                    'description' => $cat->description,
                    'modules' => $cat->modules->map(function (LearningModule $mod) use ($completedLessonIds, $passedQuizIds): array {
                        $totalLessons = $mod->lessons->count();
                        $doneLessons = $mod->lessons->whereIn('id', $completedLessonIds)->count();
                        $quiz = $mod->quizzes->first();

                        return [
                            'id' => $mod->id,
                            'slug' => $mod->slug,
                            'title' => $mod->title,
                            'summary' => $mod->summary,
                            'difficulty' => $mod->difficulty,
                            'completed_lessons' => $doneLessons,
                            'total_lessons' => $totalLessons,
                            'progress_percent' => $totalLessons > 0 ? (int) round(($doneLessons / $totalLessons) * 100) : 0,
                            'has_quiz' => $quiz !== null,
                            'quiz_passed' => $quiz !== null && in_array($quiz->id, $passedQuizIds, true),
                            'is_family_private' => $mod->family_id !== null && $mod->public_status !== 'approved',
                        ];
                    })->values()->all(),
                ];
            });

        return Inertia::render('Child/Learning/Index', [
            'categories' => $categories,
        ]);
    }

    public function showModule(Request $request, LearningModule $module): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $module->loadMissing([
            'category',
            'lessons' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
            'quizzes' => fn ($q) => $q->where('is_published', true)->withCount('questions'),
        ]);

        abort_unless(
            $module->category->is_published && $module->isVisibleToFamily($player->family_id),
            404,
        );

        $completedIds = LearningProgress::query()
            ->where('player_id', $player->id)
            ->where('status', 'completed')
            ->pluck('lesson_id')
            ->all();

        $quizIds = $module->quizzes->pluck('id');
        $attemptsByQuiz = QuizAttempt::query()
            ->where('player_id', $player->id)
            ->whereIn('quiz_id', $quizIds)
            ->latest('submitted_at')
            ->get()
            ->groupBy('quiz_id');

        $family = $this->familyContext->activeFamily($request->user());

        return Inertia::render('Child/Learning/Module', [
            'module' => [
                'id' => $module->id,
                'slug' => $module->slug,
                'title' => $module->title,
                'summary' => $module->summary,
                'difficulty' => $module->difficulty,
                'category_title' => $module->category->title,
            ],
            'lessons' => $module->lessons->map(fn (LearningLesson $lesson) => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'content_type' => $lesson->content_type,
                'estimated_minutes' => $lesson->estimated_minutes,
                'is_completed' => in_array($lesson->id, $completedIds, true),
            ])->values()->all(),
            'quizzes' => $module->quizzes->map(function (Quiz $quiz) use ($attemptsByQuiz, $family): array {
                $attempts = $attemptsByQuiz->get($quiz->id, collect());
                $bestScore = $attempts->max('score');

                return [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'pass_score' => $quiz->pass_score,
                    'max_attempts' => $quiz->max_attempts,
                    'questions_count' => $quiz->questions_count,
                    'attempts_count' => $attempts->count(),
                    'best_score' => $bestScore !== null ? (int) $bestScore : null,
                    'is_passed' => $attempts->contains('is_passed', true),
                    'latest_attempt' => $attempts->first() ? [
                        'id' => $attempts->first()->id,
                        'score' => (int) $attempts->first()->score,
                        'is_passed' => (bool) $attempts->first()->is_passed,
                        'submitted_at_label' => TimeHelper::formatOperational($attempts->first()->submitted_at, 'd M Y H:i', $family?->timezone),
                    ] : null,
                ];
            })->values()->all(),
        ]);
    }

    public function showLesson(Request $request, LearningLesson $lesson): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $lesson->loadMissing('module.category');
        abort_unless(
            $lesson->is_published
                && $lesson->module->category->is_published
                && $lesson->module->isVisibleToFamily($player->family_id),
            404,
        );

        $isCompleted = LearningProgress::query()
            ->where('player_id', $player->id)
            ->where('lesson_id', $lesson->id)
            ->where('status', 'completed')
            ->exists();

        $nextLesson = LearningLesson::query()
            ->where('module_id', $lesson->module_id)
            ->where('is_published', true)
            ->where('sort_order', '>', $lesson->sort_order)
            ->orderBy('sort_order')
            ->first();

        $firstQuiz = $nextLesson === null
            ? Quiz::query()->where('module_id', $lesson->module_id)->where('is_published', true)->first()
            : null;

        return Inertia::render('Child/Learning/Lesson', [
            'lesson' => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'content_type' => $lesson->content_type,
                'estimated_minutes' => $lesson->estimated_minutes,
                'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $lesson->body) ?: []))),
                'is_completed' => $isCompleted,
            ],
            'module' => [
                'slug' => $lesson->module->slug,
                'title' => $lesson->module->title,
            ],
            'nextLessonId' => $nextLesson?->id,
            'nextLessonTitle' => $nextLesson?->title,
            'firstQuizId' => $firstQuiz?->id,
            'firstQuizTitle' => $firstQuiz?->title,
        ]);
    }

    public function completeLesson(Request $request, LearningLesson $lesson, CompleteLessonAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $beforeXp = (int) $player->total_xp;
        $beforeLevel = (int) $player->current_level;
        $beforeBadges = PlayerAchievement::query()->where('player_id', $player->id)->count();

        $action->execute($player, $lesson);

        $after = $player->fresh();
        $deltaXp = (int) $after->total_xp - $beforeXp;
        $newBadges = PlayerAchievement::query()->where('player_id', $player->id)->count() - $beforeBadges;

        $parts = ["Pelajaran \"{$lesson->title}\" selesai!"];
        if ($deltaXp > 0) {
            $parts[] = "+{$deltaXp} XP diperoleh.";
        }
        if ((int) $after->current_level > $beforeLevel) {
            $parts[] = "Selamat, kamu naik ke Level {$after->current_level}!";
        }
        if ($newBadges > 0) {
            $parts[] = "{$newBadges} badge baru terbuka!";
        }

        return back()->with('success', implode(' ', $parts));
    }

    public function showQuiz(Request $request, Quiz $quiz): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $quiz->loadMissing(['module.category', 'questions']);
        abort_unless(
            $quiz->is_published
                && $quiz->module->category->is_published
                && $quiz->module->isVisibleToFamily($player->family_id),
            404,
        );

        $attemptsCount = QuizAttempt::query()
            ->where('player_id', $player->id)
            ->where('quiz_id', $quiz->id)
            ->count();

        // Simpan waktu mulai kuis di sesi server agar durasi tidak mudah dimanipulasi klien.
        $latestAttempt = QuizAttempt::query()
            ->where('player_id', $player->id)
            ->where('quiz_id', $quiz->id)
            ->latest('submitted_at')
            ->first();

        $request->session()->put("quiz_started_at.{$quiz->id}", TimeHelper::nowUtc()->toIso8601String());

        return Inertia::render('Child/Learning/Quiz', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'pass_score' => $quiz->pass_score,
                'max_attempts' => $quiz->max_attempts,
                'attempts_count' => $attemptsCount,
                'can_attempt' => $quiz->max_attempts === null || $attemptsCount < $quiz->max_attempts,
                'latest_attempt_id' => $latestAttempt?->id,
            ],
            'module' => [
                'slug' => $quiz->module->slug,
                'title' => $quiz->module->title,
            ],
            // Jangan pernah kirim correct_option atau explanation ke frontend sebelum submit.
            'questions' => $quiz->questions->map(fn ($q) => [
                'id' => $q->id,
                'question_text' => $q->question_text,
                'options' => $q->options,
            ])->values()->all(),
        ]);
    }

    public function submitQuiz(SubmitQuizRequest $request, Quiz $quiz, SubmitQuizAttemptAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $startedRaw = $request->session()->pull("quiz_started_at.{$quiz->id}");
        $startedAtUtc = is_string($startedRaw) ? CarbonImmutable::parse($startedRaw, 'UTC') : null;

        $beforeXp = (int) $player->total_xp;
        $beforeLevel = (int) $player->current_level;
        $beforeBadges = PlayerAchievement::query()->where('player_id', $player->id)->count();

        $attempt = $action->execute(
            player: $player,
            quiz: $quiz,
            submittedAnswers: $request->validated('answers'),
            startedAtUtc: $startedAtUtc,
        );

        $after = $player->fresh();
        $deltaXp = (int) $after->total_xp - $beforeXp;
        $newBadges = PlayerAchievement::query()->where('player_id', $player->id)->count() - $beforeBadges;

        $parts = ["Skor kamu: {$attempt->score}."];
        if ($deltaXp > 0) {
            $parts[] = "+{$deltaXp} XP diperoleh.";
        }
        if ((int) $after->current_level > $beforeLevel) {
            $parts[] = "Naik ke Level {$after->current_level}!";
        }
        if ($newBadges > 0) {
            $parts[] = "{$newBadges} badge baru terbuka!";
        }

        return redirect()
            ->route('play.learning.attempts.show', $attempt->id)
            ->with('success', implode(' ', $parts));
    }

    public function showAttempt(Request $request, QuizAttempt $attempt): Response
    {
        Gate::authorize('view', $attempt);

        $attempt->loadMissing(['quiz.module', 'answers.question']);
        $family = $this->familyContext->activeFamily($request->user());

        return Inertia::render('Child/Learning/QuizResult', [
            'attempt' => [
                'id' => $attempt->id,
                'attempt_number' => $attempt->attempt_number,
                'score' => $attempt->score,
                'correct_count' => $attempt->correct_count,
                'total_questions' => $attempt->total_questions,
                'is_passed' => $attempt->is_passed,
                'is_perfect' => $attempt->is_perfect,
                'duration_seconds' => $attempt->duration_seconds,
                'submitted_at_label' => TimeHelper::formatOperational($attempt->submitted_at, 'd M Y H:i', $family?->timezone),
            ],
            'quiz' => [
                'id' => $attempt->quiz->id,
                'title' => $attempt->quiz->title,
                'pass_score' => $attempt->quiz->pass_score,
            ],
            'module' => [
                'slug' => $attempt->quiz->module->slug,
                'title' => $attempt->quiz->module->title,
            ],
            'details' => $attempt->answers->map(function ($ans): array {
                $q = $ans->question;
                $options = collect($q->options ?? []);

                return [
                    'id' => $ans->id,
                    'question_text' => $q->question_text,
                    'selected_text' => $options->firstWhere('key', $ans->selected_option)['text'] ?? $ans->selected_option,
                    'correct_text' => $options->firstWhere('key', $q->correct_option)['text'] ?? $q->correct_option,
                    'is_correct' => $ans->is_correct,
                    'explanation' => $q->explanation,
                ];
            })->values()->all(),
        ]);
    }
}
