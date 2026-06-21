<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that should only exist in tenant schemas, not public schema.
     * These are tenant-specific data that was incorrectly created in public schema.
     */
    private array $tenantTables = [
        'customers',
        'bills',
        'payments',
        'meter_readings',
        'inventory_categories',
        'inventory_items',
        'inventory_serials',
        'inventory_stock_movements',
        'ledger_entries',
        'misc_charges',
        'telebirr_callbacks',
        'receipts',
        'audit_logs',
        'audit_alerts',
        'audit_alert_logs',
        'audit_log_views',
        'saved_audit_filters',
        'journal_entries',
    ];

    /**
     * Run the migrations.
     * Removes duplicate tenant tables from public schema to ensure proper schema isolation.
     * Uses CASCADE to handle foreign key dependencies between tables.
     */
    public function up(): void
    {
        foreach ($this->tenantTables as $table) {
            DB::statement("DROP TABLE IF EXISTS public.{$table} CASCADE");
        }
    }

    /**
     * Reverse the migrations.
     * This migration cannot be easily reversed as it removes duplicate data.
     * In production, tenant schemas should have the correct data.
     */
    public function down(): void
    {
        // Cannot safely reverse - data would need to be restored from tenant schemas
        // This is a destructive migration that should be carefully reviewed before rollback
    }
};
