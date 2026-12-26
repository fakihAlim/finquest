<?php

namespace App\Domain\Gamification\Listeners;

use App\Domain\Gamification\Services\AchievementService;
use App\Domain\Gamification\Services\XpService;
use App\Domain\Learning\Events\LessonCompleted;
use App\Domain\Learning\Events\ModuleCompleted;
use App\Domain\Learning\Events\QuizCompleted;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Notification\Services\FamilyNotifier;
use App\Domain\Quest\Services\QuestService;
use Illuminate\Events\Dispatcher;

class GamificationEventSubscriber
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly QuestService $questService,
        private readonly AchievementService $achievementService,
        private readonly FamilyNotifier $familyNotifier,
    ) {}

    public function handleLessonCompleted(LessonCompleted $event): void
    {
        if (! $event->firstTime) {
            return;
        }

        $this->xpService->awardByRule(
            player: $event->player,
            ruleCode: 'lesson_completed',
            sourceType: LearningLesson::class,
            sourceId: $event->lesson->id,
            reason: "Menyelesaikan pelajaran: {$event->lesson->title}",
            idempotencyKey: "xp:lesson:{$event->player->id}:{$event->lesson->id}",
        );

        $this->questService->recordProgress($event->player, 'complete_lesson');
        $this->achievementService->evaluateForPlayer($event->player);
    }

    public function handleModuleCompleted(ModuleCompleted $event): void
    {
        $this->xpService->awardByRule(
            player: $event->player,
            ruleCode: 'module_completed',
            sourceType: LearningModule::class,
            sourceId: $event->module->id,
            reason: "Menyelesaikan modul: {$event->module->title}",
            idempotencyKey: "xp:module:{$event->player->id}:{$event->module->id}",
        );

        $this->questService->recordProgress($event->player, 'complete_module');
        $this->achievementService->evaluateForPlayer($event->player);

        $this->familyNotifier->notifyParents(
            familyId: $event->player->family_id,
            type: 'child_module_completed',
            title: 'Modul Belajar Selesai',
            body: "{$event->player->display_name} menyelesaikan modul \"{$event->module->title}\".",
            data: ['player_id' => $event->player->id, 'module_id' => $event->module->id],
        );
    }

    public function handleQuizCompleted(QuizCompleted $event): void
    {
        if ($event->attempt->is_passed) {
            $this->xpService->awardByRule(
                player: $event->player,
                ruleCode: 'quiz_completed',
                sourceType: Quiz::class,
                sourceId: $event->quiz->id,
                reason: "Lulus kuis: {$event->quiz->title}",
                idempotencyKey: "xp:quiz_pass:{$event->player->id}:{$event->quiz->id}",
            );

            $this->questService->recordProgress($event->player, 'pass_quiz');

            $this->familyNotifier->notifyParents(
                familyId: $event->player->family_id,
                type: 'child_quiz_passed',
                title: 'Anak Lulus Kuis',
                body: "{$event->player->display_name} lulus kuis \"{$event->quiz->title}\" dengan skor {$event->attempt->score}.",
                data: ['player_id' => $event->player->id, 'quiz_id' => $event->quiz->id, 'score' => $event->attempt->score],
            );
        }

        if ($event->attempt->is_perfect) {
            $this->xpService->awardByRule(
                player: $event->player,
                ruleCode: 'quiz_perfect_bonus',
                sourceType: Quiz::class,
                sourceId: $event->quiz->id,
                reason: "Bonus nilai sempurna: {$event->quiz->title}",
                idempotencyKey: "xp:quiz_perfect:{$event->player->id}:{$event->quiz->id}",
            );
        }

        $this->achievementService->evaluateForPlayer($event->player);
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(LessonCompleted::class, [self::class, 'handleLessonCompleted']);
        $events->listen(ModuleCompleted::class, [self::class, 'handleModuleCompleted']);
        $events->listen(QuizCompleted::class, [self::class, 'handleQuizCompleted']);
    }
}
