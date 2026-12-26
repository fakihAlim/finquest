<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'family_id',
    'player_id',
    'financial_account_id',
    'interest_rate',
    'last_accrued_at',
    'fractional_interest_remainder',
    'cached_balance',
    'status',
])]
class SavingsAccount extends Model
{
    protected function casts(): array
    {
        return [
            'interest_rate' => 'decimal:6',
            'last_accrued_at' => 'datetime',
            'fractional_interest_remainder' => 'decimal:10',
            'cached_balance' => 'integer',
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

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function accruals(): HasMany
    {
        return $this->hasMany(InterestAccrual::class);
    }
}
