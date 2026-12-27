<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_categories', function (Blueprint $table) {
            $table->foreignId('family_id')
                ->nullable()
                ->after('id')
                ->constrained('families')
                ->restrictOnDelete();
            $table->index(['family_id', 'is_published']);
        });

        Schema::table('learning_modules', function (Blueprint $table) {
            $table->foreignId('family_id')
                ->nullable()
                ->after('category_id')
                ->constrained('families')
                ->restrictOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->after('family_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->enum('public_status', ['global', 'private', 'pending', 'approved', 'rejected'])
                ->default('global')
                ->after('is_published');
            $table->timestamp('submitted_for_public_at')->nullable()->after('public_status');
            $table->foreignId('reviewed_by')
                ->nullable()
                ->after('submitted_for_public_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->string('review_note', 500)->nullable()->after('reviewed_at');

            $table->index(['family_id', 'public_status']);
            $table->index(['public_status', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::table('learning_modules', function (Blueprint $table) {
            $table->dropIndex(['family_id', 'public_status']);
            $table->dropIndex(['public_status', 'is_published']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('family_id');
            $table->dropColumn(['public_status', 'submitted_for_public_at', 'reviewed_at', 'review_note']);
        });

        Schema::table('learning_categories', function (Blueprint $table) {
            $table->dropIndex(['family_id', 'is_published']);
            $table->dropConstrainedForeignId('family_id');
        });
    }
};
