<?php

namespace App\Policies;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Quest\Models\PlayerQuest;
use App\Models\User;

class PlayerQuestPolicy
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function claim(User $user, PlayerQuest $playerQuest): bool
    {
        if (! $this->familyContext->isChild($user)) {
            return false;
        }

        $player = $this->familyContext->activePlayerProfile($user);

        return $player !== null
            && $player->family_id === $playerQuest->family_id
            && $player->id === $playerQuest->player_id;
    }
}
