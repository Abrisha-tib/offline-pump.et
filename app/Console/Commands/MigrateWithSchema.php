<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Support\Tenant;
use App\Models\Biller;

class MigrateWithSchema extends Command
{
    protected $signature = 'app:migrate-with-schema {--fresh : Drop all tables and re-run migrations} {--seed : Seed the database after migrations}';
    protected $description = 'Run migrations with schema context awareness for multi-tenancy';

    public function handle()
    {
        $this->info('Running schema-aware migrations...');

        if ($this->option('fresh')) {
            $this->warn('Fresh mode: Dropping all tables and schemas...');
            $this->dropAllTablesAndSchemas();
        }

        // Step 1: Run system migrations in public schema
        $this->runSystemMigrations();

        // Step 2: Get all billers (tenants)
        $billers = DB::table('billers')->get();

        if ($billers->isEmpty()) {
            $this->warn('No billers found. Skipping tenant migrations.');
            $this->info('Schema-aware migrations completed successfully.');
            
            if ($this->option('seed')) {
                $this->call('db:seed');
            }
            return 0;
        }

        // Step 3: Run tenant migrations for each tenant schema
        foreach ($billers as $biller) {
            $this->runTenantMigrations($biller);
        }

        $this->info('Schema-aware migrations completed successfully.');

        if ($this->option('seed')) {
            $this->call('db:seed');
        }

        return 0;
    }

    private function dropAllTablesAndSchemas()
    {
        $this->info('Dropping all tenant schemas...');
        
        // Get all tenant schemas (t_*)
        $schemas = DB::select("SELECT schema_name FROM information_schema.schemata WHERE schema_name LIKE 't_%'");
        
        foreach ($schemas as $schema) {
            $schemaName = $schema->schema_name;
            $this->line("  Dropping schema: {$schemaName}");
            DB::statement("DROP SCHEMA IF EXISTS {$schemaName} CASCADE");
        }

        $this->info('Dropping all tables in public schema...');
        
        // Get all tables in public schema
        $tables = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");
        
        foreach ($tables as $table) {
            $tableName = $table->tablename;
            $this->line("  Dropping table: {$tableName}");
            DB::statement("DROP TABLE IF EXISTS public.{$tableName} CASCADE");
        }
        
        $this->info('All tables and schemas dropped.');
    }

    private function runSystemMigrations()
    {
        $this->info('Running system migrations in public schema...');

        // Ensure we're in public schema
        DB::statement('SET search_path TO public');

        // Run system migrations using Laravel's migrate command
        $this->call('migrate', [
            '--force' => true,
            '--path' => 'database/migrations/system',
        ]);

        $this->info('System migrations completed.');
    }

    private function runTenantMigrations($biller)
    {
        // Decrypt biller_code if it's encrypted
        $billerCode = $this->decryptIfNeeded($biller->biller_code);
        $schema = Tenant::schemaForBillerCode($billerCode);
        $this->info("Running tenant migrations for {$biller->name} (schema: {$schema})...");

        // Ensure tenant schema exists
        if (! $this->schemaExists($schema)) {
            $this->createTenantSchema($schema);
        }

        // Switch to tenant schema
        DB::statement("SET search_path TO {$schema}");

        // Run tenant migrations using Laravel's migrate command
        $this->call('migrate', [
            '--force' => true,
            '--path' => 'database/migrations/tenant',
        ]);

        // Reset to public schema
        DB::statement('SET search_path TO public');

        $this->info("Tenant migrations completed for {$schema}.");
    }

    /**
     * Decrypt value if it's encrypted, otherwise return as-is.
     */
    private function decryptIfNeeded($value)
    {
        try {
            // Try to decrypt - if it fails, assume it's not encrypted
            return decrypt($value);
        } catch (\Exception $e) {
            // Not encrypted, return as-is
            return $value;
        }
    }

    private function schemaExists($schema)
    {
        return DB::selectOne(
            "SELECT 1 FROM information_schema.schemata WHERE schema_name = ?",
            [$schema]
        ) !== null;
    }

    private function createTenantSchema($schema)
    {
        $this->info("Creating tenant schema: {$schema}");
        DB::statement("CREATE SCHEMA IF NOT EXISTS {$schema}");
    }
}
