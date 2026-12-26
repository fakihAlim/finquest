<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_categories', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('icon_key', 40)->default('book');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('learning_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('learning_categories')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('slug', 160)->unique();
            $table->text('summary')->nullable();
            $table->enum('difficulty', ['pemula', 'menengah', 'lanjut'])->default('pemula');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();

            $table->index(['category_id', 'sort_order']);
        });

        Schema::create('learning_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('learning_modules')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('slug', 160);
            $table->enum('content_type', ['article', 'illustrated', 'interactive'])->default('article');
            $table->longText('body');
            $table->string('media_path', 255)->nullable();
            $table->unsignedTinyInteger('estimated_minutes')->default(5);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();

            $table->unique(['module_id', 'slug']);
            $table->index(['module_id', 'sort_order']);
        });

        Schema::create('learning_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('lesson_id')->constrained('learning_lessons')->restrictOnDelete();
            $table->enum('status', ['in_progress', 'completed'])->default('completed');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['player_id', 'lesson_id']);
            $table->index(['family_id', 'player_id']);
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('learning_modules')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('pass_score')->default(70);
            $table->unsignedTinyInteger('max_attempts')->nullable()->default(5);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->restrictOnDelete();
            $table->text('question_text');
            $table->json('options');
            $table->string('correct_option', 10);
            $table->text('explanation')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['quiz_id', 'sort_order']);
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('quiz_id')->constrained('quizzes')->restrictOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->unsignedTinyInteger('score');
            $table->unsignedInteger('correct_count');
            $table->unsignedInteger('total_questions');
            $table->boolean('is_passed')->default(false);
            $table->boolean('is_perfect')->default(false);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['family_id', 'player_id']);
            $table->index(['player_id', 'quiz_id']);
        });

        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained('quiz_attempts')->restrictOnDelete();
            $table->foreignId('quiz_question_id')->constrained('quiz_questions')->restrictOnDelete();
            $table->string('selected_option', 10);
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            $table->unique(['quiz_attempt_id', 'quiz_question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('learning_progress');
        Schema::dropIfExists('learning_lessons');
        Schema::dropIfExists('learning_modules');
        Schema::dropIfExists('learning_categories');
    }
};
