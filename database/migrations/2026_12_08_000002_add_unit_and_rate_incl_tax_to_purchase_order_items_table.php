<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_order_items')) {
            Schema::table('purchase_order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_order_items', 'unit')) {
                    $table->string('unit', 30)->default('Nos')->after('quantity_ordered');
                }
                if (!Schema::hasColumn('purchase_order_items', 'rate_incl_tax')) {
                    $table->decimal('rate_incl_tax', 12, 2)->nullable()->after('unit_cost');
                }
            });
        }

        if (Schema::hasTable('purchase_orders') && !Schema::hasColumn('purchase_orders', 'round_off')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->decimal('round_off', 8, 2)->default(0)->after('shipping_cost');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_order_items')) {
            Schema::table('purchase_order_items', function (Blueprint $table) {
                if (Schema::hasColumn('purchase_order_items', 'unit')) {
                    $table->dropColumn('unit');
                }
                if (Schema::hasColumn('purchase_order_items', 'rate_incl_tax')) {
                    $table->dropColumn('rate_incl_tax');
                }
            });
        }

        if (Schema::hasTable('purchase_orders') && Schema::hasColumn('purchase_orders', 'round_off')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->dropColumn('round_off');
            });
        }
    }
};
