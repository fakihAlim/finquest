<?php

namespace App\Domain\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['financial_product_id', 'annual_interest_rate', 'effective_from', 'effective_until', 'created_by'])]
class InterestRateRule extends Model
{
    protected function casts(): array
    {
        return [
            'annual_interest_rate' => 'decimal:6',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(FinancialProduct::class, 'financial_product_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
