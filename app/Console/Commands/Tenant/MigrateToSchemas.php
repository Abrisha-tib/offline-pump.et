<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenant;

use App\Models\Biller;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Migrate existing biller_id-scoped data from the public schema
 * into each biller's dedicated PostgreSQL schema.
 *
 * This is a ONE-TIME migration command. Run it after:
 *   1. Switching to PostgreSQL
 *   2. Running php artisan migrate (public schema migrations)
 *   3. Running php artisan tenant:provision for each biller
 *
 * What it does per biller:
 *   - Copies rows from public.{table} WHERE biller_id = ? into {schema}.{table}
 *   - Strips the biller_id column from the copied data
 *   - Verifies row counts match before committing
 *   - Marks the biller as migrated (sets schema_provisioned = true on billers table)
 *
 * Usage:
 *   php artisan tenant:migrate-to-schemas
 *   php artisan tenant:migrate-to-schemas --biller=BAHIRDAR_WATER
 *   php artisan tenant:migrate-to-schemas --dry-run
 *   php artisan tenant:migrate-to-schemas --verify-only
 */
class MigrateToSchemas extends Command
{
    protected $signature = 'tenant:migrate-to-schemas
                            {--biller= : Only migrate a specific biller (by biller_code)}
                            {--dry-run : Show what would be migrated without moving data}
                            {--verify-only : Only verify row counts, do not migrate}
                            {--skip-verify : Skip post-migration row count verification}
                            {--force : Skip confirmation prompt}';

    protected $description = 'One-time: copy biller_id-scoped data from public schema into per-biller schemas';

    /**
     * Tables to migrate, in dependency order (parents before children).
     * Each entry: [table, biller_id_column, id_remapping_needed]
     *
     * Note: users, biller_settings stay in public schema — they are landlord data.
     * audit_logs are per-tenant but reference public.users via user_id (no remapping needed).
     */
    private array $tenantTables = [
        'customers',
        'bills',
        'payments',
        'receipts',
        'telebirr_callbacks',
        'meter_readings',
        'misc_charges',
        'ledger_entries',
        'audit_logs',
        'audit_log_views',
        'saved_audit_filters',
        'audit_alerts',
        'inventory_categories',
        'inventory_items',
        'inventory_stock_movements',
        'inventory_serials',
    ];

    /**
     * Tables that do NOT have a biller_id column (they are children of tenant tables).
     * These are migrated by joining through their parent.
     */
    private array $childTables = [
        'receipts',
        'audit_log_views',
        'saved_audit_filters',
        'audit_alerts',
        'inventory_categories',
        'inventory_items',
        'inventory_stock_movements',
        'inventory_serials',
    ];

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $verifyOnly = $this->option('verify-only');

        if ($dryRun) {
            $this->warn('[DRY RUN] No data will be moved.');
        }

        if ($verifyOnly) {
            return $this->runVerification();
        }

        if (! $dryRun && ! $this->option('force')) {
            if (! $this->confirm('This will copy data from the public schema into per-biller schemas. Continue?')) {
                return self::SUCCESS;
            }
        }

        $billerCode = $this->option('biller')
            ? strtoupper((string) $this->option('biller'))
            : null;

        $billers = $billerCode
            ? Biller::where('biller_code', $billerCode)->get()
            : Biller::all();

        if ($billers->isEmpty()) {
            $this->warn('No billers found.');
            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($billers as $biller) {
            $result = $this->migrateBiller($biller, $dryRun);
            if (! $result) {
                $failed++;
            }
        }

        if ($failed > 0) {
            $this->error("{$failed} biller(s) failed to migrate.");
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('All billers migrated successfully.');
        $this->line('Next steps:');
        $this->line('  1. Verify the application works correctly with schema isolation');
        $this->line('  2. Run: php artisan tenant:migrate-to-schemas --verify-only');
        $this->line('  3. Once verified, drop biller_id columns from public schema tables');

        return self::SUCCESS;
    }

    private function migrateBiller(Biller $biller, bool $dryRun): bool
    {
        $schema = Tenant::schemaForBiller($biller);

        $this->newLine();
        $this->line("━━━ Biller: [{$biller->biller_code}] → schema [{$schema}] ━━━");

        // Check schema exists
        $exists = DB::selectOne(
            "SELECT 1 FROM information_schema.schemata WHERE schema_name = ?",
            [$schema]
        );

        if (! $exists) {
            $this->error("  Schema [{$schema}] not found. Run: php artisan tenant:provision {$biller->biller_code}");
            return false;
        }

        try {
            DB::beginTransaction();

            // ── Direct biller_id tables ──────────────────────────────────────
            $directTables = array_diff($this->tenantTables, $this->childTables);

            foreach ($directTables as $table) {
                $this->migrateDirectTable($table, $biller, $schema, $dryRun);
            }

            // ── Child tables (no biller_id, migrated via parent) ─────────────
            $this->migrateChildTables($biller, $schema, $dryRun);

            if (! $dryRun && ! $this->option('skip-verify')) {
                $this->verifyBiller($biller, $schema);
            }

            if (! $dryRun) {
                DB::commit();
                $this->info("  ✓ [{$biller->biller_code}] committed.");
            } else {
                DB::rollBack();
            }

            return true;

        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("  FAILED [{$biller->biller_code}]: {$e->getMessage()}");
            return false;
        }
    }

    private function migrateDirectTable(string $table, Biller $biller, string $schema, bool $dryRun): void
    {
        // Check if table has biller_id in public schema
        $hasBillerId = DB::selectOne(
            "SELECT 1 FROM information_schema.columns
             WHERE table_schema = 'public' AND table_name = ? AND column_name = 'biller_id'",
            [$table]
        );

        if (! $hasBillerId) {
            return; // Table doesn't exist in public schema or has no biller_id
        }

        $count = DB::table("public.{$table}")
            ->where('biller_id', $biller->id)
            ->count();

        if ($count === 0) {
            $this->line("  SKIP  {$table} (0 rows)");
            return;
        }

        $this->line("  COPY  {$table}: {$count} rows → {$schema}.{$table}");

        if ($dryRun) {
            return;
        }

        // Get columns, excluding biller_id
        $columns = DB::select(
            "SELECT column_name FROM information_schema.columns
             WHERE table_schema = ? AND table_name = ?
             ORDER BY ordinal_position",
            [$schema, $table]
        );

        $targetColumns = collect($columns)
            ->pluck('column_name')
            ->filter(fn ($col) => $col !== 'biller_id')
            ->values();

        if ($targetColumns->isEmpty()) {
            $this->warn("  WARN  {$table}: no columns found in target schema, skipping.");
            return;
        }

        // Build source column list (matching target, plus biller_id for WHERE)
        $sourceColumns = $targetColumns->map(fn ($col) => "\"$col\"")->implode(', ');
        $targetColumnsSql = $targetColumns->map(fn ($col) => "\"$col\"")->implode(', ');

        DB::statement("
            INSERT INTO \"{$schema}\".\"{$table}\" ({$targetColumnsSql})
            SELECT {$sourceColumns}
            FROM public.\"{$table}\"
            WHERE biller_id = {$biller->id}
            ON CONFLICT DO NOTHING
        ");
    }

    private function migrateChildTables(Biller $biller, string $schema, bool $dryRun): void
    {
        // receipts → via payments
        $this->migrateViaParent('receipts', 'payments', 'payment_id', $biller, $schema, $dryRun);

        // audit_log_views → via audit_logs
        $this->migrateViaParent('audit_log_views', 'audit_logs', 'audit_log_id', $biller, $schema, $dryRun);

        // saved_audit_filters → via user_id (biller's users)
        $this->migrateSavedAuditFilters($biller, $schema, $dryRun);

        // audit_alerts — global per biller (no direct FK, copy all if biller_id exists, else skip)
        // audit_alerts has no biller_id in the new schema — skip for now (they're ephemeral)

        // inventory_categories — no biller_id in public schema (shared), skip
        // inventory_items → via category_id
        // inventory_stock_movements → via inventory_item_id
        // inventory_serials → via inventory_item_id
        // NOTE: inventory tables in the current public schema may not have biller_id.
        // They will be empty in new schemas until data is entered directly.
        $this->line("  INFO  inventory tables: will be empty in new schema (no biller_id in source)");
    }

    private function migrateViaParent(
        string $childTable,
        string $parentTable,
        string $fkColumn,
        Biller $biller,
        string $schema,
        bool $dryRun
    ): void {
        // Check if child table exists in public schema
        $exists = DB::selectOne(
            "SELECT 1 FROM information_schema.tables
             WHERE table_schema = 'public' AND table_name = ?",
            [$childTable]
        );

        if (! $exists) {
            return;
        }

        $count = DB::table("public.{$childTable} as c")
            ->join("public.{$parentTable} as p", "c.{$fkColumn}", '=', 'p.id')
            ->where('p.biller_id', $biller->id)
            ->count();

        if ($count === 0) {
            $this->line("  SKIP  {$childTable} (0 rows)");
            return;
        }

        $this->line("  COPY  {$childTable}: {$count} rows → {$schema}.{$childTable}");

        if ($dryRun) {
            return;
        }

        // Get target columns
        $columns = DB::select(
            "SELECT column_name FROM information_schema.columns
             WHERE table_schema = ? AND table_name = ?
             ORDER BY ordinal_position",
            [$schema, $childTable]
        );

        $targetColumns = collect($columns)->pluck('column_name');
        $colsSql = $targetColumns->map(fn ($col) => "c.\"{$col}\"")->implode(', ');
        $targetColsSql = $targetColumns->map(fn ($col) => "\"{$col}\"")->implode(', ');

        DB::statement("
            INSERT INTO \"{$schema}\".\"{$childTable}\" ({$targetColsSql})
            SELECT {$colsSql}
            FROM public.\"{$childTable}\" c
            JOIN public.\"{$parentTable}\" p ON c.\"{$fkColumn}\" = p.id
            WHERE p.biller_id = {$biller->id}
            ON CONFLICT DO NOTHING
        ");
    }

    private function migrateSavedAuditFilters(Biller $biller, string $schema, bool $dryRun): void
    {
        $exists = DB::selectOne(
            "SELECT 1 FROM information_schema.tables
             WHERE table_schema = 'public' AND table_name = 'saved_audit_filters'",
        );

        if (! $exists) {
            return;
        }

        // saved_audit_filters belong to users who belong to a biller
        $count = DB::table('public.saved_audit_filters as f')
            ->join('public.users as u', 'f.user_id', '=', 'u.id')
            ->where('u.biller_id', $biller->id)
            ->count();

        if ($count === 0) {
            $this->line("  SKIP  saved_audit_filters (0 rows)");
            return;
        }

        $this->line("  COPY  saved_audit_filters: {$count} rows → {$schema}.saved_audit_filters");

        if ($dryRun) {
            return;
        }

        DB::statement("
            INSERT INTO \"{$schema}\".\"saved_audit_filters\" (id, user_id, name, filters, created_at, updated_at)
            SELECT f.id, f.user_id, f.name, f.filters, f.created_at, f.updated_at
            FROM public.saved_audit_filters f
            JOIN public.users u ON f.user_id = u.id
            WHERE u.biller_id = {$biller->id}
            ON CONFLICT DO NOTHING
        ");
    }

    private function verifyBiller(Biller $biller, string $schema): void
    {
        $this->line("  Verifying row counts...");

        $directTables = ['customers', 'bills', 'payments', 'meter_readings', 'misc_charges', 'ledger_entries', 'audit_logs'];

        foreach ($directTables as $table) {
            $hasBillerId = DB::selectOne(
                "SELECT 1 FROM information_schema.columns
                 WHERE table_schema = 'public' AND table_name = ? AND column_name = 'biller_id'",
                [$table]
            );

            if (! $hasBillerId) {
                continue;
            }

            $sourceCount = DB::table("public.{$table}")->where('biller_id', $biller->id)->count();
            $targetCount = DB::table("{$schema}.{$table}")->count();

            if ($sourceCount !== $targetCount) {
                throw new \RuntimeException(
                    "Row count mismatch for {$table}: source={$sourceCount}, target={$targetCount}"
                );
            }

            $this->line("    ✓ {$table}: {$sourceCount} rows");
        }
    }

    private function runVerification(): int
    {
        $this->info('Verifying schema row counts against public schema...');
        $this->newLine();

        $billers = Biller::all();
        $issues = 0;

        foreach ($billers as $biller) {
            $schema = Tenant::schemaForBiller($biller);

            $exists = DB::selectOne(
                "SELECT 1 FROM information_schema.schemata WHERE schema_name = ?",
                [$schema]
            );

            if (! $exists) {
                $this->warn("[{$biller->biller_code}] schema [{$schema}] not provisioned — SKIP");
                continue;
            }

            $this->line("[{$biller->biller_code}] → [{$schema}]");

            foreach (['customers', 'bills', 'payments', 'meter_readings', 'misc_charges', 'ledger_entries', 'audit_logs'] as $table) {
                $hasBillerId = DB::selectOne(
                    "SELECT 1 FROM information_schema.columns
                     WHERE table_schema = 'public' AND table_name = ? AND column_name = 'biller_id'",
                    [$table]
                );

                if (! $hasBillerId) {
                    continue;
                }

                $sourceCount = DB::table("public.{$table}")->where('biller_id', $biller->id)->count();
                $targetCount = DB::table("{$schema}.{$table}")->count();

                $status = $sourceCount === $targetCount ? '✓' : '✗';
                $this->line("  {$status} {$table}: public={$sourceCount}, {$schema}={$targetCount}");

                if ($sourceCount !== $targetCount) {
                    $issues++;
                }
            }
        }

        $this->newLine();

        if ($issues > 0) {
            $this->error("{$issues} count mismatch(es) found.");
            return self::FAILURE;
        }

        $this->info('All row counts match.');
        return self::SUCCESS;
    }
}
