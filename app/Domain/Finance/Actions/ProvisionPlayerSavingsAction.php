<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Models\FinancialAccount;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Player\Models\PlayerProfile;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;

class ProvisionPlayerSavingsAction
{
    public function execute(PlayerProfile $player): SavingsAccount
    {
        return DB::transaction(function () use ($player): SavingsAccount {
            $existing = SavingsAccount::query()
                ->where('player_id', $player->id)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $product = FinancialProduct::query()
                ->where('code', 'savings_default')
                ->first();

            $rate = $product?->annual_interest_rate ?? '0.030000';

            $account = FinancialAccount::query()->firstOrCreate(
                ['account_code' => "SAVINGS_LIABILITY:{$player->id}"],
                [
                    'family_id' => $player->family_id,
                    'owner_type' => 'player',
                    'owner_id' => $player->id,
                    'account_name' => "Tabungan {$player->display_name}",
                    'account_type' => 'liability',
                    'normal_balance' => 'credit',
                    'status' => 'active',
                ],
            );

            return SavingsAccount::query()->firstOrCreate(
                ['player_id' => $player->id],
                [
                    'family_id' => $player->family_id,
                    'financial_account_id' => $account->id,
                    'interest_rate' => $rate,
                    'last_accrued_at' => TimeHelper::nowUtc(),
                    'fractional_interest_remainder' => '0.0000000000',
                    'cached_balance' => 0,
                    'status' => 'active',
                ],
            );
        });
    }
}
