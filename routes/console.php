<?php

use App\Jobs\AccrueSavingsInterestJob;
use App\Jobs\GenerateLeaderboardJob;
use App\Jobs\ProcessAllowanceJob;
use App\Jobs\ProcessDepositMaturityJob;
use App\Jobs\ResetDailyQuestsJob;
use App\Jobs\ResetWeeklyQuestsJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ProcessAllowanceJob)
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new AccrueSavingsInterestJob)
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new ProcessDepositMaturityJob)
    ->hourly()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new ResetDailyQuestsJob)
    ->dailyAt('00:01')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new ResetWeeklyQuestsJob)
    ->weeklyOn(1, '00:02')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new GenerateLeaderboardJob)
    ->dailyAt('00:15')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
