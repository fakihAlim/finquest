<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_products', function (Blueprint $table) {
            $table->foreignId('family_id')
                ->nullable()
                ->after('id')
                ->constrained('families')
                ->restrictOnDelete();

            $table->index(['family_id', 'product_type', 'is_active'], 'fp_family_type_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('financial_products', function (Blueprint $table) {
            $table->dropIndex('fp_family_type_active_idx');
            $table->dropConstrainedForeignId('family_id');
        });
    }
};
