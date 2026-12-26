<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->unique()->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('financial_account_id')->unique()->constrained('financial_accounts')->restrictOnDelete();
            $table->decimal('interest_rate', 8, 6)->default('0.030000');
            $table->timestamp('last_accrued_at');
            $table->decimal('fractional_interest_remainder', 20, 10)->default('0.0000000000');
            $table->bigInteger('cached_balance')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['family_id', 'status']);
        });

        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('player_id')->constrained('player_profiles')->restrictOnDelete();
            $table->foreignId('financial_account_id')->unique()->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('financial_product_id')->nullable()->constrained('financial_products')->restrictOnDelete();
            $table->bigInteger('principal_amount');
            $table->decimal('annual_interest_rate', 8, 6);
            $table->unsignedInteger('tenor_days');
            $table->timestamp('opened_at');
            $table->timestamp('maturity_at')->index();
            $table->bigInteger('projected_interest');
            $table->bigInteger('actual_interest')->nullable();
            $table->enum('status', ['active', 'matured', 'reversed'])->default('active')->index();
            $table->timestamp('matured_at')->nullable();
            $table->timestamps();

            $table->index(['family_id', 'player_id']);
            $table->index(['status', 'maturity_at']);
        });

        Schema::create('interest_accruals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('savings_account_id')->constrained('savings_accounts')->restrictOnDelete();
            $table->foreignId('financial_transaction_id')->nullable()->constrained('financial_transactions')->restrictOnDelete();
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->bigInteger('principal_amount');
            $table->decimal('annual_interest_rate', 8, 6);
            $table->decimal('raw_interest', 20, 10);
            $table->bigInteger('interest_amount');
            $table->decimal('remainder_after', 20, 10);
            $table->enum('status', ['posted', 'zero_capitalized'])->default('posted');
            $table->string('idempotency_key', 140)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['savings_account_id', 'period_end']);
            $table->index(['family_id', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE savings_accounts ADD CONSTRAINT chk_savings_balance_non_negative CHECK (cached_balance >= 0)');
            DB::statement('ALTER TABLE deposits ADD CONSTRAINT chk_deposits_principal_positive CHECK (principal_amount > 0)');
            DB::statement('ALTER TABLE deposits ADD CONSTRAINT chk_deposits_tenor_positive CHECK (tenor_days > 0)');
            DB::statement('ALTER TABLE interest_accruals ADD CONSTRAINT chk_accruals_principal_non_negative CHECK (principal_amount >= 0)');
            DB::statement('ALTER TABLE interest_accruals ADD CONSTRAINT chk_accruals_interest_non_negative CHECK (interest_amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('interest_accruals');
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('savings_accounts');
    }
};
