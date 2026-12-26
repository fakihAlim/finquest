<?php

namespace App\Domain\Finance\Models;

use App\Domain\Finance\Exceptions\ImmutableLedgerException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['financial_transaction_id', 'financial_account_id', 'entry_type', 'amount', 'created_at'])]
class JournalEntry extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new ImmutableLedgerException('Baris jurnal ledger tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new ImmutableLedgerException('Baris jurnal ledger tidak dapat dihapus.');
        });
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class, 'financial_transaction_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }
}
