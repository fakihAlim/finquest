<?php

namespace App\Policies;

use App\Domain\Family\Models\Family;
use App\Domain\Family\Support\FamilyContext;
use App\Models\User;

class FamilyPolicy
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function view(User $user, Family $family): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        $membership = $this->familyContext->activeMembership($user);

        return $membership !== null && $membership->family_id === $family->id;
    }

    public function update(User $user, Family $family): bool
    {
        return $this->familyContext->isParent($user)
            && $this->familyContext->activeFamilyId($user) === $family->id;
    }

    public function managePlayers(User $user, Family $family): bool
    {
        return $this->update($user, $family);
    }
}
