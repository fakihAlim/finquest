<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Finance\Exceptions\ImmutableLedgerException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'family_id',
    'savings_account_id',
    'financial_transaction_id',
    'period_start',
    'period_end',
    'principal_amount',
    'annual_interest_rate',
    'raw_interest',
    'interest_amount',
    'remainder_after',
    'status',
    'idempotency_key',
    'created_at',
])]
class InterestAccrual extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'principal_amount' => 'integer',
            'annual_interest_rate' => 'decimal:6',
            'raw_interest' => 'decimal:10',
            'interest_amount' => 'integer',
            'remainder_after' => 'decimal:10',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new ImmutableLedgerException('Catatan akrual bunga tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new ImmutableLedgerException('Catatan akrual bunga tidak dapat dihapus.');
        });
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function savingsAccount(): BelongsTo
    {
        return $this->belongsTo(SavingsAccount::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class, 'financial_transaction_id');
    }
}
