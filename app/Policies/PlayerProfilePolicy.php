<?php

namespace App\Policies;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;

class PlayerProfilePolicy
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function view(User $user, PlayerProfile $player): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        $activeFamilyId = $this->familyContext->activeFamilyId($user);
        if ($activeFamilyId === null || $activeFamilyId !== $player->family_id) {
            return false;
        }

        if ($this->familyContext->isParent($user)) {
            return true;
        }

        return $player->user_id === $user->id;
    }

    public function updateByParent(User $user, PlayerProfile $player): bool
    {
        return $this->familyContext->isParent($user)
            && $this->familyContext->activeFamilyId($user) === $player->family_id;
    }

    public function updateOwnProfile(User $user, PlayerProfile $player): bool
    {
        return $this->familyContext->isChild($user)
            && $this->familyContext->activeFamilyId($user) === $player->family_id
            && $player->user_id === $user->id;
    }
}
