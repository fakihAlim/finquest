<?php

namespace Tests\Unit;

use App\Domain\Allowance\Services\AllowanceScheduleCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class AllowanceScheduleCalculatorTest extends TestCase
{
    public function test_weekly_first_and_next_run_respect_timezone(): void
    {
        $calc = new AllowanceScheduleCalculator;
        // 2026-12-26 is Saturday (ISO 6)
        $starts = CarbonImmutable::parse('2026-12-26', 'Asia/Jakarta');

        $firstUtc = $calc->computeFirstRunUtc('weekly', $starts, 'Asia/Jakarta', weekday: 1);
        $firstLocal = $firstUtc->setTimezone('Asia/Jakarta');

        $this->assertSame('2026-12-28 07:00', $firstLocal->format('Y-m-d H:i'));

        $nextUtc = $calc->computeNextRunUtc('weekly', $firstLocal, 'Asia/Jakarta', weekday: 1);
        $this->assertSame('2027-01-04 07:00', $nextUtc->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'));
    }

    public function test_monthly_schedule_clamps_day_31_in_february(): void
    {
        $calc = new AllowanceScheduleCalculator;
        $starts = CarbonImmutable::parse('2027-01-31', 'Asia/Jakarta');

        $firstUtc = $calc->computeFirstRunUtc('monthly', $starts, 'Asia/Jakarta', dayOfMonth: 31);
        $firstLocal = $firstUtc->setTimezone('Asia/Jakarta');
        $this->assertSame('2027-01-31 07:00', $firstLocal->format('Y-m-d H:i'));

        $febUtc = $calc->computeNextRunUtc('monthly', $firstLocal, 'Asia/Jakarta', dayOfMonth: 31);
        $febLocal = $febUtc->setTimezone('Asia/Jakarta');
        $this->assertSame('2027-02-28 07:00', $febLocal->format('Y-m-d H:i'));

        $marUtc = $calc->computeNextRunUtc('monthly', $febLocal, 'Asia/Jakarta', dayOfMonth: 31);
        $this->assertSame('2027-03-31 07:00', $marUtc->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'));
    }
}
