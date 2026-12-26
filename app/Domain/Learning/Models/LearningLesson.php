<?php

namespace App\Domain\Learning\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['module_id', 'title', 'slug', 'content_type', 'body', 'media_path', 'estimated_minutes', 'sort_order', 'is_published'])]
class LearningLesson extends Model
{
    protected function casts(): array
    {
        return [
            'estimated_minutes' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(LearningModule::class, 'module_id');
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(LearningProgress::class, 'lesson_id');
    }
}
