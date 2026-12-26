<?php

namespace App\Policies;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Models\User;

class FinancialTransactionPolicy
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function reverse(User $user, FinancialTransaction $transaction): bool
    {
        return $this->familyContext->isParent($user)
            && $this->familyContext->activeFamilyId($user) === $transaction->family_id;
    }
}
