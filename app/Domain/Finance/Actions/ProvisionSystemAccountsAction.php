<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Models\FinancialAccount;

class ProvisionSystemAccountsAction
{
    public function treasury(): FinancialAccount
    {
        return FinancialAccount::query()->firstOrCreate(
            ['account_code' => FinancialAccount::SYSTEM_TREASURY_CODE],
            [
                'family_id' => null,
                'owner_type' => 'system',
                'owner_id' => null,
                'account_name' => 'Virtual Treasury',
                'account_type' => 'equity',
                'normal_balance' => 'debit',
                'status' => 'active',
            ],
        );
    }

    public function interestExpense(): FinancialAccount
    {
        return FinancialAccount::query()->firstOrCreate(
            ['account_code' => FinancialAccount::SYSTEM_INTEREST_EXPENSE_CODE],
            [
                'family_id' => null,
                'owner_type' => 'system',
                'owner_id' => null,
                'account_name' => 'Beban Bunga Virtual',
                'account_type' => 'expense',
                'normal_balance' => 'debit',
                'status' => 'active',
            ],
        );
    }

    public function ensureAll(): void
    {
        $this->treasury();
        $this->interestExpense();
    }
}
