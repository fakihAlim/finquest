<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'family_id',
    'player_id',
    'financial_account_id',
    'financial_product_id',
    'principal_amount',
    'annual_interest_rate',
    'early_withdrawal_rate',
    'tenor_days',
    'opened_at',
    'maturity_at',
    'projected_interest',
    'actual_interest',
    'status',
    'matured_at',
    'early_withdrawn_at',
])]
class Deposit extends Model
{
    protected function casts(): array
    {
        return [
            'principal_amount' => 'integer',
            'annual_interest_rate' => 'decimal:6',
            'early_withdrawal_rate' => 'decimal:6',
            'tenor_days' => 'integer',
            'opened_at' => 'datetime',
            'maturity_at' => 'datetime',
            'projected_interest' => 'integer',
            'actual_interest' => 'integer',
            'matured_at' => 'datetime',
            'early_withdrawn_at' => 'datetime',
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

    public function product(): BelongsTo
    {
        return $this->belongsTo(FinancialProduct::class, 'financial_product_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
