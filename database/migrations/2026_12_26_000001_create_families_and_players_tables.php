<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('family_code', 12)->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        Schema::create('family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('role', ['parent', 'child']);
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamp('joined_at');
            $table->timestamps();

            $table->unique(['family_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('player_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('login_username', 50);
            $table->string('display_name', 80);
            $table->string('avatar_key', 60)->default('penjelajah_1');
            $table->date('date_of_birth')->nullable();
            $table->unsignedBigInteger('total_xp')->default(0);
            $table->unsignedInteger('current_level')->default(1);
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();

            $table->unique(['family_id', 'login_username']);
            $table->index(['family_id', 'status']);
        });

        Schema::create('user_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->nullable()->constrained('families')->restrictOnDelete();
            $table->foreignId('parent_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('child_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('consent_type', 50);
            $table->string('policy_version', 20);
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['family_id', 'consent_type']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('family_id')->nullable()->index();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->nullable()->constrained('families')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 80);
            $table->string('title', 150);
            $table->text('body');
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
            $table->index(['family_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('user_consents');
        Schema::dropIfExists('player_profiles');
        Schema::dropIfExists('family_members');
        Schema::dropIfExists('families');
    }
};
