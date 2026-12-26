<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->string('title', 120);
            $table->bigInteger('target_amount');
            $table->enum('status', ['active', 'completed'])->default('active')->index();
            $table->timestamps();

            $table->index(['family_id', 'player_id']);
        });

        Schema::create('family_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->enum('target_type', ['savings_balance', 'total_xp', 'lessons_completed']);
            $table->unsignedBigInteger('target_value');
            $table->enum('status', ['active', 'fulfilled'])->default('active')->index();
            $table->timestamp('fulfilled_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['family_id', 'player_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE savings_goals ADD CONSTRAINT chk_savings_goals_target_positive CHECK (target_amount > 0)');
            DB::statement('ALTER TABLE family_rewards ADD CONSTRAINT chk_family_rewards_target_positive CHECK (target_value > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('family_rewards');
        Schema::dropIfExists('savings_goals');
    }
};
