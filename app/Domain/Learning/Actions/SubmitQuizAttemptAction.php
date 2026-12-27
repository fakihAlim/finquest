<?php

namespace App\Domain\Learning\Actions;

use App\Domain\Learning\Events\QuizCompleted;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizAnswer;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Player\Models\PlayerProfile;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitQuizAttemptAction
{
    /**
     * @param  array<int|string, string>  $submittedAnswers  Map quiz_question_id => option_key
     */
    public function execute(
        PlayerProfile $player,
        Quiz $quiz,
        array $submittedAnswers,
        ?CarbonImmutable $startedAtUtc = null,
    ): QuizAttempt {
        $quiz->loadMissing(['module.category', 'questions']);
        abort_unless(
            $quiz->is_published
                && $quiz->module->category->is_published
                && $quiz->module->isVisibleToFamily($player->family_id),
            404,
        );

        $questions = $quiz->questions;
        if ($questions->isEmpty()) {
            throw ValidationException::withMessages([
                'answers' => 'Kuis ini belum memiliki soal yang dapat dinilai.',
            ]);
        }

        $attempt = DB::transaction(function () use ($player, $quiz, $questions, $submittedAnswers, $startedAtUtc): QuizAttempt {
            $attemptsCount = QuizAttempt::query()
                ->where('player_id', $player->id)
                ->where('quiz_id', $quiz->id)
                ->lockForUpdate()
                ->count();

            if ($quiz->max_attempts !== null && $attemptsCount >= $quiz->max_attempts) {
                throw ValidationException::withMessages([
                    'answers' => "Batas percobaan kuis ({$quiz->max_attempts} kali) sudah tercapai.",
                ]);
            }

            $correctCount = 0;
            $answerRows = [];

            foreach ($questions as $question) {
                $selected = trim((string) ($submittedAnswers[$question->id] ?? $submittedAnswers[(string) $question->id] ?? ''));
                $validKeys = array_column($question->options ?? [], 'key');

                if ($selected === '' || ! in_array($selected, $validKeys, true)) {
                    throw ValidationException::withMessages([
                        'answers' => 'Semua pertanyaan wajib dijawab dengan pilihan yang tersedia.',
                    ]);
                }

                // Evaluasi jawaban strictly di backend; jangan pernah percaya flag dari frontend.
                $isCorrect = $selected === $question->correct_option;
                if ($isCorrect) {
                    $correctCount++;
                }

                $answerRows[] = [
                    'quiz_question_id' => $question->id,
                    'selected_option' => $selected,
                    'is_correct' => $isCorrect,
                ];
            }

            $totalQuestions = $questions->count();
            $score = (int) round(($correctCount / $totalQuestions) * 100);
            $isPassed = $score >= (int) $quiz->pass_score;
            $isPerfect = $correctCount === $totalQuestions;

            $submittedAt = TimeHelper::nowUtc();
            $startedAt = $startedAtUtc && $startedAtUtc->lte($submittedAt)
                ? $startedAtUtc
                : $submittedAt;
            $durationSeconds = max(0, min($submittedAt->getTimestamp() - $startedAt->getTimestamp(), 7200));

            $attempt = QuizAttempt::query()->create([
                'family_id' => $player->family_id,
                'player_id' => $player->id,
                'quiz_id' => $quiz->id,
                'attempt_number' => $attemptsCount + 1,
                'score' => $score,
                'correct_count' => $correctCount,
                'total_questions' => $totalQuestions,
                'is_passed' => $isPassed,
                'is_perfect' => $isPerfect,
                'duration_seconds' => $durationSeconds,
                'started_at' => $startedAt,
                'submitted_at' => $submittedAt,
            ]);

            foreach ($answerRows as $row) {
                QuizAnswer::query()->create([
                    'quiz_attempt_id' => $attempt->id,
                    'quiz_question_id' => $row['quiz_question_id'],
                    'selected_option' => $row['selected_option'],
                    'is_correct' => $row['is_correct'],
                ]);
            }

            return $attempt;
        });

        QuizCompleted::dispatch($player, $quiz, $attempt);

        return $attempt->load('answers.question');
    }
}
