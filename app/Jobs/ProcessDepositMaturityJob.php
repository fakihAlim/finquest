<?php

namespace App\Jobs;

use App\Domain\Finance\Actions\ProcessMatureDepositsAction;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessDepositMaturityJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 3000;

    public function handle(ProcessMatureDepositsAction $action): void
    {
        $summary = $action->execute();
        if ($summary['matured_count'] > 0) {
            Log::info('ProcessDepositMaturityJob selesai.', $summary);
        }
    }
}
