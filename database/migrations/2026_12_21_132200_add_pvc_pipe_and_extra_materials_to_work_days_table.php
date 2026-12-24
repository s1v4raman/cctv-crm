<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_days', function (Blueprint $table) {
            if (!Schema::hasColumn('work_days', 'total_pvc_pipe_used')) {
                $table->decimal('total_pvc_pipe_used', 8, 2)->default(0)->after('total_cabling_metres');
            }
            if (!Schema::hasColumn('work_days', 'extra_materials')) {
                $table->json('extra_materials')->nullable()->after('total_cameras_installed');
            }
            if (!Schema::hasColumn('work_days', 'work_stages')) {
                $table->json('work_stages')->nullable()->after('extra_materials');
            }
        });
    }

    public function down(): void
    {
        Schema::table('work_days', function (Blueprint $table) {
            foreach (['total_pvc_pipe_used', 'extra_materials', 'work_stages'] as $col) {
                if (Schema::hasColumn('work_days', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
