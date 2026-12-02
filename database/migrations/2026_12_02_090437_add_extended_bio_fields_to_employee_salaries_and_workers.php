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
        Schema::table('employee_salaries', function (Blueprint $table) {
            if (!Schema::hasColumn('employee_salaries', 'employee_code')) {
                $table->string('employee_code', 50)->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('employee_salaries', 'designation')) {
                $table->string('designation', 100)->nullable()->after('employee_code');
            }
            if (!Schema::hasColumn('employee_salaries', 'dob')) {
                $table->date('dob')->nullable()->after('designation');
            }
            if (!Schema::hasColumn('employee_salaries', 'gender')) {
                $table->string('gender', 20)->nullable()->after('dob');
            }
            if (!Schema::hasColumn('employee_salaries', 'marital_status')) {
                $table->string('marital_status', 20)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('employee_salaries', 'religion')) {
                $table->string('religion', 60)->nullable()->after('marital_status');
            }
            if (!Schema::hasColumn('employee_salaries', 'blood_group')) {
                $table->string('blood_group', 15)->nullable()->after('religion');
            }
            if (!Schema::hasColumn('employee_salaries', 'address')) {
                $table->string('address', 500)->nullable()->after('bank_branch');
            }
        });

        Schema::table('workers', function (Blueprint $table) {
            if (!Schema::hasColumn('workers', 'employee_code')) {
                $table->string('employee_code', 50)->nullable()->after('name');
            }
            if (!Schema::hasColumn('workers', 'designation')) {
                $table->string('designation', 100)->nullable()->after('employee_code');
            }
            if (!Schema::hasColumn('workers', 'dob')) {
                $table->date('dob')->nullable()->after('designation');
            }
            if (!Schema::hasColumn('workers', 'gender')) {
                $table->string('gender', 20)->nullable()->after('dob');
            }
            if (!Schema::hasColumn('workers', 'marital_status')) {
                $table->string('marital_status', 20)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('workers', 'religion')) {
                $table->string('religion', 60)->nullable()->after('marital_status');
            }
            if (!Schema::hasColumn('workers', 'blood_group')) {
                $table->string('blood_group', 15)->nullable()->after('religion');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->dropColumn([
                'employee_code', 'designation', 'dob', 'gender',
                'marital_status', 'religion', 'blood_group', 'address',
            ]);
        });

        Schema::table('workers', function (Blueprint $table) {
            $table->dropColumn([
                'employee_code', 'designation', 'dob', 'gender',
                'marital_status', 'religion', 'blood_group',
            ]);
        });
    }
};
