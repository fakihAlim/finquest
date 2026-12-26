<?php

namespace App\Jobs;

use App\Domain\Allowance\Actions\ProcessDueAllowanceSchedulesAction;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessAllowanceJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 55;

    public function handle(ProcessDueAllowanceSchedulesAction $action): void
    {
        $summary = $action->execute();

        if ($summary['processed_count'] > 0 || $summary['completed_schedules'] > 0) {
            Log::info('ProcessAllowanceJob selesai.', $summary);
        }
    }
}
