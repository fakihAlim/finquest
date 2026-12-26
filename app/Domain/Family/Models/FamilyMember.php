<?php

namespace App\Domain\Family\Models;

use App\Domain\Family\Enums\FamilyMemberRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['family_id', 'user_id', 'role', 'status', 'joined_at'])]
class FamilyMember extends Model
{
    protected function casts(): array
    {
        return [
            'role' => FamilyMemberRole::class,
            'joined_at' => 'datetime',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isParent(): bool
    {
        return $this->role === FamilyMemberRole::Parent;
    }

    public function isChild(): bool
    {
        return $this->role === FamilyMemberRole::Child;
    }
}
