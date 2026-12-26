<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('financial_transaction_id')->constrained('financial_transactions')->restrictOnDelete();
            $table->string('voucher_code', 24)->unique();
            $table->unsignedInteger('xp_spent');
            $table->bigInteger('vrp_amount');
            $table->string('idempotency_key', 120)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['family_id', 'player_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE xp_redemptions ADD CONSTRAINT chk_xp_redemptions_xp_valid CHECK (xp_spent >= 100 AND MOD(xp_spent, 100) = 0)');
            DB::statement('ALTER TABLE xp_redemptions ADD CONSTRAINT chk_xp_redemptions_vrp_positive CHECK (vrp_amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('xp_redemptions');
    }
};
