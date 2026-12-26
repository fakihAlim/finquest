<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->nullable()->constrained('families')->restrictOnDelete();
            $table->string('owner_type', 40);
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->string('account_code', 100)->unique();
            $table->string('account_name', 120);
            $table->enum('account_type', ['asset', 'liability', 'equity', 'income', 'expense']);
            $table->enum('normal_balance', ['debit', 'credit']);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['family_id', 'account_type']);
            $table->index(['owner_type', 'owner_id']);
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->unique()->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('financial_account_id')->unique()->constrained('financial_accounts')->restrictOnDelete();
            $table->bigInteger('cached_balance')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['family_id', 'status']);
        });

        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->string('transaction_number', 40)->unique();
            $table->string('transaction_type', 50)->index();
            $table->string('source_type', 60)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('description', 255);
            $table->enum('status', ['posted', 'reversed'])->default('posted')->index();
            $table->string('idempotency_key', 140)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();

            $table->index(['family_id', 'occurred_at']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_transaction_id')->constrained('financial_transactions')->restrictOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->enum('entry_type', ['debit', 'credit']);
            $table->bigInteger('amount');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['financial_transaction_id', 'entry_type']);
            $table->index(['financial_account_id', 'entry_type']);
        });

        Schema::create('transaction_reversals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('original_transaction_id')->unique()->constrained('financial_transactions')->restrictOnDelete();
            $table->foreignId('reversal_transaction_id')->unique()->constrained('financial_transactions')->restrictOnDelete();
            $table->string('reason', 255);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['family_id', 'created_at']);
        });

        Schema::create('allowance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->bigInteger('amount');
            $table->enum('frequency', ['weekly', 'monthly']);
            $table->unsignedTinyInteger('weekday')->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->string('description', 255)->nullable();
            $table->date('starts_at');
            $table->date('ends_at')->nullable();
            $table->timestamp('next_run_at')->nullable()->index();
            $table->enum('status', ['active', 'paused', 'completed'])->default('active')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['family_id', 'status']);
            $table->index(['player_id', 'status']);
        });

        Schema::create('allowance_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('allowance_schedule_id')->nullable()->constrained('allowance_schedules')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('financial_transaction_id')->unique()->constrained('financial_transactions')->restrictOnDelete();
            $table->date('scheduled_for')->nullable();
            $table->bigInteger('amount');
            $table->enum('status', ['paid', 'reversed'])->default('paid');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['allowance_schedule_id', 'scheduled_for'], 'uniq_allowance_schedule_period');
            $table->index(['family_id', 'player_id']);
        });

        Schema::create('financial_products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->enum('product_type', ['wallet', 'savings', 'deposit']);
            $table->decimal('annual_interest_rate', 8, 6)->default(0);
            $table->unsignedInteger('tenor_days')->nullable();
            $table->bigInteger('min_amount')->default(1000);
            $table->bigInteger('max_amount')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('interest_rate_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_product_id')->constrained('financial_products')->restrictOnDelete();
            $table->decimal('annual_interest_rate', 8, 6);
            $table->timestamp('effective_from');
            $table->timestamp('effective_until')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['financial_product_id', 'effective_from']);
        });

        Schema::create('family_economic_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->unique()->constrained('families')->restrictOnDelete();
            $table->bigInteger('max_manual_allowance')->default(1000000);
            $table->bigInteger('max_scheduled_allowance')->default(1000000);
            $table->boolean('allow_child_deposits')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT chk_wallets_balance_non_negative CHECK (cached_balance >= 0)');
            DB::statement('ALTER TABLE journal_entries ADD CONSTRAINT chk_journal_entries_amount_positive CHECK (amount > 0)');
            DB::statement('ALTER TABLE allowance_schedules ADD CONSTRAINT chk_allowance_schedules_amount_positive CHECK (amount > 0)');
            DB::statement('ALTER TABLE allowance_payments ADD CONSTRAINT chk_allowance_payments_amount_positive CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('family_economic_settings');
        Schema::dropIfExists('interest_rate_rules');
        Schema::dropIfExists('financial_products');
        Schema::dropIfExists('allowance_payments');
        Schema::dropIfExists('allowance_schedules');
        Schema::dropIfExists('transaction_reversals');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('financial_accounts');
    }
};
