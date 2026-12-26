<?php

namespace App\Domain\Allowance\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Finance\Exceptions\ImmutableLedgerException;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'family_id',
    'allowance_schedule_id',
    'player_id',
    'financial_transaction_id',
    'scheduled_for',
    'amount',
    'status',
    'created_at',
])]
class AllowancePayment extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'date',
            'amount' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $payment): void {
            $dirty = array_keys($payment->getDirty());
            $allowed = $dirty === ['status']
                && $payment->getOriginal('status') === 'paid'
                && $payment->status === 'reversed';

            if (! $allowed) {
                throw new ImmutableLedgerException('Riwayat pembayaran uang saku tidak dapat diubah.');
            }
        });

        static::deleting(function (): void {
            throw new ImmutableLedgerException('Riwayat pembayaran uang saku tidak dapat dihapus.');
        });
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AllowanceSchedule::class, 'allowance_schedule_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class, 'player_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class, 'financial_transaction_id');
    }
}
