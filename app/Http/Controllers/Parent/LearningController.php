<?php

namespace App\Http\Controllers\Parent;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Learning\Models\QuizQuestion;
use App\Domain\Learning\Services\LearningCsvService;
use App\Http\Controllers\Controller;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null, 403, 'Family World tidak ditemukan.');

        $categories = LearningCategory::query()
            ->where(function ($q) use ($family): void {
                $q->whereNull('family_id')->orWhere('family_id', $family->id);
            })
            ->orderByRaw('family_id IS NULL DESC')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (LearningCategory $cat) => [
                'id' => $cat->id,
                'title' => $cat->title,
                'is_family_custom' => $cat->family_id !== null,
            ]);

        $modules = LearningModule::query()
            ->where('family_id', $family->id)
            ->with([
                'category:id,title',
                'lessons' => fn ($q) => $q->orderBy('sort_order'),
                'quizzes' => fn ($q) => $q->withCount('questions'),
            ])
            ->latest('id')
            ->get()
            ->map(function (LearningModule $mod) use ($family): array {
                $lessonIds = $mod->lessons->pluck('id');
                $quizIds = $mod->quizzes->pluck('id');
                $hasActivity = ($lessonIds->isNotEmpty() && LearningProgress::query()->whereIn('lesson_id', $lessonIds)->exists())
                    || ($quizIds->isNotEmpty() && QuizAttempt::query()->whereIn('quiz_id', $quizIds)->exists());

                return [
                    'id' => $mod->id,
                    'title' => $mod->title,
                    'summary' => $mod->summary,
                    'difficulty' => $mod->difficulty,
                    'category_title' => $mod->category?->title ?? '-',
                    'is_published' => (bool) $mod->is_published,
                    'public_status' => $mod->public_status,
                    'review_note' => $mod->review_note,
                    'submitted_at_label' => TimeHelper::formatOperational($mod->submitted_for_public_at, 'd M Y H:i', $family->timezone),
                    'can_delete' => ! $hasActivity && $mod->public_status !== 'approved',
                    'lessons' => $mod->lessons->map(fn (LearningLesson $l) => [
                        'id' => $l->id,
                        'title' => $l->title,
                        'content_type' => $l->content_type,
                        'estimated_minutes' => $l->estimated_minutes,
                        'is_published' => (bool) $l->is_published,
                    ])->values()->all(),
                    'quizzes' => $mod->quizzes->map(fn (Quiz $q) => [
                        'id' => $q->id,
                        'title' => $q->title,
                        'pass_score' => $q->pass_score,
                        'questions_count' => (int) $q->questions_count,
                    ])->values()->all(),
                ];
            });

        return Inertia::render('Parent/Learning', [
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
            ],
            'categories' => $categories,
            'modules' => $modules,
            'csvTemplateUrl' => route('parent.learning.csv-template'),
            'csvImportUrl' => route('parent.learning.import-csv'),
        ]);
    }

    public function downloadCsvTemplate(LearningCsvService $csvService): HttpResponse
    {
        return response($csvService->templateCsv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="finquest-template-konten-kuis.csv"',
        ]);
    }

    public function importCsv(Request $request, LearningCsvService $csvService): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null, 403, 'Family World tidak ditemukan.');

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'csv_file.required' => 'Pilih file CSV terlebih dahulu.',
            'csv_file.mimes' => 'Format file harus .csv.',
            'csv_file.max' => 'Ukuran file CSV maksimal 2 MB.',
        ]);

        $stats = $csvService->import($request->file('csv_file'), $request->user(), $family->id);

        $this->auditLogger->log(
            action: 'parent.learning_csv_imported',
            actor: $request->user(),
            familyId: $family->id,
            subject: null,
            metadata: $stats,
            ipAddress: $request->ip(),
        );

        return back()->with(
            'success',
            "Import CSV privat keluarga berhasil: {$stats['modules_created']} modul baru, {$stats['lessons_created']} pelajaran, {$stats['quizzes_created']} kuis baru, {$stats['questions_created']} soal.",
        );
    }

    public function storeModule(Request $request): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null, 403);

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:learning_categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:500'],
            'difficulty' => ['required', Rule::in(['pemula', 'menengah', 'lanjut'])],
        ]);

        $category = LearningCategory::query()->findOrFail((int) $validated['category_id']);
        abort_if($category->family_id !== null && (int) $category->family_id !== $family->id, 403);

        $module = LearningModule::query()->create([
            'category_id' => $category->id,
            'family_id' => $family->id,
            'created_by' => $request->user()->id,
            'title' => trim($validated['title']),
            'slug' => $this->uniqueModuleSlug($validated['title']),
            'summary' => $validated['summary'] ?? null,
            'difficulty' => $validated['difficulty'],
            'sort_order' => (int) LearningModule::query()->where('category_id', $category->id)->max('sort_order') + 1,
            'is_published' => true,
            'public_status' => 'private',
        ]);

        $this->auditLogger->log('parent.learning_module_created', $request->user(), $family->id, $module, ['title' => $module->title], $request->ip());

        return back()->with('success', "Modul privat \"{$module->title}\" dibuat khusus untuk {$family->name}.");
    }

    public function storeLesson(Request $request): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null, 403);

        $validated = $request->validate([
            'module_id' => ['required', 'integer', 'exists:learning_modules,id'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10'],
            'content_type' => ['required', Rule::in(['article', 'illustrated', 'interactive'])],
            'estimated_minutes' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $module = LearningModule::query()->findOrFail((int) $validated['module_id']);
        abort_if((int) $module->family_id !== $family->id, 403);

        $slugBase = Str::slug($validated['title']) ?: 'pelajaran';
        $slug = $slugBase;
        $i = 1;
        while (LearningLesson::query()->where('module_id', $module->id)->where('slug', $slug)->exists()) {
            $i++;
            $slug = "{$slugBase}-{$i}";
        }

        $lesson = LearningLesson::query()->create([
            'module_id' => $module->id,
            'title' => trim($validated['title']),
            'slug' => $slug,
            'content_type' => $validated['content_type'],
            'body' => trim($validated['body']),
            'estimated_minutes' => (int) $validated['estimated_minutes'],
            'sort_order' => (int) LearningLesson::query()->where('module_id', $module->id)->max('sort_order') + 1,
            'is_published' => true,
        ]);

        $this->auditLogger->log('parent.learning_lesson_created', $request->user(), $family->id, $lesson, ['title' => $lesson->title], $request->ip());

        return back()->with('success', "Pelajaran \"{$lesson->title}\" ditambahkan ke modul \"{$module->title}\".");
    }

    public function toggleLessonPublish(Request $request, LearningLesson $lesson): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        $lesson->loadMissing('module');
        abort_if($family === null || (int) $lesson->module->family_id !== $family->id, 403);

        $lesson->update(['is_published' => ! $lesson->is_published]);

        return back()->with('success', 'Status publikasi pelajaran diperbarui.');
    }

    public function storeQuiz(Request $request): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null, 403);

        $validated = $request->validate([
            'module_id' => ['required', 'integer', 'exists:learning_modules,id'],
            'title' => ['required', 'string', 'max:150'],
            'pass_score' => ['required', 'integer', 'min:1', 'max:100'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $module = LearningModule::query()->findOrFail((int) $validated['module_id']);
        abort_if((int) $module->family_id !== $family->id, 403);

        $quiz = Quiz::query()->create([
            'module_id' => $module->id,
            'title' => trim($validated['title']),
            'pass_score' => (int) $validated['pass_score'],
            'max_attempts' => $validated['max_attempts'] !== null ? (int) $validated['max_attempts'] : 5,
            'is_published' => true,
        ]);

        $this->auditLogger->log('parent.quiz_created', $request->user(), $family->id, $quiz, ['title' => $quiz->title], $request->ip());

        return back()->with('success', "Kuis \"{$quiz->title}\" ditambahkan.");
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null, 403);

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

        $quiz = Quiz::query()->with('module')->findOrFail((int) $validated['quiz_id']);
        abort_if((int) $quiz->module->family_id !== $family->id, 403);

        $question = QuizQuestion::query()->create([
            'quiz_id' => $quiz->id,
            'question_text' => trim($validated['question_text']),
            'options' => [
                ['key' => 'a', 'text' => trim($validated['option_a'])],
                ['key' => 'b', 'text' => trim($validated['option_b'])],
                ['key' => 'c', 'text' => trim($validated['option_c'])],
                ['key' => 'd', 'text' => trim($validated['option_d'])],
            ],
            'correct_option' => $validated['correct_option'],
            'explanation' => $validated['explanation'] ?? null,
            'sort_order' => (int) QuizQuestion::query()->where('quiz_id', $quiz->id)->max('sort_order') + 1,
        ]);

        $this->auditLogger->log('parent.quiz_question_created', $request->user(), $family->id, $question, ['quiz_id' => $quiz->id], $request->ip());

        return back()->with('success', 'Soal kuis berhasil ditambahkan.');
    }

    public function sharePublic(Request $request, LearningModule $module): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null || (int) $module->family_id !== $family->id, 403);

        if ($module->public_status === 'approved') {
            return back()->with('error', 'Modul ini sudah disetujui dan tampil untuk semua pengguna.');
        }

        if (! $module->lessons()->where('is_published', true)->exists()) {
            return back()->with('error', 'Tambahkan minimal 1 pelajaran terbit sebelum mengajukan ke publik.');
        }

        $module->update([
            'public_status' => 'pending',
            'submitted_for_public_at' => TimeHelper::nowUtc(),
            'review_note' => null,
        ]);

        $this->auditLogger->log(
            action: 'parent.learning_module_shared_public',
            actor: $request->user(),
            familyId: $family->id,
            subject: $module,
            metadata: ['title' => $module->title],
            ipAddress: $request->ip(),
        );

        return back()->with('success', "Modul \"{$module->title}\" diajukan ke admin untuk ditinjau menjadi konten publik.");
    }

    public function destroyModule(Request $request, LearningModule $module): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null || (int) $module->family_id !== $family->id, 403);

        if ($module->public_status === 'approved') {
            return back()->with('error', 'Modul yang sudah disetujui untuk publik tidak dapat dihapus oleh orang tua.');
        }

        $deleted = DB::transaction(function () use ($request, $family, $module): bool {
            $locked = LearningModule::query()->whereKey($module->id)->lockForUpdate()->first();
            if ($locked === null) {
                return false;
            }

            $lessonIds = $locked->lessons()->pluck('id');
            $quizIds = $locked->quizzes()->pluck('id');

            if (($lessonIds->isNotEmpty() && LearningProgress::query()->whereIn('lesson_id', $lessonIds)->exists())
                || ($quizIds->isNotEmpty() && QuizAttempt::query()->whereIn('quiz_id', $quizIds)->exists())) {
                return false;
            }

            if ($quizIds->isNotEmpty()) {
                QuizQuestion::query()->whereIn('quiz_id', $quizIds)->delete();
                Quiz::query()->whereIn('id', $quizIds)->delete();
            }
            if ($lessonIds->isNotEmpty()) {
                LearningLesson::query()->whereIn('id', $lessonIds)->delete();
            }

            $meta = ['title' => $locked->title];
            $locked->delete();

            $this->auditLogger->log('parent.learning_module_deleted', $request->user(), $family->id, null, $meta, $request->ip());

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Modul sudah dikerjakan oleh anak sehingga tidak dapat dihapus.');
        }

        return back()->with('success', "Modul \"{$module->title}\" berhasil dihapus.");
    }

    private function uniqueModuleSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'modul-keluarga';
        $candidate = $base;
        $i = 1;
        while (LearningModule::query()->where('slug', $candidate)->exists()) {
            $i++;
            $candidate = "{$base}-{$i}";
        }

        return $candidate;
    }
}
