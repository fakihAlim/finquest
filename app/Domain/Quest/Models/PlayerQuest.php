<?php

namespace App\Domain\Quest\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'family_id',
    'player_id',
    'quest_id',
    'period_key',
    'progress_value',
    'target_value',
    'status',
    'completed_at',
    'rewarded_at',
])]
class PlayerQuest extends Model
{
    protected function casts(): array
    {
        return [
            'progress_value' => 'integer',
            'target_value' => 'integer',
            'completed_at' => 'datetime',
            'rewarded_at' => 'datetime',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class, 'player_id');
    }

    public function quest(): BelongsTo
    {
        return $this->belongsTo(Quest::class);
    }
}
