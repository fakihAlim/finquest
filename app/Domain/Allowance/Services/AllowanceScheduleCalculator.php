<?php

namespace App\Domain\Allowance\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class AllowanceScheduleCalculator
{
    public const RUN_HOUR_LOCAL = 7;

    public function computeFirstRunUtc(
        string $frequency,
        CarbonImmutable $startsAtLocal,
        string $timezone,
        ?int $weekday = null,
        ?int $dayOfMonth = null,
    ): CarbonImmutable {
        $startDay = $startsAtLocal->setTimezone($timezone)->startOfDay();

        if ($frequency === 'weekly') {
            $targetIso = $weekday ?? $startDay->dayOfWeekIso;
            $candidate = $startDay->copy();
            $diff = ($targetIso - $candidate->dayOfWeekIso + 7) % 7;

            return $candidate->addDays($diff)->setTime(self::RUN_HOUR_LOCAL, 0)->setTimezone('UTC');
        }

        if ($frequency === 'monthly') {
            $targetDom = $dayOfMonth ?? $startDay->day;
            $candidate = $this->clampedMonthDate($startDay->year, $startDay->month, $targetDom, $timezone);

            if ($candidate->lt($startDay)) {
                $nextMonth = $startDay->startOfMonth()->addMonth();
                $candidate = $this->clampedMonthDate($nextMonth->year, $nextMonth->month, $targetDom, $timezone);
            }

            return $candidate->setTime(self::RUN_HOUR_LOCAL, 0)->setTimezone('UTC');
        }

        throw new InvalidArgumentException("Frekuensi jadwal tidak dikenal: {$frequency}");
    }

    public function computeNextRunUtc(
        string $frequency,
        CarbonImmutable $currentScheduledLocalDate,
        string $timezone,
        ?int $weekday = null,
        ?int $dayOfMonth = null,
    ): CarbonImmutable {
        $base = $currentScheduledLocalDate->setTimezone($timezone)->startOfDay();

        if ($frequency === 'weekly') {
            $next = $base->addWeek();
            if ($weekday !== null && $next->dayOfWeekIso !== $weekday) {
                $diff = ($weekday - $next->dayOfWeekIso + 7) % 7;
                $next = $next->addDays($diff);
            }

            return $next->setTime(self::RUN_HOUR_LOCAL, 0)->setTimezone('UTC');
        }

        if ($frequency === 'monthly') {
            $targetDom = $dayOfMonth ?? $base->day;
            $nextMonth = $base->startOfMonth()->addMonth();

            return $this->clampedMonthDate($nextMonth->year, $nextMonth->month, $targetDom, $timezone)
                ->setTime(self::RUN_HOUR_LOCAL, 0)
                ->setTimezone('UTC');
        }

        throw new InvalidArgumentException("Frekuensi jadwal tidak dikenal: {$frequency}");
    }

    private function clampedMonthDate(int $year, int $month, int $dayOfMonth, string $timezone): CarbonImmutable
    {
        $first = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $timezone);
        $safeDay = min(max($dayOfMonth, 1), $first->daysInMonth);

        return $first->day($safeDay);
    }
}
