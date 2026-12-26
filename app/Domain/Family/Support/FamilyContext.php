<?php

namespace App\Domain\Family\Support;

use App\Domain\Family\Enums\FamilyMemberRole;
use App\Domain\Family\Models\Family;
use App\Domain\Family\Models\FamilyMember;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;

class FamilyContext
{
    public function activeMembership(User $user): ?FamilyMember
    {
        return FamilyMember::query()
            ->with('family')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('family', fn ($q) => $q->where('status', 'active'))
            ->first();
    }

    public function activeFamily(User $user): ?Family
    {
        return $this->activeMembership($user)?->family;
    }

    public function activeFamilyId(User $user): ?int
    {
        return $this->activeFamily($user)?->id;
    }

    public function isParent(User $user): bool
    {
        return $this->activeMembership($user)?->role === FamilyMemberRole::Parent;
    }

    public function isChild(User $user): bool
    {
        return $this->activeMembership($user)?->role === FamilyMemberRole::Child;
    }

    public function activePlayerProfile(User $user): ?PlayerProfile
    {
        $membership = $this->activeMembership($user);

        if ($membership === null || $membership->role !== FamilyMemberRole::Child) {
            return null;
        }

        return PlayerProfile::query()
            ->where('user_id', $user->id)
            ->where('family_id', $membership->family_id)
            ->first();
    }
}
