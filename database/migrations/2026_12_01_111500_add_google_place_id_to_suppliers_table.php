<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            if (!Schema::hasColumn('suppliers', 'google_place_id')) {
                $table->string('google_place_id', 191)->nullable()->index()->after('name_key');
            }
            if (!Schema::hasColumn('suppliers', 'website')) {
                $table->string('website', 255)->nullable()->after('email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            if (Schema::hasColumn('suppliers', 'google_place_id')) {
                $table->dropIndex(['google_place_id']);
                $table->dropColumn('google_place_id');
            }
            if (Schema::hasColumn('suppliers', 'website')) {
                $table->dropColumn('website');
            }
        });
    }
};
