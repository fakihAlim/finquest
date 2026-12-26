<?php

namespace App\Jobs;

use App\Domain\Finance\Actions\AccrueAllSavingsInterestAction;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class AccrueSavingsInterestJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public function handle(AccrueAllSavingsInterestAction $action): void
    {
        $summary = $action->execute();
        Log::info('AccrueSavingsInterestJob selesai.', $summary);
    }
}
