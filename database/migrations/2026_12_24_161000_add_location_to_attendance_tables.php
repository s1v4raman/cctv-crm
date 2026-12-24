<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_attendances') && !Schema::hasColumn('employee_attendances', 'location')) {
            Schema::table('employee_attendances', function (Blueprint $table) {
                $table->string('location', 120)->nullable()->after('location_type');
            });
        }

        if (Schema::hasTable('project_worker_attendances') && !Schema::hasColumn('project_worker_attendances', 'location')) {
            Schema::table('project_worker_attendances', function (Blueprint $table) {
                $table->string('location', 120)->nullable()->after('attendance_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employee_attendances') && Schema::hasColumn('employee_attendances', 'location')) {
            Schema::table('employee_attendances', function (Blueprint $table) {
                $table->dropColumn('location');
            });
        }

        if (Schema::hasTable('project_worker_attendances') && Schema::hasColumn('project_worker_attendances', 'location')) {
            Schema::table('project_worker_attendances', function (Blueprint $table) {
                $table->dropColumn('location');
            });
        }
    }
};
