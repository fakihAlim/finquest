<?php

namespace App\Policies;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Learning\Models\QuizAttempt;
use App\Models\User;

class QuizAttemptPolicy
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function view(User $user, QuizAttempt $attempt): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        $activeFamilyId = $this->familyContext->activeFamilyId($user);
        if ($activeFamilyId === null || $activeFamilyId !== $attempt->family_id) {
            return false;
        }

        if ($this->familyContext->isParent($user)) {
            return true;
        }

        $player = $this->familyContext->activePlayerProfile($user);

        return $player !== null && $player->id === $attempt->player_id;
    }
}
