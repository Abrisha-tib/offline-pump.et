<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Biller;
use App\Models\Bill;
use App\Services\CacheService;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Cache warmup command for deployment and high-traffic preparation.
 * Pre-caches critical data for 10,000+ user loads.
 */
class CacheWarmup extends Command
{
    protected $signature = 'cache:warmup
                            {--billers : Warm up biller lookups}
                            {--settings : Warm up biller settings}
                            {--all : Warm up all cache types}';

    protected $description = 'Warm up critical caches for high traffic';

    public function handle(): int
    {
        $this->info('Starting cache warmup...');
        $start = microtime(true);

        if ($this->option('all') || $this->option('billers')) {
            $this->warmupBillers();
        }

        if ($this->option('all') || $this->option('settings')) {
            $this->warmupSettings();
        }

        $elapsed = round(microtime(true) - $start, 2);
        $this->info("Cache warmup completed in {$elapsed}s");

        return self::SUCCESS;
    }

    private function warmupBillers(): void
    {
        $this->info('Warming up biller lookups...');

        $billers = Biller::where('active', true)->get();
        $count = 0;

        foreach ($billers as $biller) {
            // Pre-cache biller lookup
            Cache::remember(
                CacheService::globalKey('tenant', "code:{$biller->biller_code}"),
                CacheService::TTL_TENANT,
                fn () => $biller
            );
            $count++;
        }

        $this->info("Warmed up {$count} biller lookups");
    }

    private function warmupSettings(): void
    {
        $this->info('Warming up biller settings...');

        $billers = Biller::where('active', true)->with('setting')->get();
        $count = 0;

        foreach ($billers as $biller) {
            if ($biller->setting) {
                Tenant::runAs($biller, function () use ($biller, &$count) {
                    Cache::remember(
                        CacheService::tenantKey('settings', "biller:{$biller->id}"),
                        CacheService::TTL_TENANT,
                        fn () => $biller->setting
                    );
                    $count++;
                });
            }
        }

        $this->info("Warmed up {$count} biller settings");
    }
}
