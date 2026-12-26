<?php

namespace App\Domain\Learning\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'family_id',
    'player_id',
    'quiz_id',
    'attempt_number',
    'score',
    'correct_count',
    'total_questions',
    'is_passed',
    'is_perfect',
    'duration_seconds',
    'started_at',
    'submitted_at',
])]
class QuizAttempt extends Model
{
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'score' => 'integer',
            'correct_count' => 'integer',
            'total_questions' => 'integer',
            'is_passed' => 'boolean',
            'is_perfect' => 'boolean',
            'duration_seconds' => 'integer',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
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

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class, 'quiz_attempt_id');
    }
}
