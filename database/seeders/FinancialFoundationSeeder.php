<?php

namespace Database\Seeders;

use App\Domain\Finance\Actions\ProvisionSystemAccountsAction;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\InterestRateRule;
use App\Support\TimeHelper;
use Illuminate\Database\Seeder;

class FinancialFoundationSeeder extends Seeder
{
    public function run(): void
    {
        app(ProvisionSystemAccountsAction::class)->ensureAll();

        $products = [
            [
                'code' => 'wallet_default',
                'name' => 'Dompet Utama VRp',
                'product_type' => 'wallet',
                'annual_interest_rate' => '0.000000',
                'tenor_days' => null,
                'min_amount' => 1,
            ],
            [
                'code' => 'savings_default',
                'name' => 'Tabungan Pintar',
                'product_type' => 'savings',
                'annual_interest_rate' => '0.360000',
                'tenor_days' => null,
                'min_amount' => 1000,
            ],
            [
                'code' => 'deposit_7d',
                'name' => 'Deposito 7 Hari',
                'product_type' => 'deposit',
                'annual_interest_rate' => '0.540000',
                'tenor_days' => 7,
                'min_amount' => 10000,
            ],
            [
                'code' => 'deposit_14d',
                'name' => 'Deposito 14 Hari',
                'product_type' => 'deposit',
                'annual_interest_rate' => '0.720000',
                'tenor_days' => 14,
                'min_amount' => 10000,
            ],
            [
                'code' => 'deposit_30d',
                'name' => 'Deposito 30 Hari',
                'product_type' => 'deposit',
                'annual_interest_rate' => '0.960000',
                'tenor_days' => 30,
                'min_amount' => 25000,
            ],
            [
                'code' => 'deposit_60d',
                'name' => 'Deposito 60 Hari',
                'product_type' => 'deposit',
                'annual_interest_rate' => '1.200000',
                'tenor_days' => 60,
                'min_amount' => 50000,
            ],
        ];

        $now = TimeHelper::nowUtc();
        foreach ($products as $data) {
            $product = FinancialProduct::query()->firstOrCreate(
                ['code' => $data['code']],
                [
                    ...$data,
                    'max_amount' => null,
                    'is_active' => true,
                ],
            );

            if ($product->product_type !== 'wallet' && ! $product->rateRules()->exists()) {
                InterestRateRule::query()->create([
                    'financial_product_id' => $product->id,
                    'annual_interest_rate' => $data['annual_interest_rate'],
                    'effective_from' => $now,
                    'effective_until' => null,
                    'created_by' => null,
                ]);
            }
        }
    }
}
