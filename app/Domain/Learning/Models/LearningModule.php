<?php

namespace App\Domain\Learning\Models;

use App\Domain\Family\Models\Family;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id',
    'family_id',
    'created_by',
    'title',
    'slug',
    'summary',
    'difficulty',
    'sort_order',
    'is_published',
    'public_status',
    'submitted_for_public_at',
    'reviewed_by',
    'reviewed_at',
    'review_note',
])]
class LearningModule extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
            'submitted_for_public_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LearningCategory::class, 'category_id');
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(LearningLesson::class, 'module_id')->orderBy('sort_order');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'module_id');
    }

    public function scopeVisibleToFamily(Builder $query, int $familyId): Builder
    {
        return $query->where(function (Builder $q) use ($familyId): void {
            $q->whereNull('family_id')
                ->orWhere('family_id', $familyId)
                ->orWhere('public_status', 'approved');
        });
    }

    public function isVisibleToFamily(int $familyId): bool
    {
        return $this->is_published
            && ($this->family_id === null
                || (int) $this->family_id === $familyId
                || $this->public_status === 'approved');
    }
}
