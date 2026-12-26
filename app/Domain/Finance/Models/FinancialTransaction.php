<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Finance\Exceptions\ImmutableLedgerException;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'family_id',
    'transaction_number',
    'transaction_type',
    'source_type',
    'source_id',
    'description',
    'status',
    'idempotency_key',
    'created_by',
    'occurred_at',
])]
class FinancialTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $transaction): void {
            $dirty = array_keys($transaction->getDirty());
            $allowed = $dirty === ['status']
                && $transaction->getOriginal('status') === 'posted'
                && $transaction->status === 'reversed';

            if (! $allowed) {
                throw new ImmutableLedgerException('Transaksi keuangan yang sudah tercatat tidak dapat diubah. Gunakan reversal.');
            }
        });

        static::deleting(function (): void {
            throw new ImmutableLedgerException('Transaksi keuangan tidak dapat dihapus. Gunakan reversal.');
        });
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(TransactionReversal::class, 'original_transaction_id');
    }

    public function reversedFrom(): HasOne
    {
        return $this->hasOne(TransactionReversal::class, 'reversal_transaction_id');
    }

    public function isReversed(): bool
    {
        return $this->status === 'reversed';
    }
}
