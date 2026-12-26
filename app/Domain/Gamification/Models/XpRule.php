<?php

namespace App\Domain\Gamification\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'label', 'xp_amount', 'is_active'])]
class XpRule extends Model
{
    protected function casts(): array
    {
        return [
            'xp_amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
