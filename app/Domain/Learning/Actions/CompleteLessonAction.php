<?php

namespace App\Domain\Learning\Actions;

use App\Domain\Learning\Events\LessonCompleted;
use App\Domain\Learning\Events\ModuleCompleted;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Player\Models\PlayerProfile;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;

class CompleteLessonAction
{
    public function execute(PlayerProfile $player, LearningLesson $lesson): LearningProgress
    {
        $lesson->loadMissing('module.category');
        abort_unless(
            $lesson->is_published
                && $lesson->module->category->is_published
                && $lesson->module->isVisibleToFamily($player->family_id),
            404,
        );

        [$progress, $firstTime, $moduleJustCompleted] = DB::transaction(function () use ($player, $lesson): array {
            $existing = LearningProgress::query()
                ->where('player_id', $player->id)
                ->where('lesson_id', $lesson->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->status === 'completed') {
                return [$existing, false, false];
            }

            if ($existing !== null) {
                $existing->update([
                    'status' => 'completed',
                    'completed_at' => TimeHelper::nowUtc(),
                ]);
                $progress = $existing->refresh();
            } else {
                $progress = LearningProgress::query()->create([
                    'family_id' => $player->family_id,
                    'player_id' => $player->id,
                    'lesson_id' => $lesson->id,
                    'status' => 'completed',
                    'completed_at' => TimeHelper::nowUtc(),
                ]);
            }

            $publishedLessonIds = LearningLesson::query()
                ->where('module_id', $lesson->module_id)
                ->where('is_published', true)
                ->pluck('id');

            $completedCount = LearningProgress::query()
                ->where('player_id', $player->id)
                ->whereIn('lesson_id', $publishedLessonIds)
                ->where('status', 'completed')
                ->count();

            $moduleDone = $publishedLessonIds->isNotEmpty() && $completedCount >= $publishedLessonIds->count();

            return [$progress, true, $moduleDone];
        });

        LessonCompleted::dispatch($player, $lesson, $firstTime);

        if ($firstTime && $moduleJustCompleted) {
            ModuleCompleted::dispatch($player, $lesson->module);
        }

        return $progress;
    }
}
