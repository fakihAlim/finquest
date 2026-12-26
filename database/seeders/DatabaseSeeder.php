<?php

namespace Database\Seeders;

use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\PlatformRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            FinancialFoundationSeeder::class,
            LearningContentSeeder::class,
            GamificationSeeder::class,
        ]);

        if (! app()->environment('production')) {
            User::query()->firstOrCreate(
                ['email' => 'admin@finquest.local'],
                [
                    'name' => 'Platform Admin',
                    'password' => 'AdminFinQuest!2026',
                    'platform_role' => PlatformRole::Admin,
                    'status' => AccountStatus::Active,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
