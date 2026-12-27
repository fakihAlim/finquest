<?php

namespace App\Domain\Learning\Models;

use App\Domain\Family\Models\Family;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['family_id', 'title', 'slug', 'description', 'icon_key', 'sort_order', 'is_published'])]
class LearningCategory extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(LearningModule::class, 'category_id')->orderBy('sort_order');
    }

    public function scopeVisibleToFamily(Builder $query, int $familyId): Builder
    {
        return $query->where(function (Builder $q) use ($familyId): void {
            $q->whereNull('family_id')
                ->orWhere('family_id', $familyId)
                ->orWhereHas('modules', function (Builder $mq): void {
                    $mq->where('is_published', true)
                        ->where(function (Builder $mv): void {
                            $mv->whereNull('family_id')
                                ->orWhere('public_status', 'approved');
                        });
                });
        });
    }
}
