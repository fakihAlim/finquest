<?php

namespace App\Domain\Allowance\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'family_id',
    'player_id',
    'amount',
    'frequency',
    'weekday',
    'day_of_month',
    'description',
    'starts_at',
    'ends_at',
    'next_run_at',
    'status',
    'created_by',
])]
class AllowanceSchedule extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'weekday' => 'integer',
            'day_of_month' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'next_run_at' => 'datetime',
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

    public function payments(): HasMany
    {
        return $this->hasMany(AllowancePayment::class);
    }
}
