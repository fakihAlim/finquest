<?php

namespace App\Domain\Gamification\Models;

use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'player_id', 'item_key', 'item_type', 'price_vrp', 'financial_transaction_id', 'purchased_at'])]
class PlayerShopItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'price_vrp' => 'integer',
            'purchased_at' => 'datetime',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class, 'player_id');
    }
}
