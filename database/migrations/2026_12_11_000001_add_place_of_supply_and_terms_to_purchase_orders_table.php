<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchase_orders')) {
            return;
        }

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'place_of_supply')) {
                $table->string('place_of_supply', 120)->nullable()->after('due_date');
            }
            if (!Schema::hasColumn('purchase_orders', 'terms_and_conditions')) {
                $table->text('terms_and_conditions')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('purchase_orders')) {
            return;
        }

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_orders', 'place_of_supply')) {
                $table->dropColumn('place_of_supply');
            }
            if (Schema::hasColumn('purchase_orders', 'terms_and_conditions')) {
                $table->dropColumn('terms_and_conditions');
            }
        });
    }
};
