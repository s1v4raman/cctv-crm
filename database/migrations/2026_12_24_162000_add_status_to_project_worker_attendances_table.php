<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_worker_attendances') && !Schema::hasColumn('project_worker_attendances', 'status')) {
            Schema::table('project_worker_attendances', function (Blueprint $table) {
                $table->string('status', 30)->default('present')->after('attendance_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('project_worker_attendances') && Schema::hasColumn('project_worker_attendances', 'status')) {
            Schema::table('project_worker_attendances', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
