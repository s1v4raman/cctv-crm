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
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->string('item_name', 255)->nullable()->after('product_id');
            $table->string('sku', 100)->nullable()->after('item_name');
            $table->string('hsn_code', 20)->nullable()->after('sku');
            $table->string('unit', 30)->nullable()->after('hsn_code');
            $table->decimal('tax_rate', 5, 2)->nullable()->after('unit_cost');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->dropColumn(['item_name', 'sku', 'hsn_code', 'unit', 'tax_rate']);
        });
    }
};
