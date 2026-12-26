<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Finance\Exceptions\ImmutableLedgerException;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'original_transaction_id', 'reversal_transaction_id', 'reason', 'created_by', 'created_at'])]
class TransactionReversal extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new ImmutableLedgerException('Catatan reversal tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new ImmutableLedgerException('Catatan reversal tidak dapat dihapus.');
        });
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function originalTransaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class, 'original_transaction_id');
    }

    public function reversalTransaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class, 'reversal_transaction_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
