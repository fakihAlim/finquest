<?php

namespace App\Domain\Family\Models;

use App\Domain\Family\Enums\FamilyMemberRole;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'family_code', 'created_by', 'timezone', 'status'])]
class Family extends Model
{
    use HasFactory;

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function parents(): HasMany
    {
        return $this->hasMany(FamilyMember::class)->where('role', FamilyMemberRole::Parent->value);
    }

    public function players(): HasMany
    {
        return $this->hasMany(PlayerProfile::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
