<?php

namespace App\Domain\Gamification\Services;

use App\Domain\Gamification\Models\XpRedemption;
use App\Domain\Player\Models\PlayerProfile;

class PlayerXpBalanceService
{
    /**
     * @return array{total_xp: int, spent_xp: int, available_xp: int}
     */
    public function summary(PlayerProfile $player): array
    {
        $totalXp = (int) $player->total_xp;
        $spentXp = (int) XpRedemption::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->sum('xp_spent');

        return [
            'total_xp' => $totalXp,
            'spent_xp' => $spentXp,
            'available_xp' => max(0, $totalXp - $spentXp),
        ];
    }
}
