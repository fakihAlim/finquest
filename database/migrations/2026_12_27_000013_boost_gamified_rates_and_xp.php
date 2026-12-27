<?php

use App\Support\TimeHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = TimeHelper::nowUtc();

        // Naikkan suku bunga simulasi agar pertumbuhan harian terasa menarik untuk uang jajan anak.
        $rates = [
            'savings_default' => '0.360000', // 36% p.a. (~3% / bulan)
            'deposit_7d' => '0.540000',      // 54% p.a. (~1% / 7 hari)
            'deposit_14d' => '0.720000',     // 72% p.a. (~2,76% / 14 hari)
            'deposit_30d' => '0.960000',     // 96% p.a. (~8% / bulan)
            'deposit_60d' => '1.200000',     // 120% p.a. (~20% / 2 bulan)
        ];

        foreach ($rates as $code => $rate) {
            $product = DB::table('financial_products')
                ->whereNull('family_id')
                ->where('code', $code)
                ->first();

            if ($product === null) {
                continue;
            }

            DB::table('financial_products')
                ->where('id', $product->id)
                ->update(['annual_interest_rate' => $rate, 'updated_at' => $now]);

            DB::table('interest_rate_rules')
                ->where('financial_product_id', $product->id)
                ->whereNull('effective_until')
                ->update(['effective_until' => $now]);

            DB::table('interest_rate_rules')->insert([
                'financial_product_id' => $product->id,
                'annual_interest_rate' => $rate,
                'effective_from' => $now,
                'effective_until' => null,
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Sinkronkan rekening tabungan aktif ke tarif baru.
        DB::table('savings_accounts')
            ->where('status', 'active')
            ->update(['interest_rate' => '0.360000', 'updated_at' => $now]);

        // Naikkan hadiah XP agar menukar voucher 100 XP = VRp1.000 terasa cepat & menyenangkan.
        $xpUpdates = [
            'lesson_completed' => 25,
            'quiz_completed' => 50,
            'quiz_perfect_bonus' => 40,
            'simulation_completed' => 40,
            'quest_daily_completed' => 30,
            'quest_weekly_completed' => 100,
            'module_completed' => 75,
        ];
        foreach ($xpUpdates as $code => $xp) {
            DB::table('xp_rules')->where('code', $code)->update(['xp_amount' => $xp, 'updated_at' => $now]);
        }

        $questUpdates = [
            'daily_lesson_1' => ['xp_reward' => 30, 'vrp_reward' => 1500],
            'daily_save_1' => ['xp_reward' => 30, 'vrp_reward' => 2000],
            'weekly_quiz_1' => ['xp_reward' => 80, 'vrp_reward' => 5000],
            'weekly_save_2' => ['xp_reward' => 80, 'vrp_reward' => 5000],
            'special_first_deposit' => ['xp_reward' => 100, 'vrp_reward' => 10000],
            'special_first_module' => ['xp_reward' => 100, 'vrp_reward' => 5000],
        ];
        foreach ($questUpdates as $code => $vals) {
            DB::table('quests')->where('code', $code)->update([...$vals, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        // Sengaja tidak mengembalikan rate agar histori admin tetap aman.
    }
};
