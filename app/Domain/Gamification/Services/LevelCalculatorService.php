<?php

namespace App\Domain\Gamification\Services;

use App\Domain\Gamification\Models\LevelThreshold;

class LevelCalculatorService
{
    /** @var array<int, array{level: int, min_xp: int, title: string}> */
    private const FALLBACK_THRESHOLDS = [
        ['level' => 1, 'min_xp' => 0, 'title' => 'Pemula'],
        ['level' => 2, 'min_xp' => 100, 'title' => 'Penjelajah'],
        ['level' => 3, 'min_xp' => 300, 'title' => 'Penabung Cermat'],
        ['level' => 4, 'min_xp' => 600, 'title' => 'Perencana Muda'],
        ['level' => 5, 'min_xp' => 1000, 'title' => 'Ahli Anggaran'],
        ['level' => 6, 'min_xp' => 1500, 'title' => 'Kapten Tabung'],
        ['level' => 7, 'min_xp' => 2500, 'title' => 'Strategis Finansial'],
        ['level' => 8, 'min_xp' => 4000, 'title' => 'Master FinQuest'],
    ];

    /**
     * @return array{level: int, title: string, current_min_xp: int, next_level: int|null, next_min_xp: int|null, progress_percent: int}
     */
    public function describe(int $totalXp, ?array $customThresholds = null): array
    {
        $xp = max(0, $totalXp);
        $thresholds = $customThresholds ?? $this->loadThresholds();

        $current = $thresholds[0];
        $next = null;

        foreach ($thresholds as $row) {
            if ($xp >= $row['min_xp']) {
                $current = $row;
            } elseif ($next === null) {
                $next = $row;
                break;
            }
        }

        if ($next === null) {
            return [
                'level' => $current['level'],
                'title' => $current['title'],
                'current_min_xp' => $current['min_xp'],
                'next_level' => null,
                'next_min_xp' => null,
                'progress_percent' => 100,
            ];
        }

        $span = max(1, $next['min_xp'] - $current['min_xp']);
        $earnedInLevel = max(0, $xp - $current['min_xp']);
        $percent = (int) min(100, floor(($earnedInLevel / $span) * 100));

        return [
            'level' => $current['level'],
            'title' => $current['title'],
            'current_min_xp' => $current['min_xp'],
            'next_level' => $next['level'],
            'next_min_xp' => $next['min_xp'],
            'progress_percent' => $percent,
        ];
    }

    public function levelForXp(int $totalXp, ?array $customThresholds = null): int
    {
        return $this->describe($totalXp, $customThresholds)['level'];
    }

    /**
     * @return array<int, array{level: int, min_xp: int, title: string}>
     */
    private function loadThresholds(): array
    {
        $rows = LevelThreshold::query()
            ->orderBy('min_xp')
            ->get()
            ->map(fn (LevelThreshold $t) => [
                'level' => (int) $t->level,
                'min_xp' => (int) $t->min_xp,
                'title' => $t->title ?: "Level {$t->level}",
            ])
            ->all();

        return $rows !== [] ? $rows : self::FALLBACK_THRESHOLDS;
    }
}
