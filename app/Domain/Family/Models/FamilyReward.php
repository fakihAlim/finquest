<?php

namespace App\Domain\Family\Models;

use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'player_id', 'title', 'description', 'target_type', 'target_value', 'status', 'requested_at', 'fulfilled_at', 'created_by'])]
class FamilyReward extends Model
{
    protected function casts(): array
    {
        return [
            'target_value' => 'integer',
            'requested_at' => 'datetime',
            'fulfilled_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
