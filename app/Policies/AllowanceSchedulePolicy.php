<?php

namespace App\Policies;

use App\Domain\Allowance\Models\AllowanceSchedule;
use App\Domain\Family\Support\FamilyContext;
use App\Models\User;

class AllowanceSchedulePolicy
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function manage(User $user, AllowanceSchedule $schedule): bool
    {
        return $this->familyContext->isParent($user)
            && $this->familyContext->activeFamilyId($user) === $schedule->family_id;
    }
}
