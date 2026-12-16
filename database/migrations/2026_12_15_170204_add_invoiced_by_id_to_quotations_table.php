<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            if (!Schema::hasColumn('quotations', 'invoiced_by_id')) {
                $table->unsignedBigInteger('invoiced_by_id')->nullable()->after('doc_type')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            if (Schema::hasColumn('quotations', 'invoiced_by_id')) {
                $table->dropColumn('invoiced_by_id');
            }
        });
    }
};
