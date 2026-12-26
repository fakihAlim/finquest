<?php

namespace App\Domain\Finance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'product_type', 'annual_interest_rate', 'tenor_days', 'min_amount', 'max_amount', 'is_active'])]
class FinancialProduct extends Model
{
    protected function casts(): array
    {
        return [
            'annual_interest_rate' => 'decimal:6',
            'tenor_days' => 'integer',
            'min_amount' => 'integer',
            'max_amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function rateRules(): HasMany
    {
        return $this->hasMany(InterestRateRule::class);
    }
}
