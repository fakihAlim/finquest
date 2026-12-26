<?php

namespace App\Domain\AI\Services;

use App\Domain\AI\Models\AiSetting;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GeminiContentService
{
    private const ENDPOINT_BASE = 'https://generativelanguage.googleapis.com/v1beta/models';

    /**
     * @return array{ok: bool, message: string, latency_ms: int}
     */
    public function testConnection(AiSetting $setting): array
    {
        if (! $setting->hasApiKey()) {
            return [
                'ok' => false,
                'message' => 'API Key Gemini belum disimpan. Silakan isi dan simpan terlebih dahulu.',
                'latency_ms' => 0,
            ];
        }

        $started = hrtime(true);

        try {
            $text = $this->callGemini(
                setting: $setting,
                prompt: 'Balas hanya dengan satu kata: OK',
                jsonMode: false,
                thinkingLevel: 'low',
                timeoutSeconds: 20,
            );
            $latencyMs = (int) round((hrtime(true) - $started) / 1_000_000);
            $ok = trim($text) !== '';
            $message = $ok
                ? "Terhubung ke {$setting->model} ({$latencyMs} ms)."
                : 'Koneksi berhasil tetapi respons model kosong.';

            $setting->update([
                'last_tested_at' => TimeHelper::nowUtc(),
                'last_test_status' => $ok ? 'ok' : 'warning',
                'last_test_message' => Str::limit($message, 250, ''),
            ]);

            return ['ok' => $ok, 'message' => $message, 'latency_ms' => $latencyMs];
        } catch (Throwable $e) {
            $latencyMs = (int) round((hrtime(true) - $started) / 1_000_000);
            $message = Str::limit($e->getMessage(), 250, '');

            $setting->update([
                'last_tested_at' => TimeHelper::nowUtc(),
                'last_test_status' => 'failed',
                'last_test_message' => $message,
            ]);

            return ['ok' => false, 'message' => $message, 'latency_ms' => $latencyMs];
        }
    }

    /**
     * @return array{
     *     module: array{title: string, summary: string, difficulty: string},
     *     lessons: array<int, array{title: string, content_type: string, estimated_minutes: int, body: string}>,
     *     quiz: array{title: string, description: string, pass_score: int, questions: array<int, array{question_text: string, option_a: string, option_b: string, option_c: string, option_d: string, correct_option: string, explanation: string}>}
     * }
     */
    public function generateModulePackage(
        AiSetting $setting,
        string $topic,
        string $difficulty,
        int $lessonCount,
        int $questionCount,
    ): array {
        $prompt = <<<PROMPT
Kamu adalah penulis kurikulum literasi keuangan anak Indonesia (usia 11-13 tahun) untuk aplikasi edukasi FinQuest (memakai mata uang simulasi Virtual Rupiah / VRp, bukan uang sungguhan, tidak ada saran investasi berisiko).

Buat 1 paket modul edukasi lengkap dalam Bahasa Indonesia yang ramah, jelas, dan praktis tentang topik: "{$topic}".
Tingkat kesulitan: {$difficulty}.
Jumlah pelajaran: {$lessonCount}.
Jumlah soal kuis pilihan ganda: {$questionCount}.

Kembalikan HANYA JSON valid dengan struktur persis seperti berikut (tanpa teks tambahan, tanpa markdown):
{
  "module": {
    "title": "Judul modul singkat dan menarik",
    "summary": "Ringkasan 1-2 kalimat",
    "difficulty": "{$difficulty}"
  },
  "lessons": [
    {
      "title": "Judul pelajaran",
      "content_type": "article",
      "estimated_minutes": 5,
      "body": "Paragraf 1 yang mudah dipahami anak usia 11-13 tahun.\\n\\nParagraf 2 dengan contoh sederhana memakai VRp.\\n\\nParagraf 3 ringkasan langkah praktik."
    }
  ],
  "quiz": {
    "title": "Kuis: Judul Modul",
    "description": "Uji pemahamanmu dari modul ini.",
    "pass_score": 75,
    "questions": [
      {
        "question_text": "Pertanyaan singkat dan jelas?",
        "option_a": "Pilihan A",
        "option_b": "Pilihan B",
        "option_c": "Pilihan C",
        "option_d": "Pilihan D",
        "correct_option": "a",
        "explanation": "Penjelasan ramah mengapa jawaban itu benar."
      }
    ]
  }
}

Aturan:
- content_type hanya boleh: "article", "illustrated", atau "interactive".
- correct_option hanya boleh huruf kecil: "a", "b", "c", atau "d".
- Setiap pelajaran minimal 3 paragraf dipisahkan \\n\\n.
PROMPT;

        $raw = $this->callGemini($setting, $prompt, jsonMode: true, timeoutSeconds: 60);
        $data = $this->decodeJson($raw);

        if (! isset($data['module']['title'], $data['lessons'], $data['quiz']['questions']) || ! is_array($data['lessons']) || ! is_array($data['quiz']['questions'])) {
            throw new RuntimeException('Format JSON dari Gemini tidak lengkap. Silakan coba buat ulang.');
        }

        $allowedDifficulty = ['pemula', 'menengah', 'lanjut'];
        $allowedTypes = ['article', 'illustrated', 'interactive'];
        $allowedOptions = ['a', 'b', 'c', 'd'];

        $lessons = [];
        foreach (array_slice($data['lessons'], 0, $lessonCount) as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            $body = trim((string) ($item['body'] ?? ''));
            if ($title === '' || $body === '') {
                continue;
            }
            $type = in_array($item['content_type'] ?? '', $allowedTypes, true) ? $item['content_type'] : 'article';
            $minutes = max(1, min(60, (int) ($item['estimated_minutes'] ?? 5)));

            $lessons[] = [
                'title' => Str::limit($title, 150, ''),
                'content_type' => $type,
                'estimated_minutes' => $minutes,
                'body' => $body,
            ];
        }

        if ($lessons === []) {
            throw new RuntimeException('AI tidak mengembalikan pelajaran yang valid.');
        }

        $questions = [];
        foreach (array_slice($data['quiz']['questions'], 0, $questionCount) as $q) {
            $qText = trim((string) ($q['question_text'] ?? ''));
            $optA = trim((string) ($q['option_a'] ?? ''));
            $optB = trim((string) ($q['option_b'] ?? ''));
            $optC = trim((string) ($q['option_c'] ?? ''));
            $optD = trim((string) ($q['option_d'] ?? ''));
            if ($qText === '' || $optA === '' || $optB === '' || $optC === '' || $optD === '') {
                continue;
            }
            $correct = strtolower(trim((string) ($q['correct_option'] ?? 'a')));
            $questions[] = [
                'question_text' => Str::limit($qText, 500, ''),
                'option_a' => Str::limit($optA, 250, ''),
                'option_b' => Str::limit($optB, 250, ''),
                'option_c' => Str::limit($optC, 250, ''),
                'option_d' => Str::limit($optD, 250, ''),
                'correct_option' => in_array($correct, $allowedOptions, true) ? $correct : 'a',
                'explanation' => Str::limit(trim((string) ($q['explanation'] ?? '')), 500, ''),
            ];
        }

        return [
            'module' => [
                'title' => Str::limit(trim((string) $data['module']['title']), 150, ''),
                'summary' => Str::limit(trim((string) ($data['module']['summary'] ?? '')), 500, ''),
                'difficulty' => in_array($data['module']['difficulty'] ?? '', $allowedDifficulty, true)
                    ? $data['module']['difficulty']
                    : $difficulty,
            ],
            'lessons' => $lessons,
            'quiz' => [
                'title' => Str::limit(trim((string) ($data['quiz']['title'] ?? 'Kuis: '.$data['module']['title'])), 150, ''),
                'description' => Str::limit(trim((string) ($data['quiz']['description'] ?? 'Uji pemahamanmu dari modul ini.')), 400, ''),
                'pass_score' => max(1, min(100, (int) ($data['quiz']['pass_score'] ?? 75))),
                'questions' => $questions,
            ],
        ];
    }

    /**
     * @return array{title: string, content_type: string, estimated_minutes: int, body: string}
     */
    public function generateLesson(AiSetting $setting, string $topic, string $contentType, string $moduleTitle): array
    {
        $prompt = <<<PROMPT
Kamu adalah penulis materi literasi keuangan anak Indonesia (usia 11-13 tahun) untuk aplikasi FinQuest (mata uang simulasi VRp).

Buat 1 pelajaran baru untuk modul "{$moduleTitle}" dengan topik: "{$topic}".
Tipe konten: {$contentType}.

Kembalikan HANYA JSON valid dengan struktur persis:
{
  "title": "Judul pelajaran menarik",
  "content_type": "{$contentType}",
  "estimated_minutes": 5,
  "body": "Paragraf 1.\\n\\nParagraf 2 dengan contoh memakai VRp.\\n\\nParagraf 3 langkah praktik untuk anak."
}
PROMPT;

        $raw = $this->callGemini($setting, $prompt, jsonMode: true, timeoutSeconds: 45);
        $data = $this->decodeJson($raw);

        $title = trim((string) ($data['title'] ?? ''));
        $body = trim((string) ($data['body'] ?? ''));
        if ($title === '' || $body === '') {
            throw new RuntimeException('AI tidak mengembalikan isi pelajaran yang valid.');
        }

        $allowedTypes = ['article', 'illustrated', 'interactive'];

        return [
            'title' => Str::limit($title, 150, ''),
            'content_type' => in_array($data['content_type'] ?? '', $allowedTypes, true) ? $data['content_type'] : $contentType,
            'estimated_minutes' => max(1, min(60, (int) ($data['estimated_minutes'] ?? 5))),
            'body' => $body,
        ];
    }

    private function callGemini(
        AiSetting $setting,
        string $prompt,
        bool $jsonMode = false,
        ?string $thinkingLevel = null,
        int $timeoutSeconds = 45,
    ): string {
        if (! $setting->hasApiKey()) {
            throw new RuntimeException('API Key Gemini belum dikonfigurasi.');
        }

        $model = trim($setting->model) ?: AiSetting::DEFAULT_MODEL;
        $endpoint = self::ENDPOINT_BASE.'/'.rawurlencode($model).':generateContent';

        $generationConfig = [
            'thinkingConfig' => [
                'thinkingLevel' => $thinkingLevel ?? ($setting->thinking_level ?: 'low'),
            ],
        ];
        if ($jsonMode) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $response = Http::timeout($timeoutSeconds)
            ->withHeaders([
                'x-goog-api-key' => (string) $setting->api_key_encrypted,
                'Content-Type' => 'application/json',
            ])
            ->post($endpoint, [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ],
                ],
                'generationConfig' => $generationConfig,
            ]);

        if (! $response->successful()) {
            $status = $response->status();
            $apiMsg = (string) ($response->json('error.message') ?? '');
            $hint = match ($status) {
                400 => 'Permintaan ditolak oleh Gemini API (cek nama model atau parameter).',
                401, 403 => 'API Key Gemini tidak valid atau tidak memiliki izin.',
                404 => "Model \"{$model}\" tidak ditemukan di Gemini API.",
                429 => 'Kuota/rate limit Gemini API sementara penuh. Coba lagi nanti.',
                default => "Gemini API mengembalikan error HTTP {$status}.",
            };

            throw new RuntimeException($apiMsg !== '' ? "{$hint} ({$apiMsg})" : $hint);
        }

        $parts = $response->json('candidates.0.content.parts', []);
        $chunks = [];
        foreach (is_array($parts) ? $parts : [] as $part) {
            if (! is_array($part) || ! empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $chunks[] = $part['text'];
            }
        }

        $text = trim(implode("\n", $chunks));
        if ($text === '') {
            throw new RuntimeException('Gemini tidak mengembalikan teks konten.');
        }

        return $text;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(string $raw): array
    {
        $clean = trim($raw);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
            $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
            $clean = trim($clean);
        }

        $decoded = json_decode($clean, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Respons AI bukan JSON valid. Silakan coba lagi.');
        }

        return $decoded;
    }
}
