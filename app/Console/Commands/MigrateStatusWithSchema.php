<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use App\Support\Tenant;
use App\Models\Biller;

class MigrateStatusWithSchema extends Command
{
    protected $signature = 'app:migrate-status-with-schema {--biller= : Check status for specific biller code}';
    protected $description = 'Check migration status for tenant schemas';

    public function handle()
    {
        $this->info('Checking migration status...');

        // Step 1: Check public schema (system migrations)
        $this->checkPublicSchemaStatus();

        // Step 2: Check tenant schemas
        $this->info("\n" . str_repeat('-', 60));
        $this->info('Checking tenant schemas...');

        if ($billerCode = $this->option('biller')) {
            $billers = Biller::where('biller_code', $billerCode)->get();
            
            if ($billers->isEmpty()) {
                $this->error("Biller with code '{$billerCode}' not found.");
                return 1;
            }
        } else {
            $billers = Biller::all();
        }

        if ($billers->isEmpty()) {
            $this->warn('No billers found.');
            return 0;
        }

        foreach ($billers as $biller) {
            $this->checkTenantStatus($biller);
        }

        $this->info("\n" . str_repeat('-', 60));
        $this->info('Migration status check completed.');
        return 0;
    }

    private function checkPublicSchemaStatus()
    {
        $this->info("\n--- Status for Public Schema (System Migrations) ---");
        
        // Ensure we're in public schema
        DB::statement('SET search_path TO public');
        
        // Check status for system migrations
        Artisan::call('migrate:status', [
            '--path' => 'database/migrations/system'
        ]);
        
        $this->line(Artisan::output());
    }

    private function checkTenantStatus($biller)
    {
        // Decrypt biller_code if it's encrypted
        $billerCode = $this->decryptIfNeeded($biller->biller_code);
        $schema = Tenant::schemaForBillerCode($billerCode);
        
        $this->info("\n--- Status for Schema: {$schema} (Biller: {$biller->name}) ---");
        
        // Ensure tenant schema exists
        if (!$this->schemaExists($schema)) {
            $this->warn("Schema {$schema} does not exist. Skipping.");
            return;
        }

        // Set the path to the tenant schema
        DB::statement("SET search_path TO {$schema}");
        
        // Check status specifically for this schema
        Artisan::call('migrate:status', [
            '--path' => 'database/migrations/tenant'
        ]);
        
        $this->line(Artisan::output());
        
        // Reset to public schema
        DB::statement('SET search_path TO public');
    }

    /**
     * Decrypt value if it's encrypted, otherwise return as-is.
     */
    private function decryptIfNeeded($value)
    {
        try {
            return decrypt($value);
        } catch (\Exception $e) {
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
}
