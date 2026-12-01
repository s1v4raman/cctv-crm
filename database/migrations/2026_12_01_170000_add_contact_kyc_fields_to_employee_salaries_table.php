<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_salaries')) {
            return;
        }

        Schema::table('employee_salaries', function (Blueprint $table) {
            if (!Schema::hasColumn('employee_salaries', 'mobile_number')) {
                $table->string('mobile_number', 30)->nullable()->after('upi_id');
            }
            if (!Schema::hasColumn('employee_salaries', 'email')) {
                $table->string('email')->nullable()->after('mobile_number');
            }
            if (!Schema::hasColumn('employee_salaries', 'aadhaar_number')) {
                $table->string('aadhaar_number', 20)->nullable()->after('email');
            }
            if (!Schema::hasColumn('employee_salaries', 'pan_number')) {
                $table->string('pan_number', 20)->nullable()->after('aadhaar_number');
            }
            if (!Schema::hasColumn('employee_salaries', 'bank_branch')) {
                $table->string('bank_branch', 120)->nullable()->after('bank_ifsc');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('employee_salaries')) {
            return;
        }

        Schema::table('employee_salaries', function (Blueprint $table) {
            foreach (['mobile_number', 'email', 'aadhaar_number', 'pan_number', 'bank_branch'] as $col) {
                if (Schema::hasColumn('employee_salaries', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
