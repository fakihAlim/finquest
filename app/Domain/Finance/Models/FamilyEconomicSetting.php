<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'max_manual_allowance', 'max_scheduled_allowance', 'allow_child_deposits', 'settings'])]
class FamilyEconomicSetting extends Model
{
    protected function casts(): array
    {
        return [
            'max_manual_allowance' => 'integer',
            'max_scheduled_allowance' => 'integer',
            'allow_child_deposits' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }
}
