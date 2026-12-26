<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'player_id', 'title', 'target_amount', 'status'])]
class SavingsGoal extends Model
{
    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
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
}
