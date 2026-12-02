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
        Schema::table('workers', function (Blueprint $table) {
            if (!Schema::hasColumn('workers', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('workers', 'aadhaar_number')) {
                $table->string('aadhaar_number', 20)->nullable()->after('email');
            }
            if (!Schema::hasColumn('workers', 'pan_number')) {
                $table->string('pan_number', 20)->nullable()->after('aadhaar_number');
            }
            if (!Schema::hasColumn('workers', 'bank_name')) {
                $table->string('bank_name', 100)->nullable()->after('pan_number');
            }
            if (!Schema::hasColumn('workers', 'bank_account_number')) {
                $table->string('bank_account_number', 50)->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('workers', 'bank_ifsc')) {
                $table->string('bank_ifsc', 30)->nullable()->after('bank_account_number');
            }
            if (!Schema::hasColumn('workers', 'bank_branch')) {
                $table->string('bank_branch', 120)->nullable()->after('bank_ifsc');
            }
            if (!Schema::hasColumn('workers', 'upi_id')) {
                $table->string('upi_id', 100)->nullable()->after('bank_branch');
            }
            if (!Schema::hasColumn('workers', 'address')) {
                $table->string('address', 500)->nullable()->after('upi_id');
            }
            if (!Schema::hasColumn('workers', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('registration_status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('workers', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('workers', 'rejection_reason')) {
                $table->string('rejection_reason', 500)->nullable()->after('approved_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'email', 'aadhaar_number', 'pan_number',
                'bank_name', 'bank_account_number', 'bank_ifsc',
                'bank_branch', 'upi_id', 'address',
                'approved_at', 'rejection_reason',
            ]);
        });
    }
};
