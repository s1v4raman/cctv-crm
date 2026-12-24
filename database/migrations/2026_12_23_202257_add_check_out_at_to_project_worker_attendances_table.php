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
        Schema::table('project_worker_attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('project_worker_attendances', 'check_out_at')) {
                $table->dateTime('check_out_at')->nullable()->after('check_in_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_worker_attendances', function (Blueprint $table) {
            if (Schema::hasColumn('project_worker_attendances', 'check_out_at')) {
                $table->dropColumn('check_out_at');
            }
        });
    }
};
