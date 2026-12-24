<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_surveys', function (Blueprint $table) {
            if (!Schema::hasColumn('site_surveys', 'pvc_pipe_estimate')) {
                $table->decimal('pvc_pipe_estimate', 8, 2)->default(0)->after('cable_length_estimate');
            }
            if (!Schema::hasColumn('site_surveys', 'estimated_materials')) {
                $table->json('estimated_materials')->nullable()->after('pvc_pipe_estimate');
            }
            if (!Schema::hasColumn('site_surveys', 'required_stages')) {
                $table->json('required_stages')->nullable()->after('estimated_materials');
            }
        });
    }

    public function down(): void
    {
        Schema::table('site_surveys', function (Blueprint $table) {
            foreach (['pvc_pipe_estimate', 'estimated_materials', 'required_stages'] as $col) {
                if (Schema::hasColumn('site_surveys', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
