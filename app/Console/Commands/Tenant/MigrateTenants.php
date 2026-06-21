<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenant;

use App\Models\Biller;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Run tenant migrations across all provisioned biller schemas.
 *
 * Use this after adding new tenant migrations to keep all schemas in sync.
 *
 * Usage:
 *   php artisan tenant:migrate
 *   php artisan tenant:migrate --biller=BAHIRDAR_WATER   (single biller)
 *   php artisan tenant:migrate --rollback               (rollback last batch)
 */
class MigrateTenants extends Command
{
    protected $signature = 'tenant:migrate
                            {--biller= : Only migrate a specific biller (by biller_code)}
                            {--rollback : Rollback the last migration batch instead of migrating}
                            {--step=1 : Number of batches to rollback (used with --rollback)}
                            {--force : Force the operation in production}';

    protected $description = 'Run tenant migrations across all (or one) biller schemas';

    public function handle(): int
    {
        $billerCode = $this->option('biller')
            ? strtoupper((string) $this->option('biller'))
            : null;

        $billers = $billerCode
            ? Biller::where('biller_code', $billerCode)->get()
            : Biller::where('active', true)->get();

        if ($billers->isEmpty()) {
            $this->warn('No active billers found.');
            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($billers as $biller) {
            $schema = Tenant::schemaForBiller($biller);

            // Skip billers whose schema hasn't been provisioned yet
            $exists = DB::selectOne(
                "SELECT 1 FROM information_schema.schemata WHERE schema_name = ?",
                [$schema]
            );

            if (! $exists) {
                $this->warn("  SKIP [{$biller->biller_code}] — schema [{$schema}] not provisioned. Run tenant:provision first.");
                continue;
            }

            $this->line("Migrating [{$biller->biller_code}] → schema [{$schema}]...");

            try {
                Tenant::set($biller);

                if ($this->option('rollback')) {
                    $this->call('migrate:rollback', [
                        '--path' => 'database/migrations/tenant',
                        '--realpath' => false,
                        '--step' => (int) $this->option('step'),
                        '--force' => true,
                    ]);
                } else {
                    $this->call('migrate', [
                        '--path' => 'database/migrations/tenant',
                        '--realpath' => false,
                        '--force' => true,
                    ]);
                }
            } catch (\Throwable $e) {
                $this->error("  FAILED [{$biller->biller_code}]: {$e->getMessage()}");
                $failed++;
            } finally {
                Tenant::set(null);
            }
        }

        if ($failed > 0) {
            $this->error("{$failed} biller(s) failed to migrate.");
            return self::FAILURE;
        }

        $this->info('All tenant schemas migrated successfully.');
        return self::SUCCESS;
    }
}
