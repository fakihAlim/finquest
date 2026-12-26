<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['family_id', 'code', 'name', 'product_type', 'annual_interest_rate', 'tenor_days', 'min_amount', 'max_amount', 'is_active'])]
class FinancialProduct extends Model
{
    protected function casts(): array
    {
        return [
            'family_id' => 'integer',
            'annual_interest_rate' => 'decimal:6',
            'tenor_days' => 'integer',
            'min_amount' => 'integer',
            'max_amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function rateRules(): HasMany
    {
        return $this->hasMany(InterestRateRule::class);
    }

    public function scopeAvailableForFamily(Builder $query, int $familyId): Builder
    {
        return $query->where(function (Builder $inner) use ($familyId): void {
            $inner->whereNull('family_id')->orWhere('family_id', $familyId);
        });
    }
}
