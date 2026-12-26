<?php

namespace App\Domain\Gamification\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['level', 'min_xp', 'title'])]
class LevelThreshold extends Model
{
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'min_xp' => 'integer',
        ];
    }
}
