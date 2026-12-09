<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('quotation_items') && !Schema::hasColumn('quotation_items', 'tax_percent')) {
            Schema::table('quotation_items', function (Blueprint $table) {
                $table->decimal('tax_percent', 5, 2)->default(18.00)->after('unit_price');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('quotation_items') && Schema::hasColumn('quotation_items', 'tax_percent')) {
            Schema::table('quotation_items', function (Blueprint $table) {
                $table->dropColumn('tax_percent');
            });
        }
    }
};
