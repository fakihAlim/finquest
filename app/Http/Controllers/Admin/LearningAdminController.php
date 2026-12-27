<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizQuestion;
use App\Domain\Learning\Services\LearningCsvService;
use App\Domain\Notification\Services\FamilyNotifier;
use App\Http\Controllers\Controller;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly FamilyNotifier $familyNotifier,
    ) {}

    public function index(): Response
    {
        $categories = LearningCategory::query()
            ->whereNull('family_id')
            ->with([
                'modules' => fn ($q) => $q
                    ->whereNull('family_id')
                    ->with([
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

        $mapSharedModule = fn (LearningModule $mod) => [
            'id' => $mod->id,
            'title' => $mod->title,
            'summary' => $mod->summary,
            'difficulty' => $mod->difficulty,
            'category_title' => $mod->category?->title ?? '-',
            'family_name' => $mod->family?->name ?? '-',
            'creator_name' => $mod->creator?->name ?? '-',
            'submitted_at_label' => TimeHelper::formatOperational($mod->submitted_for_public_at, 'd M Y H:i'),
            'reviewed_at_label' => TimeHelper::formatOperational($mod->reviewed_at, 'd M Y H:i'),
            'public_status' => $mod->public_status,
            'lessons' => $mod->lessons->map(fn (LearningLesson $l) => [
                'id' => $l->id,
                'title' => $l->title,
                'estimated_minutes' => $l->estimated_minutes,
                'body_preview' => Str::limit($l->body, 200),
            ])->values()->all(),
            'quizzes' => $mod->quizzes->map(fn (Quiz $q) => [
                'id' => $q->id,
                'title' => $q->title,
                'pass_score' => $q->pass_score,
                'questions_count' => $q->questions->count(),
                'questions_preview' => $q->questions->take(3)->pluck('question_text')->all(),
            ])->values()->all(),
        ];

        $pendingPublicModules = LearningModule::query()
            ->whereNotNull('family_id')
            ->where('public_status', 'pending')
            ->with(['category:id,title', 'family:id,name', 'creator:id,name', 'lessons', 'quizzes.questions'])
            ->orderBy('submitted_for_public_at')
            ->get()
            ->map($mapSharedModule)
            ->values();

        $approvedPublicModules = LearningModule::query()
            ->whereNotNull('family_id')
            ->where('public_status', 'approved')
            ->with(['category:id,title', 'family:id,name', 'creator:id,name', 'lessons', 'quizzes.questions'])
            ->latest('reviewed_at')
            ->limit(20)
            ->get()
            ->map($mapSharedModule)
            ->values();

        return Inertia::render('Admin/Learning', [
            'categories' => $categories,
            'pendingPublicModules' => $pendingPublicModules,
            'approvedPublicModules' => $approvedPublicModules,
            'csvTemplateUrl' => route('admin.learning.csv-template'),
            'csvImportUrl' => route('admin.learning.import-csv'),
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
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'csv_file.required' => 'Pilih file CSV terlebih dahulu.',
            'csv_file.mimes' => 'Format file harus .csv.',
            'csv_file.max' => 'Ukuran file CSV maksimal 2 MB.',
        ]);

        $stats = $csvService->import($request->file('csv_file'), $request->user(), null);

        $this->auditLogger->log(
            action: 'admin.learning_csv_imported',
            actor: $request->user(),
            familyId: null,
            subject: null,
            metadata: $stats,
            ipAddress: $request->ip(),
        );

        return back()->with(
            'success',
            "Import CSV berhasil: {$stats['modules_created']} modul baru, {$stats['lessons_created']} pelajaran, {$stats['quizzes_created']} kuis baru, {$stats['questions_created']} soal ditambahkan.",
        );
    }

    public function approvePublicModule(Request $request, LearningModule $module): RedirectResponse
    {
        abort_if($module->family_id === null, 404);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $module->update([
            'public_status' => 'approved',
            'is_published' => true,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => TimeHelper::nowUtc(),
            'review_note' => isset($validated['review_note']) && trim($validated['review_note']) !== ''
                ? trim($validated['review_note'])
                : null,
        ]);

        $this->familyNotifier->notifyParents(
            familyId: (int) $module->family_id,
            type: 'learning_public_approved',
            title: 'Konten Disetujui untuk Publik',
            body: "Modul \"{$module->title}\" telah disetujui admin dan kini dapat dipelajari oleh seluruh pengguna FinQuest.",
            data: ['module_id' => $module->id],
        );

        $this->auditLogger->log(
            action: 'admin.learning_module_approved',
            actor: $request->user(),
            familyId: (int) $module->family_id,
            subject: $module,
            metadata: ['title' => $module->title, 'review_note' => $module->review_note],
            ipAddress: $request->ip(),
        );

        return back()->with('success', "Modul \"{$module->title}\" disetujui dan tampil untuk semua pengguna.");
    }

    public function rejectPublicModule(Request $request, LearningModule $module): RedirectResponse
    {
        abort_if($module->family_id === null, 404);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $note = isset($validated['review_note']) && trim($validated['review_note']) !== ''
            ? trim($validated['review_note'])
            : 'Perlu penyesuaian materi sebelum dapat dipublikasikan secara umum.';

        $module->update([
            'public_status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => TimeHelper::nowUtc(),
            'review_note' => $note,
        ]);

        $this->familyNotifier->notifyParents(
            familyId: (int) $module->family_id,
            type: 'learning_public_rejected',
            title: 'Pengajuan Konten Publik Perlu Revisi',
            body: "Modul \"{$module->title}\" belum disetujui untuk publik: {$note}",
            data: ['module_id' => $module->id],
        );

        $this->auditLogger->log(
            action: 'admin.learning_module_rejected',
            actor: $request->user(),
            familyId: (int) $module->family_id,
            subject: $module,
            metadata: ['title' => $module->title, 'review_note' => $note],
            ipAddress: $request->ip(),
        );

        return back()->with('success', "Pengajuan modul \"{$module->title}\" ditolak dengan catatan.");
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
