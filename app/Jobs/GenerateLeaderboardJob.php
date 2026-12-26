<?php

namespace App\Jobs;

use App\Domain\Family\Models\Family;
use App\Domain\Leaderboard\Actions\GenerateFamilyLeaderboardAction;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateLeaderboardJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public function handle(GenerateFamilyLeaderboardAction $action): void
    {
        Family::query()
            ->where('status', 'active')
            ->chunkById(100, function ($families) use ($action): void {
                foreach ($families as $family) {
                    $action->execute($family);
                }
            });
    }
}
