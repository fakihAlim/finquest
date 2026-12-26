<?php

namespace App\Domain\Learning\Events;

use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QuizCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly PlayerProfile $player,
        public readonly Quiz $quiz,
        public readonly QuizAttempt $attempt,
    ) {}
}
