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
            if (!Schema::hasColumn('employee_salaries', 'bio_approval_status')) {
                $table->string('bio_approval_status', 20)->default('approved')->after('notes');
            }
            if (!Schema::hasColumn('employee_salaries', 'submitted_by')) {
                $table->foreignId('submitted_by')->nullable()->after('bio_approval_status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('employee_salaries', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('submitted_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('employee_salaries', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('employee_salaries', 'rejection_reason')) {
                $table->string('rejection_reason', 500)->nullable()->after('approved_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn(['bio_approval_status', 'approved_at', 'rejection_reason']);
        });
    }
};
