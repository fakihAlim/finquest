<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Models\FinancialAccount;
use App\Domain\Finance\Models\Wallet;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Support\Facades\DB;

class ProvisionPlayerWalletAction
{
    public function execute(PlayerProfile $player): Wallet
    {
        return DB::transaction(function () use ($player): Wallet {
            $existing = Wallet::query()
                ->where('player_id', $player->id)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $account = FinancialAccount::query()->firstOrCreate(
                ['account_code' => "WALLET_LIABILITY:{$player->id}"],
                [
                    'family_id' => $player->family_id,
                    'owner_type' => 'player',
                    'owner_id' => $player->id,
                    'account_name' => "Dompet {$player->display_name}",
                    'account_type' => 'liability',
                    'normal_balance' => 'credit',
                    'status' => 'active',
                ],
            );

            return Wallet::query()->firstOrCreate(
                ['player_id' => $player->id],
                [
                    'family_id' => $player->family_id,
                    'financial_account_id' => $account->id,
                    'cached_balance' => 0,
                    'status' => 'active',
                ],
            );
        });
    }
}
