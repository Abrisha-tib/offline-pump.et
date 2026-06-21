<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenant;

use App\Models\Biller;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Provision a new tenant schema for a biller.
 *
 * This command:
 *   1. Resolves the biller by biller_code
 *   2. Creates the PostgreSQL schema (e.g. t_bahirdar_water)
 *   3. Runs all migrations in database/migrations/tenant/ against that schema
 *
 * Usage:
 *   php artisan tenant:provision BAHIRDAR_WATER
 *   php artisan tenant:provision BAHIRDAR_WATER --fresh   (drop + recreate)
 */
class ProvisionTenant extends Command
{
    protected $signature = 'tenant:provision
                            {biller_code : The biller_code of the biller to provision}
                            {--fresh : Drop the schema first if it exists}';

    protected $description = 'Create and migrate a PostgreSQL schema for a biller';

    public function handle(): int
    {
        $billerCode = strtoupper((string) $this->argument('biller_code'));

        $biller = Biller::where('biller_code', $billerCode)->first();

        if (! $biller) {
            $this->error("Biller not found: {$billerCode}");
            return self::FAILURE;
        }

        $schema = Tenant::schemaForBiller($biller);

        $this->info("Provisioning schema [{$schema}] for biller [{$biller->name}]...");

        if ($this->option('fresh')) {
            $this->warn("Dropping schema [{$schema}] (--fresh)...");
            DB::statement("DROP SCHEMA IF EXISTS \"{$schema}\" CASCADE");
        }

        // Create the schema if it doesn't exist
        DB::statement("CREATE SCHEMA IF NOT EXISTS \"{$schema}\"");
        $this->line("  ✓ Schema [{$schema}] created.");

        // Switch search_path to the new schema and run tenant migrations
        Tenant::set($biller);

        $this->call('migrate', [
            '--path' => 'database/migrations/tenant',
            '--realpath' => false,
            '--force' => true,
        ]);

        Tenant::set(null);

        $this->info("Tenant [{$billerCode}] provisioned successfully.");

        return self::SUCCESS;
    }
}
