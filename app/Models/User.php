<?php

namespace App\Models;

use App\Domain\Family\Enums\FamilyMemberRole;
use App\Domain\Family\Models\Family;
use App\Domain\Family\Models\FamilyMember;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\PlatformRole;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Player\Models\PlayerProfile;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'username', 'password', 'platform_role', 'status', 'last_login_at', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'platform_role' => PlatformRole::class,
            'status' => AccountStatus::class,
        ];
    }

    public function familyMemberships(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function activeFamilyMembership(): HasOne
    {
        return $this->hasOne(FamilyMember::class)->where('status', 'active');
    }

    public function playerProfile(): HasOne
    {
        return $this->hasOne(PlayerProfile::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function isPlatformAdmin(): bool
    {
        return $this->platform_role === PlatformRole::Admin;
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function isParentIn(?Family $family = null): bool
    {
        $query = $this->familyMemberships()
            ->where('role', FamilyMemberRole::Parent->value)
            ->where('status', 'active');

        if ($family !== null) {
            $query->where('family_id', $family->id);
        }

        return $query->exists();
    }

    public function isChild(): bool
    {
        return $this->familyMemberships()
            ->where('role', FamilyMemberRole::Child->value)
            ->where('status', 'active')
            ->exists();
    }

    public function activeFamily(): ?Family
    {
        return $this->activeFamilyMembership()->with('family')->first()?->family;
    }
}
