<?php

namespace App\Domain\Gamification\Models;

use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'player_id', 'challenge_date', 'scenario_key', 'selected_option', 'is_correct', 'xp_awarded', 'answered_at'])]
class PlayerDailyChallenge extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'challenge_date' => 'date',
            'is_correct' => 'boolean',
            'xp_awarded' => 'integer',
            'answered_at' => 'datetime',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class, 'player_id');
    }
}
