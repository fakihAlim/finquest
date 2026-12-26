<?php

namespace App\Http\Controllers\Admin;

use App\Domain\AI\Models\AiSetting;
use App\Domain\AI\Services\GeminiContentService;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizQuestion;
use App\Http\Controllers\Controller;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AiAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        $setting = AiSetting::current();

        $categories = LearningCategory::query()
            ->with(['modules' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (LearningCategory $cat) => [
                'id' => $cat->id,
                'title' => $cat->title,
                'modules' => $cat->modules->map(fn (LearningModule $mod) => [
                    'id' => $mod->id,
                    'title' => $mod->title,
                ])->values()->all(),
            ]);

        return Inertia::render('Admin/Ai', [
            'aiSetting' => [
                'provider' => $setting->provider,
                'model' => $setting->model,
                'thinking_level' => $setting->thinking_level,
                'is_enabled' => (bool) $setting->is_enabled,
                'has_api_key' => $setting->hasApiKey(),
                'masked_api_key' => $setting->maskedApiKey(),
                'last_tested_label' => TimeHelper::formatOperational($setting->last_tested_at, 'd M Y H:i'),
                'last_test_status' => $setting->last_test_status,
                'last_test_message' => $setting->last_test_message,
            ],
            'categories' => $categories,
            'defaultModel' => AiSetting::DEFAULT_MODEL,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'model' => ['required', 'string', 'min:3', 'max:80', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'thinking_level' => ['required', Rule::in(['low', 'medium', 'high', 'xhigh'])],
            'is_enabled' => ['required', 'boolean'],
            'api_key' => ['nullable', 'string', 'min:10', 'max:255', 'regex:/^\S+$/'],
            'clear_api_key' => ['nullable', 'boolean'],
        ], [
            'model.regex' => 'Nama model hanya boleh huruf, angka, titik, garis bawah, atau strip.',
            'api_key.min' => 'API Key Gemini tampak terlalu pendek.',
            'api_key.regex' => 'API Key tidak boleh mengandung spasi atau baris baru. Pastikan Anda menyalin API Key Gemini yang benar (biasanya diawali AIza...).',
        ]);

        $setting = AiSetting::current();
        $payload = [
            'model' => trim($validated['model']),
            'thinking_level' => $validated['thinking_level'],
            'is_enabled' => (bool) $validated['is_enabled'],
            'updated_by' => $request->user()->id,
        ];

        $apiKeyUpdated = false;
        if (! empty($validated['clear_api_key'])) {
            $payload['api_key_encrypted'] = null;
            $payload['is_enabled'] = false;
            $apiKeyUpdated = true;
        } elseif (! empty($validated['api_key'])) {
            $payload['api_key_encrypted'] = trim($validated['api_key']);
            $apiKeyUpdated = true;
        }

        $setting->update($payload);

        // Jangan pernah mencatat nilai API key di audit log.
        $this->auditLogger->log(
            action: 'admin.ai_settings_updated',
            actor: $request->user(),
            familyId: null,
            subject: $setting,
            metadata: [
                'model' => $setting->model,
                'thinking_level' => $setting->thinking_level,
                'is_enabled' => (bool) $setting->is_enabled,
                'api_key_updated' => $apiKeyUpdated,
            ],
            ipAddress: $request->ip(),
        );

        $message = ! empty($validated['clear_api_key'])
            ? 'API Key Gemini telah dihapus dan generator AI dinonaktifkan.'
            : ($apiKeyUpdated
                ? 'API Key Gemini disimpan (terenkripsi). Klik "Uji Koneksi" untuk memastikan kunci aktif dan valid.'
                : 'Pengaturan koneksi Gemini AI berhasil diperbarui.');

        return back()->with('success', $message);
    }

    public function testConnection(Request $request, GeminiContentService $gemini): RedirectResponse
    {
        $setting = AiSetting::current();
        $result = $gemini->testConnection($setting);

        $this->auditLogger->log(
            action: 'admin.ai_connection_tested',
            actor: $request->user(),
            familyId: null,
            subject: $setting,
            metadata: [
                'model' => $setting->model,
                'ok' => $result['ok'],
                'latency_ms' => $result['latency_ms'],
            ],
            ipAddress: $request->ip(),
        );

        return $result['ok']
            ? back()->with('success', $result['message'])
            : back()->with('error', $result['message']);
    }

    public function generate(Request $request, GeminiContentService $gemini): RedirectResponse
    {
        $setting = AiSetting::current();
        if (! $setting->is_enabled || ! $setting->hasApiKey()) {
            return back()->with('error', 'Aktifkan koneksi AI dan simpan API Key Gemini terlebih dahulu.');
        }

        $validated = $request->validate([
            'mode' => ['required', Rule::in(['module_package', 'lesson'])],
            'topic' => ['required', 'string', 'min:5', 'max:200'],
            'category_id' => ['nullable', 'required_if:mode,module_package', 'integer', 'exists:learning_categories,id'],
            'module_id' => ['nullable', 'required_if:mode,lesson', 'integer', 'exists:learning_modules,id'],
            'difficulty' => ['nullable', Rule::in(['pemula', 'menengah', 'lanjut'])],
            'lesson_count' => ['nullable', 'integer', 'min:1', 'max:4'],
            'question_count' => ['nullable', 'integer', 'min:2', 'max:8'],
            'content_type' => ['nullable', Rule::in(['article', 'illustrated', 'interactive'])],
            'publish_immediately' => ['required', 'boolean'],
        ], [
            'topic.required' => 'Topik materi wajib diisi.',
            'topic.min' => 'Topik minimal 5 karakter agar AI lebih akurat.',
        ]);

        try {
            if ($validated['mode'] === 'module_package') {
                $generated = $gemini->generateModulePackage(
                    setting: $setting,
                    topic: trim($validated['topic']),
                    difficulty: $validated['difficulty'] ?? 'pemula',
                    lessonCount: (int) ($validated['lesson_count'] ?? 2),
                    questionCount: (int) ($validated['question_count'] ?? 4),
                );

                $isPublished = (bool) $validated['publish_immediately'];

                $module = DB::transaction(function () use ($validated, $generated, $isPublished): LearningModule {
                    $module = LearningModule::query()->create([
                        'category_id' => (int) $validated['category_id'],
                        'title' => $generated['module']['title'],
                        'slug' => $this->uniqueModuleSlug($generated['module']['title']),
                        'summary' => $generated['module']['summary'],
                        'difficulty' => $generated['module']['difficulty'],
                        'sort_order' => (int) LearningModule::query()->where('category_id', $validated['category_id'])->max('sort_order') + 1,
                        'is_published' => $isPublished,
                    ]);

                    foreach ($generated['lessons'] as $idx => $lessonData) {
                        LearningLesson::query()->create([
                            'module_id' => $module->id,
                            'title' => $lessonData['title'],
                            'slug' => $this->uniqueLessonSlug($module->id, $lessonData['title']),
                            'content_type' => $lessonData['content_type'],
                            'body' => $lessonData['body'],
                            'estimated_minutes' => $lessonData['estimated_minutes'],
                            'sort_order' => $idx + 1,
                            'is_published' => $isPublished,
                        ]);
                    }

                    if ($generated['quiz']['questions'] !== []) {
                        $quiz = Quiz::query()->create([
                            'module_id' => $module->id,
                            'title' => $generated['quiz']['title'],
                            'description' => $generated['quiz']['description'],
                            'pass_score' => $generated['quiz']['pass_score'],
                            'max_attempts' => 5,
                            'is_published' => $isPublished,
                        ]);

                        foreach ($generated['quiz']['questions'] as $qIdx => $qData) {
                            QuizQuestion::query()->create([
                                'quiz_id' => $quiz->id,
                                'question_text' => $qData['question_text'],
                                'options' => [
                                    ['key' => 'a', 'text' => $qData['option_a']],
                                    ['key' => 'b', 'text' => $qData['option_b']],
                                    ['key' => 'c', 'text' => $qData['option_c']],
                                    ['key' => 'd', 'text' => $qData['option_d']],
                                ],
                                'correct_option' => $qData['correct_option'],
                                'explanation' => $qData['explanation'],
                                'sort_order' => $qIdx + 1,
                            ]);
                        }
                    }

                    return $module;
                });

                $this->auditLogger->log(
                    action: 'admin.ai_content_generated',
                    actor: $request->user(),
                    familyId: null,
                    subject: $module,
                    metadata: [
                        'mode' => 'module_package',
                        'model' => $setting->model,
                        'lessons' => count($generated['lessons']),
                        'questions' => count($generated['quiz']['questions']),
                        'published' => $isPublished,
                    ],
                    ipAddress: $request->ip(),
                );

                $statusLabel = $isPublished ? 'dipublikasikan' : 'disimpan sebagai draf';

                return redirect()
                    ->route('admin.learning.index')
                    ->with('success', "AI berhasil membuat modul \"{$module->title}\" beserta ".count($generated['lessons']).' pelajaran & '.count($generated['quiz']['questions'])." soal kuis ({$statusLabel}).");
            }

            $module = LearningModule::query()->findOrFail((int) $validated['module_id']);
            $lessonData = $gemini->generateLesson(
                setting: $setting,
                topic: trim($validated['topic']),
                contentType: $validated['content_type'] ?? 'article',
                moduleTitle: $module->title,
            );

            $isPublished = (bool) $validated['publish_immediately'];
            $lesson = LearningLesson::query()->create([
                'module_id' => $module->id,
                'title' => $lessonData['title'],
                'slug' => $this->uniqueLessonSlug($module->id, $lessonData['title']),
                'content_type' => $lessonData['content_type'],
                'body' => $lessonData['body'],
                'estimated_minutes' => $lessonData['estimated_minutes'],
                'sort_order' => (int) LearningLesson::query()->where('module_id', $module->id)->max('sort_order') + 1,
                'is_published' => $isPublished,
            ]);

            $this->auditLogger->log(
                action: 'admin.ai_content_generated',
                actor: $request->user(),
                familyId: null,
                subject: $lesson,
                metadata: [
                    'mode' => 'lesson',
                    'model' => $setting->model,
                    'module_id' => $module->id,
                    'published' => $isPublished,
                ],
                ipAddress: $request->ip(),
            );

            return redirect()
                ->route('admin.learning.index')
                ->with('success', "AI berhasil menambahkan pelajaran \"{$lesson->title}\" ke modul \"{$module->title}\".");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function uniqueModuleSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'modul-ai';
        $candidate = $base;
        $i = 1;
        while (LearningModule::query()->where('slug', $candidate)->exists()) {
            $i++;
            $candidate = "{$base}-{$i}";
        }

        return $candidate;
    }

    private function uniqueLessonSlug(int $moduleId, string $title): string
    {
        $base = Str::slug($title) ?: 'pelajaran-ai';
        $candidate = $base;
        $i = 1;
        while (LearningLesson::query()->where('module_id', $moduleId)->where('slug', $candidate)->exists()) {
            $i++;
            $candidate = "{$base}-{$i}";
        }

        return $candidate;
    }
}
