<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function ensureUniqueIndex(string $table, string $column, string $indexName): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            $exists = DB::selectOne("
                SELECT 1
                FROM pg_indexes
                WHERE schemaname = current_schema()
                  AND tablename = ?
                  AND (indexname = ? OR indexdef ILIKE ?)
                LIMIT 1
            ", [$table, $indexName, "%UNIQUE%({$column})%"]);

            if (!$exists) {
                DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS {$indexName} ON {$table} ({$column}) WHERE {$column} IS NOT NULL");
            }
            return;
        }

        try {
            Schema::table($table, function ($t) use ($column, $indexName) {
                $t->unique($column, $indexName);
            });
        } catch (\Throwable $ignored) {
        }
    }

    public function up(): void
    {
        $this->ensureUniqueIndex('quotations', 'quotation_no', 'uq_quotations_quotation_no');
        $this->ensureUniqueIndex('quotations', 'challan_no', 'uq_quotations_challan_no');
        $this->ensureUniqueIndex('quotations', 'invoice_no', 'uq_quotations_invoice_no');
        $this->ensureUniqueIndex('purchase_orders', 'po_number', 'uq_purchase_orders_po_number');
        $this->ensureUniqueIndex('goods_receipts', 'grn_number', 'uq_goods_receipts_grn_number');
        $this->ensureUniqueIndex('payments', 'receipt_no', 'uq_payments_receipt_no');
        $this->ensureUniqueIndex('projects', 'project_code', 'uq_projects_project_code');
        $this->ensureUniqueIndex('vendor_payments', 'payment_reference', 'uq_vendor_payments_payment_reference');
    }

    public function down(): void
    {
        // Unique constraints remain enforced to protect data integrity.
    }
};
