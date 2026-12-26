<?php

namespace App\Domain\Learning\Events;

use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LessonCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly PlayerProfile $player,
        public readonly LearningLesson $lesson,
        public readonly bool $firstTime,
    ) {}
}
