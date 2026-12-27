<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE deposits MODIFY status ENUM('active', 'matured', 'withdrawn_early', 'reversed') NOT NULL DEFAULT 'active'");
        }

        Schema::table('deposits', function (Blueprint $table) {
            $table->decimal('early_withdrawal_rate', 8, 6)->nullable()->after('annual_interest_rate');
            $table->timestamp('early_withdrawn_at')->nullable()->after('matured_at');
        });
    }

    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->dropColumn(['early_withdrawal_rate', 'early_withdrawn_at']);
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("UPDATE deposits SET status = 'matured' WHERE status = 'withdrawn_early'");
            DB::statement("ALTER TABLE deposits MODIFY status ENUM('active', 'matured', 'reversed') NOT NULL DEFAULT 'active'");
        }
    }
};
