<?php

namespace Tests\Unit;

use App\Domain\Gamification\Services\LevelCalculatorService;
use PHPUnit\Framework\TestCase;

class LevelCalculatorTest extends TestCase
{
    public function test_level_thresholds_match_prd_and_compute_progress(): void
    {
        $calc = new LevelCalculatorService;
        $thresholds = [
            ['level' => 1, 'min_xp' => 0, 'title' => 'Pemula'],
            ['level' => 2, 'min_xp' => 100, 'title' => 'Penjelajah'],
            ['level' => 3, 'min_xp' => 300, 'title' => 'Penabung Cermat'],
            ['level' => 8, 'min_xp' => 4000, 'title' => 'Master FinQuest'],
        ];

        $this->assertSame(1, $calc->levelForXp(0, $thresholds));
        $this->assertSame(1, $calc->levelForXp(99, $thresholds));
        $this->assertSame(2, $calc->levelForXp(100, $thresholds));
        $this->assertSame(2, $calc->levelForXp(299, $thresholds));
        $this->assertSame(3, $calc->levelForXp(300, $thresholds));
        $this->assertSame(8, $calc->levelForXp(4000, $thresholds));
        $this->assertSame(8, $calc->levelForXp(9999, $thresholds));

        $desc = $calc->describe(200, $thresholds);
        $this->assertSame(2, $desc['level']);
        $this->assertSame(50, $desc['progress_percent']);

        $max = $calc->describe(5000, $thresholds);
        $this->assertNull($max['next_level']);
        $this->assertSame(100, $max['progress_percent']);
    }
}
