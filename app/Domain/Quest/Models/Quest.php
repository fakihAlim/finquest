<?php

namespace App\Domain\Quest\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'title',
    'description',
    'frequency',
    'rule_type',
    'target_value',
    'xp_reward',
    'vrp_reward',
    'is_active',
])]
class Quest extends Model
{
    protected function casts(): array
    {
        return [
            'target_value' => 'integer',
            'xp_reward' => 'integer',
            'vrp_reward' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function playerQuests(): HasMany
    {
        return $this->hasMany(PlayerQuest::class);
    }
}
