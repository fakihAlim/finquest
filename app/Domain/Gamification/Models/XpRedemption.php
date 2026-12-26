<?php

namespace App\Domain\Gamification\Models;

use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'player_id', 'financial_transaction_id', 'voucher_code', 'xp_spent', 'vrp_amount', 'idempotency_key', 'created_at'])]
class XpRedemption extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'xp_spent' => 'integer',
            'vrp_amount' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class, 'player_id');
    }

    public function financialTransaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class);
    }
}
