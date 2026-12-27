<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulated_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('financial_transaction_id')->unique()->constrained('financial_transactions')->restrictOnDelete();
            $table->enum('category', ['need', 'want']);
            $table->string('title', 120);
            $table->bigInteger('amount');
            $table->timestamp('spent_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['family_id', 'player_id', 'spent_at']);
        });

        Schema::table('player_profiles', function (Blueprint $table) {
            $table->string('equipped_frame_key', 40)->nullable()->after('avatar_key');
            $table->string('equipped_theme_key', 40)->nullable()->after('equipped_frame_key');
        });

        Schema::create('player_shop_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->string('item_key', 40);
            $table->enum('item_type', ['frame', 'theme']);
            $table->bigInteger('price_vrp');
            $table->foreignId('financial_transaction_id')->nullable()->constrained('financial_transactions')->restrictOnDelete();
            $table->timestamp('purchased_at');

            $table->unique(['player_id', 'item_key']);
            $table->index(['family_id', 'player_id']);
        });

        Schema::table('family_rewards', function (Blueprint $table) {
            $table->timestamp('requested_at')->nullable()->after('status');
        });

        Schema::create('player_daily_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->date('challenge_date');
            $table->string('scenario_key', 50);
            $table->string('selected_option', 10);
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('xp_awarded')->default(0);
            $table->timestamp('answered_at');

            $table->unique(['player_id', 'challenge_date']);
            $table->index(['family_id', 'challenge_date']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE simulated_expenses ADD CONSTRAINT chk_simulated_expenses_amount_positive CHECK (amount > 0)');
            DB::statement('ALTER TABLE player_shop_items ADD CONSTRAINT chk_player_shop_items_price_non_negative CHECK (price_vrp >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('player_daily_challenges');

        Schema::table('family_rewards', function (Blueprint $table) {
            $table->dropColumn('requested_at');
        });

        Schema::dropIfExists('player_shop_items');

        Schema::table('player_profiles', function (Blueprint $table) {
            $table->dropColumn(['equipped_frame_key', 'equipped_theme_key']);
        });

        Schema::dropIfExists('simulated_expenses');
    }
};
