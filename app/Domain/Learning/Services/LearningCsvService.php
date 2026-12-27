<?php

namespace App\Domain\Learning\Services;

use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LearningCsvService
{
    public const MAX_ROWS = 500;

    /**
     * @var array<int, string>
     */
    public const HEADERS = [
        'row_type',
        'category_title',
        'module_title',
        'module_difficulty',
        'module_summary',
        'lesson_title',
        'lesson_type',
        'lesson_minutes',
        'lesson_body',
        'quiz_title',
        'quiz_pass_score',
        'question_text',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_option',
        'explanation',
    ];

    public function templateCsv(): string
    {
        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM agar Excel langsung membaca karakter Indonesia dengan benar.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS);

        fputcsv($handle, [
            'lesson',
            'Kebiasaan Finansial Keluarga',
            'Belanja Hemat Mingguan',
            'pemula',
            'Belajar membandingkan harga dan mencatat jajan mingguan.',
            'Mencatat Uang Jajan',
            'article',
            '5',
            'Langkah pertama mengelola uang saku adalah mencatat setiap pengeluaran kecil.\\n\\nCoba catat jajanmu selama 7 hari memakai VRp agar tahu ke mana uangmu pergi.\\n\\nSisihkan minimal 20% uang saku ke Tabungan Pintar sebelum mulai jajan.',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ]);

        fputcsv($handle, [
            'question',
            'Kebiasaan Finansial Keluarga',
            'Belanja Hemat Mingguan',
            'pemula',
            'Belajar membandingkan harga dan mencatat jajan mingguan.',
            '',
            '',
            '',
            '',
            'Kuis Belanja Hemat Mingguan',
            '75',
            'Apa manfaat utama mencatat pengeluaran uang jajan setiap hari?',
            'Mengetahui ke mana uang saku pergi',
            'Supaya uang cepat habis',
            'Menghindari menabung',
            'Membeli semua keinginan',
            'a',
            'Catatan pengeluaran membantu kita mengenali kebiasaan belanja dan memilih prioritas.',
        ]);

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * @return array{
     *     categories_created: int,
     *     modules_created: int,
     *     lessons_created: int,
     *     quizzes_created: int,
     *     questions_created: int
     * }
     */
    public function import(UploadedFile $file, User $actor, ?int $familyId = null): array
    {
        $path = $file->getRealPath();
        if ($path === false || ! is_readable($path)) {
            throw ValidationException::withMessages([
                'csv_file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'csv_file' => 'Gagal membuka file CSV.',
            ]);
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            throw ValidationException::withMessages([
                'csv_file' => 'File CSV kosong.',
            ]);
        }

        $firstLineClean = (string) preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = substr_count($firstLineClean, ';') > substr_count($firstLineClean, ',') ? ';' : ',';
        $rawHeaders = str_getcsv($firstLineClean, $delimiter);
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rawHeaders);

        $missingHeaders = array_diff(
            ['row_type', 'category_title', 'module_title'],
            $headers,
        );
        if ($missingHeaders !== []) {
            fclose($handle);
            throw ValidationException::withMessages([
                'csv_file' => 'Header CSV tidak sesuai template. Kolom wajib yang hilang: '.implode(', ', $missingHeaders).'.',
            ]);
        }

        $parsedRows = [];
        $errors = [];
        $lineNumber = 1;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;
            if ($row === [null] || trim(implode('', array_map('strval', $row))) === '') {
                continue;
            }

            if (count($parsedRows) >= self::MAX_ROWS) {
                fclose($handle);
                throw ValidationException::withMessages([
                    'csv_file' => 'Maksimal '.self::MAX_ROWS.' baris per unggahan CSV.',
                ]);
            }

            $assoc = [];
            foreach ($headers as $idx => $col) {
                if ($col !== '') {
                    $assoc[$col] = trim((string) ($row[$idx] ?? ''));
                }
            }

            $validatedRow = $this->validateRow($assoc, $lineNumber, $errors);
            if ($validatedRow !== null) {
                $parsedRows[] = $validatedRow;
            }
        }

        fclose($handle);

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'csv_file' => implode(' ', array_slice($errors, 0, 5)),
            ]);
        }

        if ($parsedRows === []) {
            throw ValidationException::withMessages([
                'csv_file' => 'Tidak ada baris data yang valid di dalam CSV.',
            ]);
        }

        return DB::transaction(function () use ($parsedRows, $actor, $familyId): array {
            $stats = [
                'categories_created' => 0,
                'modules_created' => 0,
                'lessons_created' => 0,
                'quizzes_created' => 0,
                'questions_created' => 0,
            ];

            /** @var array<string, LearningCategory> $catCache */
            $catCache = [];
            /** @var array<string, LearningModule> $modCache */
            $modCache = [];
            /** @var array<string, Quiz> $quizCache */
            $quizCache = [];

            foreach ($parsedRows as $row) {
                $catKey = mb_strtolower($row['category_title']);
                if (! isset($catCache[$catKey])) {
                    $catQuery = LearningCategory::query()->whereRaw('LOWER(title) = ?', [$catKey]);
                    if ($familyId === null) {
                        $catQuery->whereNull('family_id');
                    } else {
                        // Pakai kategori global jika ada; jika tidak, cari/buat kategori privat keluarga.
                        $catQuery->where(function ($q) use ($familyId): void {
                            $q->whereNull('family_id')->orWhere('family_id', $familyId);
                        })->orderByRaw('family_id IS NULL DESC');
                    }

                    $category = $catQuery->first();
                    if ($category === null) {
                        $category = LearningCategory::query()->create([
                            'family_id' => $familyId,
                            'title' => $row['category_title'],
                            'slug' => $this->uniqueSlug(LearningCategory::class, $row['category_title']),
                            'description' => null,
                            'icon_key' => 'book',
                            'sort_order' => (int) LearningCategory::query()->max('sort_order') + 1,
                            'is_published' => true,
                        ]);
                        $stats['categories_created']++;
                    }
                    $catCache[$catKey] = $category;
                }
                $category = $catCache[$catKey];

                $modKey = $category->id.'|'.mb_strtolower($row['module_title']);
                if (! isset($modCache[$modKey])) {
                    $modQuery = LearningModule::query()
                        ->where('category_id', $category->id)
                        ->whereRaw('LOWER(title) = ?', [mb_strtolower($row['module_title'])]);

                    if ($familyId === null) {
                        $modQuery->whereNull('family_id');
                    } else {
                        $modQuery->where('family_id', $familyId);
                    }

                    $module = $modQuery->first();
                    if ($module === null) {
                        $module = LearningModule::query()->create([
                            'category_id' => $category->id,
                            'family_id' => $familyId,
                            'created_by' => $actor->id,
                            'title' => $row['module_title'],
                            'slug' => $this->uniqueSlug(LearningModule::class, $row['module_title']),
                            'summary' => $row['module_summary'] !== '' ? $row['module_summary'] : null,
                            'difficulty' => $row['module_difficulty'],
                            'sort_order' => (int) LearningModule::query()->where('category_id', $category->id)->max('sort_order') + 1,
                            'is_published' => true,
                            'public_status' => $familyId === null ? 'global' : 'private',
                        ]);
                        $stats['modules_created']++;
                    }
                    $modCache[$modKey] = $module;
                }
                $module = $modCache[$modKey];

                if ($row['row_type'] === 'lesson') {
                    $lessonSlugBase = Str::slug($row['lesson_title']) ?: 'pelajaran';
                    $slug = $lessonSlugBase;
                    $i = 1;
                    while (LearningLesson::query()->where('module_id', $module->id)->where('slug', $slug)->exists()) {
                        $i++;
                        $slug = "{$lessonSlugBase}-{$i}";
                    }

                    LearningLesson::query()->create([
                        'module_id' => $module->id,
                        'title' => $row['lesson_title'],
                        'slug' => $slug,
                        'content_type' => $row['lesson_type'],
                        'body' => str_replace(['\\n\\n', '\\n'], ["\n\n", "\n"], $row['lesson_body']),
                        'estimated_minutes' => $row['lesson_minutes'],
                        'sort_order' => (int) LearningLesson::query()->where('module_id', $module->id)->max('sort_order') + 1,
                        'is_published' => true,
                    ]);
                    $stats['lessons_created']++;
                } else {
                    $quizKey = $module->id.'|'.mb_strtolower($row['quiz_title']);
                    if (! isset($quizCache[$quizKey])) {
                        $quiz = Quiz::query()
                            ->where('module_id', $module->id)
                            ->whereRaw('LOWER(title) = ?', [mb_strtolower($row['quiz_title'])])
                            ->first();

                        if ($quiz === null) {
                            $quiz = Quiz::query()->create([
                                'module_id' => $module->id,
                                'title' => $row['quiz_title'],
                                'description' => "Kuis untuk modul {$module->title}.",
                                'pass_score' => $row['quiz_pass_score'],
                                'max_attempts' => 5,
                                'is_published' => true,
                            ]);
                            $stats['quizzes_created']++;
                        }
                        $quizCache[$quizKey] = $quiz;
                    }
                    $quiz = $quizCache[$quizKey];

                    QuizQuestion::query()->create([
                        'quiz_id' => $quiz->id,
                        'question_text' => $row['question_text'],
                        'options' => [
                            ['key' => 'a', 'text' => $row['option_a']],
                            ['key' => 'b', 'text' => $row['option_b']],
                            ['key' => 'c', 'text' => $row['option_c']],
                            ['key' => 'd', 'text' => $row['option_d']],
                        ],
                        'correct_option' => $row['correct_option'],
                        'explanation' => $row['explanation'] !== '' ? $row['explanation'] : null,
                        'sort_order' => (int) QuizQuestion::query()->where('quiz_id', $quiz->id)->max('sort_order') + 1,
                    ]);
                    $stats['questions_created']++;
                }
            }

            return $stats;
        });
    }

    /**
     * @param  array<string, string>  $assoc
     * @param  array<int, string>  $errors
     * @return array<string, mixed>|null
     */
    private function validateRow(array $assoc, int $lineNumber, array &$errors): ?array
    {
        $rowType = strtolower($assoc['row_type'] ?? '');
        $categoryTitle = Str::limit($assoc['category_title'] ?? '', 120, '');
        $moduleTitle = Str::limit($assoc['module_title'] ?? '', 150, '');
        $difficulty = strtolower($assoc['module_difficulty'] ?? 'pemula');
        if (! in_array($difficulty, ['pemula', 'menengah', 'lanjut'], true)) {
            $difficulty = 'pemula';
        }

        if (! in_array($rowType, ['lesson', 'question'], true)) {
            $errors[] = "Baris {$lineNumber}: row_type harus 'lesson' atau 'question'.";

            return null;
        }
        if ($categoryTitle === '' || $moduleTitle === '') {
            $errors[] = "Baris {$lineNumber}: category_title dan module_title wajib diisi.";

            return null;
        }

        if ($rowType === 'lesson') {
            $lessonTitle = Str::limit($assoc['lesson_title'] ?? '', 150, '');
            $lessonBody = $assoc['lesson_body'] ?? '';
            $lessonType = strtolower($assoc['lesson_type'] ?? 'article');
            if (! in_array($lessonType, ['article', 'illustrated', 'interactive'], true)) {
                $lessonType = 'article';
            }
            $minutes = (int) ($assoc['lesson_minutes'] ?? 5);
            $minutes = max(1, min(60, $minutes > 0 ? $minutes : 5));

            if ($lessonTitle === '' || mb_strlen($lessonBody) < 5) {
                $errors[] = "Baris {$lineNumber}: lesson_title dan lesson_body (minimal 5 karakter) wajib diisi.";

                return null;
            }

            return [
                'row_type' => 'lesson',
                'category_title' => $categoryTitle,
                'module_title' => $moduleTitle,
                'module_difficulty' => $difficulty,
                'module_summary' => Str::limit($assoc['module_summary'] ?? '', 500, ''),
                'lesson_title' => $lessonTitle,
                'lesson_type' => $lessonType,
                'lesson_minutes' => $minutes,
                'lesson_body' => $lessonBody,
            ];
        }

        $quizTitle = Str::limit($assoc['quiz_title'] ?? '', 150, '');
        $questionText = Str::limit($assoc['question_text'] ?? '', 500, '');
        $optA = Str::limit($assoc['option_a'] ?? '', 250, '');
        $optB = Str::limit($assoc['option_b'] ?? '', 250, '');
        $optC = Str::limit($assoc['option_c'] ?? '', 250, '');
        $optD = Str::limit($assoc['option_d'] ?? '', 250, '');
        $correct = strtolower($assoc['correct_option'] ?? '');
        $passScore = (int) ($assoc['quiz_pass_score'] ?? 75);
        $passScore = max(1, min(100, $passScore > 0 ? $passScore : 75));

        if ($quizTitle === '' || $questionText === '' || $optA === '' || $optB === '' || $optC === '' || $optD === '') {
            $errors[] = "Baris {$lineNumber}: quiz_title, question_text, dan option_a sampai option_d wajib diisi.";

            return null;
        }
        if (! in_array($correct, ['a', 'b', 'c', 'd'], true)) {
            $errors[] = "Baris {$lineNumber}: correct_option harus 'a', 'b', 'c', atau 'd'.";

            return null;
        }

        return [
            'row_type' => 'question',
            'category_title' => $categoryTitle,
            'module_title' => $moduleTitle,
            'module_difficulty' => $difficulty,
            'module_summary' => Str::limit($assoc['module_summary'] ?? '', 500, ''),
            'quiz_title' => $quizTitle,
            'quiz_pass_score' => $passScore,
            'question_text' => $questionText,
            'option_a' => $optA,
            'option_b' => $optB,
            'option_c' => $optC,
            'option_d' => $optD,
            'correct_option' => $correct,
            'explanation' => Str::limit($assoc['explanation'] ?? '', 500, ''),
        ];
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
