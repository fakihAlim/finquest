<?php

namespace App\Domain\Gamification\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Finance\Exceptions\ImmutableLedgerException;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'family_id',
    'player_id',
    'source_type',
    'source_id',
    'amount',
    'reason',
    'idempotency_key',
    'created_by',
    'created_at',
])]
class XpTransaction extends Model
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
            throw new ImmutableLedgerException('Riwayat XP ledger tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new ImmutableLedgerException('Riwayat XP ledger tidak dapat dihapus.');
        });
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class, 'player_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
