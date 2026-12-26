<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizQuestion;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        $categories = LearningCategory::query()
            ->with([
                'modules' => fn ($q) => $q->with([
                    'lessons' => fn ($lq) => $lq->orderBy('sort_order'),
                    'quizzes' => fn ($qq) => $qq->with(['questions' => fn ($qr) => $qr->orderBy('sort_order')]),
                ])->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (LearningCategory $cat) => [
                'id' => $cat->id,
                'title' => $cat->title,
                'slug' => $cat->slug,
                'description' => $cat->description,
                'is_published' => $cat->is_published,
                'modules' => $cat->modules->map(fn (LearningModule $mod) => [
                    'id' => $mod->id,
                    'title' => $mod->title,
                    'slug' => $mod->slug,
                    'summary' => $mod->summary,
                    'difficulty' => $mod->difficulty,
                    'is_published' => $mod->is_published,
                    'lessons' => $mod->lessons->map(fn (LearningLesson $l) => [
                        'id' => $l->id,
                        'title' => $l->title,
                        'content_type' => $l->content_type,
                        'estimated_minutes' => $l->estimated_minutes,
                        'is_published' => $l->is_published,
                    ])->values()->all(),
                    'quizzes' => $mod->quizzes->map(fn (Quiz $q) => [
                        'id' => $q->id,
                        'title' => $q->title,
                        'pass_score' => $q->pass_score,
                        'max_attempts' => $q->max_attempts,
                        'is_published' => $q->is_published,
                        'questions_count' => $q->questions->count(),
                    ])->values()->all(),
                ])->values()->all(),
            ]);

        return Inertia::render('Admin/Learning', [
            'categories' => $categories,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $slug = $this->uniqueSlug(LearningCategory::class, $validated['title']);
        $cat = LearningCategory::query()->create([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'icon_key' => 'book',
            'sort_order' => (int) LearningCategory::query()->max('sort_order') + 1,
            'is_published' => true,
        ]);

        $this->auditLogger->log('admin.learning_category_created', $request->user(), null, $cat, ['title' => $cat->title], $request->ip());

        return back()->with('success', "Kategori \"{$cat->title}\" ditambahkan.");
    }

    public function storeModule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:learning_categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:500'],
            'difficulty' => ['required', Rule::in(['pemula', 'menengah', 'lanjut'])],
        ]);

        $module = LearningModule::query()->create([
            'category_id' => (int) $validated['category_id'],
            'title' => trim($validated['title']),
            'slug' => $this->uniqueSlug(LearningModule::class, $validated['title']),
            'summary' => $validated['summary'] ?? null,
            'difficulty' => $validated['difficulty'],
            'sort_order' => (int) LearningModule::query()->where('category_id', $validated['category_id'])->max('sort_order') + 1,
            'is_published' => true,
        ]);

        $this->auditLogger->log('admin.learning_module_created', $request->user(), null, $module, ['title' => $module->title], $request->ip());

        return back()->with('success', "Modul \"{$module->title}\" ditambahkan.");
    }

    public function storeLesson(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'module_id' => ['required', 'integer', 'exists:learning_modules,id'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10'],
            'content_type' => ['required', Rule::in(['article', 'illustrated', 'interactive'])],
            'estimated_minutes' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $slugBase = Str::slug($validated['title']) ?: 'pelajaran';
        $slug = $slugBase;
        $i = 1;
        while (LearningLesson::query()->where('module_id', $validated['module_id'])->where('slug', $slug)->exists()) {
            $i++;
            $slug = "{$slugBase}-{$i}";
        }

        $lesson = LearningLesson::query()->create([
            'module_id' => (int) $validated['module_id'],
            'title' => trim($validated['title']),
            'slug' => $slug,
            'content_type' => $validated['content_type'],
            'body' => trim($validated['body']),
            'estimated_minutes' => (int) $validated['estimated_minutes'],
            'sort_order' => (int) LearningLesson::query()->where('module_id', $validated['module_id'])->max('sort_order') + 1,
            'is_published' => true,
        ]);

        $this->auditLogger->log('admin.learning_lesson_created', $request->user(), null, $lesson, ['title' => $lesson->title], $request->ip());

        return back()->with('success', "Pelajaran \"{$lesson->title}\" ditambahkan.");
    }

    public function toggleLessonPublish(Request $request, LearningLesson $lesson): RedirectResponse
    {
        $lesson->update(['is_published' => ! $lesson->is_published]);
        $this->auditLogger->log('admin.learning_lesson_toggled', $request->user(), null, $lesson, ['is_published' => $lesson->is_published], $request->ip());

        return back()->with('success', 'Status publikasi pelajaran diperbarui.');
    }

    public function storeQuiz(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'module_id' => ['required', 'integer', 'exists:learning_modules,id'],
            'title' => ['required', 'string', 'max:150'],
            'pass_score' => ['required', 'integer', 'min:1', 'max:100'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $quiz = Quiz::query()->create([
            'module_id' => (int) $validated['module_id'],
            'title' => trim($validated['title']),
            'pass_score' => (int) $validated['pass_score'],
            'max_attempts' => $validated['max_attempts'] !== null ? (int) $validated['max_attempts'] : null,
            'is_published' => true,
        ]);

        $this->auditLogger->log('admin.quiz_created', $request->user(), null, $quiz, ['title' => $quiz->title], $request->ip());

        return back()->with('success', "Kuis \"{$quiz->title}\" ditambahkan.");
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'quiz_id' => ['required', 'integer', 'exists:quizzes,id'],
            'question_text' => ['required', 'string', 'max:500'],
            'option_a' => ['required', 'string', 'max:250'],
            'option_b' => ['required', 'string', 'max:250'],
            'option_c' => ['required', 'string', 'max:250'],
            'option_d' => ['required', 'string', 'max:250'],
            'correct_option' => ['required', Rule::in(['a', 'b', 'c', 'd'])],
            'explanation' => ['nullable', 'string', 'max:500'],
        ]);

        $question = QuizQuestion::query()->create([
            'quiz_id' => (int) $validated['quiz_id'],
            'question_text' => trim($validated['question_text']),
            'options' => [
                ['key' => 'a', 'text' => trim($validated['option_a'])],
                ['key' => 'b', 'text' => trim($validated['option_b'])],
                ['key' => 'c', 'text' => trim($validated['option_c'])],
                ['key' => 'd', 'text' => trim($validated['option_d'])],
            ],
            'correct_option' => $validated['correct_option'],
            'explanation' => $validated['explanation'] ?? null,
            'sort_order' => (int) QuizQuestion::query()->where('quiz_id', $validated['quiz_id'])->max('sort_order') + 1,
        ]);

        $this->auditLogger->log('admin.quiz_question_created', $request->user(), null, $question, ['quiz_id' => $question->quiz_id], $request->ip());

        return back()->with('success', 'Pertanyaan kuis ditambahkan.');
    }

    private function uniqueSlug(string $modelClass, string $title): string
    {
        $base = Str::slug($title) ?: 'item';
        $candidate = $base;
        $i = 1;
        while ($modelClass::query()->where('slug', $candidate)->exists()) {
            $i++;
            $candidate = "{$base}-{$i}";
        }

        return $candidate;
    }
}
