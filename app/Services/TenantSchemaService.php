<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\Tenant;

class TenantSchemaService
{
    /**
     * Create a new tenant schema and run all tenant migrations.
     *
     * @param string $billerCode
     * @return void
     */
    public function createTenantSchema(string $billerCode): void
    {
        $schema = Tenant::schemaForBillerCode($billerCode);
        
        // Create the schema if it doesn't exist
        if (! $this->schemaExists($schema)) {
            DB::statement("CREATE SCHEMA {$schema}");
        }
        
        // Switch to the tenant schema
        DB::statement("SET search_path TO {$schema}");
        
        // Run tenant migrations
        $this->runTenantMigrations();
        
        // Reset to public schema
        DB::statement('SET search_path TO public');
    }
    
    /**
     * Check if a schema exists.
     *
     * @param string $schema
     * @return bool
     */
    private function schemaExists(string $schema): bool
    {
        return DB::selectOne(
            "SELECT 1 FROM information_schema.schemata WHERE schema_name = ?",
            [$schema]
        ) !== null;
    }
    
    /**
     * Run tenant migrations in the current schema.
     *
     * @return void
     */
    private function runTenantMigrations(): void
    {
        // Use Laravel's migrate command to run tenant migrations
        \Artisan::call('migrate', [
            '--force' => true,
            '--path' => 'database/migrations/tenant',
        ]);
    }
    
    /**
     * Drop a tenant schema and all its objects.
     *
     * @param string $billerCode
     * @return void
     */
    public function dropTenantSchema(string $billerCode): void
    {
        $schema = Tenant::schemaForBillerCode($billerCode);
        
        if ($this->schemaExists($schema)) {
            DB::statement("DROP SCHEMA {$schema} CASCADE");
        }
    }
}
