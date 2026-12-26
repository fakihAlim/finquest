<?php

namespace App\Domain\Leaderboard\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'leaderboard_snapshot_id',
    'family_id',
    'player_id',
    'rank',
    'score_numeric',
    'tie_breaker',
    'display_value',
])]
class LeaderboardEntry extends Model
{
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'score_numeric' => 'decimal:4',
            'tie_breaker' => 'integer',
        ];
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(LeaderboardSnapshot::class, 'leaderboard_snapshot_id');
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class, 'player_id');
    }
}
