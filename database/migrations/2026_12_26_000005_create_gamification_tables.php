<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('label', 120);
            $table->unsignedInteger('xp_amount');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('level_thresholds', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('level')->unique();
            $table->unsignedBigInteger('min_xp')->unique();
            $table->string('title', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('xp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->string('source_type', 80);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->integer('amount');
            $table->string('reason', 255);
            $table->string('idempotency_key', 160)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['family_id', 'player_id']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('quests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('title', 120);
            $table->text('description');
            $table->enum('frequency', ['daily', 'weekly', 'special'])->index();
            $table->string('rule_type', 50)->index();
            $table->unsignedInteger('target_value')->default(1);
            $table->unsignedInteger('xp_reward')->default(0);
            $table->bigInteger('vrp_reward')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('player_quests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('quest_id')->constrained('quests')->restrictOnDelete();
            $table->string('period_key', 20);
            $table->unsignedInteger('progress_value')->default(0);
            $table->unsignedInteger('target_value')->default(1);
            $table->enum('status', ['active', 'completed', 'rewarded'])->default('active')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('rewarded_at')->nullable();
            $table->timestamps();

            $table->unique(['player_id', 'quest_id', 'period_key'], 'uniq_player_quest_period');
            $table->index(['family_id', 'player_id']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('title', 120);
            $table->text('description');
            $table->string('criteria_type', 50);
            $table->unsignedInteger('criteria_value')->default(1);
            $table->string('badge_color', 20)->default('#0F5C5C');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('player_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('achievement_id')->constrained('achievements')->restrictOnDelete();
            $table->timestamp('awarded_at');
            $table->timestamps();

            $table->unique(['player_id', 'achievement_id'], 'uniq_player_achievement');
            $table->index(['family_id', 'player_id']);
        });

        Schema::create('leaderboard_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 80);
            $table->text('description');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('leaderboard_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('leaderboard_category_id')->constrained('leaderboard_categories')->restrictOnDelete();
            $table->string('period_key', 20);
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->unique(['family_id', 'leaderboard_category_id', 'period_key'], 'uniq_family_cat_period_snapshot');
        });

        Schema::create('leaderboard_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leaderboard_snapshot_id')->constrained('leaderboard_snapshots')->restrictOnDelete();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->unsignedInteger('rank');
            $table->decimal('score_numeric', 18, 4)->default(0);
            $table->unsignedInteger('tie_breaker')->default(0);
            $table->string('display_value', 60);
            $table->timestamps();

            $table->unique(['leaderboard_snapshot_id', 'player_id'], 'uniq_snapshot_player_entry');
            $table->index(['family_id', 'leaderboard_snapshot_id', 'rank'], 'idx_lb_family_rank');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_entries');
        Schema::dropIfExists('leaderboard_snapshots');
        Schema::dropIfExists('leaderboard_categories');
        Schema::dropIfExists('player_achievements');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('player_quests');
        Schema::dropIfExists('quests');
        Schema::dropIfExists('xp_transactions');
        Schema::dropIfExists('level_thresholds');
        Schema::dropIfExists('xp_rules');
    }
};
