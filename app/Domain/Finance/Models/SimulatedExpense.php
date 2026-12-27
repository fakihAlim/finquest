<?php

namespace App\Domain\Finance\Models;

use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'player_id', 'financial_transaction_id', 'category', 'title', 'amount', 'spent_at', 'created_at'])]
class SimulatedExpense extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'spent_at' => 'datetime',
            'created_at' => 'datetime',
        ];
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
