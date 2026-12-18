<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE quotations DROP CONSTRAINT IF EXISTS quotations_status_check");
            DB::statement("ALTER TABLE quotations ADD CONSTRAINT quotations_status_check CHECK (status::text IN ('draft', 'pending_approval', 'approved', 'sent', 'accepted', 'rejected', 'expired', 'partially_paid', 'paid'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE quotations MODIFY COLUMN status ENUM('draft','pending_approval','approved','sent','accepted','rejected','expired','partially_paid','paid') DEFAULT 'draft'");
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE quotations DROP CONSTRAINT IF EXISTS quotations_status_check");
            DB::statement("ALTER TABLE quotations ADD CONSTRAINT quotations_status_check CHECK (status::text IN ('draft', 'pending_approval', 'approved', 'sent', 'accepted', 'rejected', 'expired'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE quotations MODIFY COLUMN status ENUM('draft','pending_approval','approved','sent','accepted','rejected','expired') DEFAULT 'draft'");
        }
    }
};
