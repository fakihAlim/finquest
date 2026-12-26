<?php

namespace App\Domain\Leaderboard\Models;

use App\Domain\Family\Models\Family;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['family_id', 'leaderboard_category_id', 'period_key', 'calculated_at'])]
class LeaderboardSnapshot extends Model
{
    protected function casts(): array
    {
        return [
            'calculated_at' => 'datetime',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LeaderboardCategory::class, 'leaderboard_category_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LeaderboardEntry::class)->orderBy('rank');
    }
}
