<?php

namespace App\Domain\Learning\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'player_id', 'lesson_id', 'status', 'completed_at'])]
class LearningProgress extends Model
{
    protected $table = 'learning_progress';

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class, 'player_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LearningLesson::class, 'lesson_id');
    }
}
