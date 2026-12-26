<?php

namespace App\Jobs;

use App\Domain\Quest\Services\QuestService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ResetWeeklyQuestsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public function handle(QuestService $questService): void
    {
        $questService->ensureActiveQuestsForAllPlayers('weekly');
    }
}
