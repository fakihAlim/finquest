<?php

namespace App\Domain\Gamification\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'title',
    'description',
    'criteria_type',
    'criteria_value',
    'badge_color',
    'is_active',
])]
class Achievement extends Model
{
    protected function casts(): array
    {
        return [
            'criteria_value' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function awards(): HasMany
    {
        return $this->hasMany(PlayerAchievement::class);
    }
}
