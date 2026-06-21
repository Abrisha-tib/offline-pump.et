<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Biller;
use App\Support\Tenant;
use Illuminate\Support\Facades\Cache;

/**
 * Strategic caching service for high-traffic water payment system.
 * Designed for 10,000+ concurrent users.
 */
class CacheService
{
    /**
     * Cache TTL constants (in seconds) - configured via .env
     */
    public const TTL_SHORT = null;      // 1 minute - real-time data
    public const TTL_MEDIUM = null;     // 5 minutes - dashboard stats
    public const TTL_LONG = null;       // 30 minutes - reports
    public const TTL_EXTENDED = null;   // 1 hour - historical data
    public const TTL_TENANT = null;    // 24 hours - tenant config

    /**
     * Get TTL value from environment or use default
     */
    private static function getTTL(string $key, int $default): int
    {
        return (int) env($key, $default);
    }

    /**
     * Cache key prefixes for namespacing
     */
    private const KEY_DASHBOARD = 'dashboard';
    private const KEY_REPORT = 'report';
    private const KEY_AUDIT = 'audit';
    private const KEY_TENANT = 'tenant';
    private const KEY_BILLER = 'biller';
    private const KEY_CUSTOMER = 'customer';
    private const KEY_BILL = 'bill';
    private const KEY_SETTINGS = 'settings';
    private const KEY_JOURNAL = 'journal';

    /**
     * Get tenant-scoped cache key
     */
    public static function tenantKey(string $type, string $identifier, ?string $schemaName = null): string
    {
        $schemaName ??= Tenant::schema() ?? 'public';
        return "{$schemaName}:{$type}:{$identifier}";
    }

    /**
     * Get global cache key (non-tenant-scoped)
     */
    public static function globalKey(string $type, string $identifier): string
    {
        return "global:{$type}:{$identifier}";
    }

    /**
     * Cache biller lookup by biller_code
     */
    public static function getBillerByCode(string $billerCode): ?Biller
    {
        $key = self::globalKey(self::KEY_TENANT, "code:{$billerCode}");

        return Cache::remember($key, self::getTTL('CACHE_TTL_TENANT', 86400), function () use ($billerCode) {
            // NOTE: The biller_code column is encrypted in the database via a Laravel
            // Eloquent attribute accessor/mutator (Crypt::encryptString). A raw SQL
            // WHERE clause cannot match against the ciphertext, so we must load all
            // active billers and filter in PHP — where the decryption accessor runs.
            // The result is cached for 24 h, so this full-table scan is very rare.
            return Biller::query()
                ->where('active', true)
                ->get()
                ->first(fn (Biller $b) => strtoupper($b->biller_code) === strtoupper($billerCode));
        });
    }

    /**
     * Invalidate biller cache
     */
    public static function forgetBiller(string $billerCode): void
    {
        Cache::forget(self::globalKey(self::KEY_TENANT, "code:{$billerCode}"));
    }

    /**
     * Cache dashboard stats with tenant scope
     */
    public static function getDashboardStats(callable $callback): array
    {
        $key = self::tenantKey(self::KEY_DASHBOARD, 'stats');

        return Cache::remember($key, self::getTTL('CACHE_TTL_MEDIUM', 300), $callback);
    }

    /**
     * Flush dashboard cache for current tenant
     */
    public static function flushDashboard(): void
    {
        self::flushByPattern(self::tenantKey(self::KEY_DASHBOARD, '*'));
    }

    /**
     * Cache report data with filters
     */
    public static function getReportData(array $filters, callable $callback): array
    {
        $filterHash = md5(serialize($filters));
        $key = self::tenantKey(self::KEY_REPORT, "data:{$filterHash}");

        return Cache::remember($key, self::getTTL('CACHE_TTL_LONG', 1800), $callback);
    }

    /**
     * Cache trend data
     */
    public static function getTrendData(int $days, callable $callback): array
    {
        $key = self::tenantKey(self::KEY_REPORT, "trend:{$days}d");

        return Cache::remember($key, self::getTTL('CACHE_TTL_MEDIUM', 300), $callback);
    }

    /**
     * Cache revenue chart data
     */
    public static function getRevenueChartData(int $months, callable $callback): array
    {
        $key = self::tenantKey(self::KEY_REPORT, "revenue:{$months}m");

        return Cache::remember($key, self::getTTL('CACHE_TTL_LONG', 1800), $callback);
    }

    /**
     * Cache customer by reference code
     */
    public static function getCustomerByReference(string $referenceCode, callable $callback): mixed
    {
        $key = self::tenantKey(self::KEY_CUSTOMER, "ref:{$referenceCode}");

        return Cache::remember($key, self::getTTL('CACHE_TTL_MEDIUM', 300), $callback);
    }

    /**
     * Cache customer list with filters for admin index
     */
    public static function getCustomerList(array $filters, callable $callback): mixed
    {
        $filterHash = md5(serialize($filters));
        $key = self::tenantKey(self::KEY_CUSTOMER, "list:{$filterHash}");

        return Cache::remember($key, self::getTTL('CACHE_TTL_MEDIUM', 300), $callback);
    }

    /**
     * Flush customer list cache
     */
    public static function flushCustomerList(): void
    {
        $pattern = self::tenantKey(self::KEY_CUSTOMER, 'list:*');
        self::flushByPattern($pattern);
    }

    /**
     * Cache bill inquiry result
     */
    public static function getBillInquiry(int $customerId, callable $callback): mixed
    {
        $key = self::tenantKey(self::KEY_BILL, "inquiry:{$customerId}");

        return Cache::remember($key, self::getTTL('CACHE_TTL_SHORT', 60), $callback);
    }

    /**
     * Flush bill cache for a customer
     */
    public static function flushBillInquiry(int $customerId): void
    {
        Cache::forget(self::tenantKey(self::KEY_BILL, "inquiry:{$customerId}"));
    }

    /**
     * Cache bill list with filters for admin index
     */
    public static function getBillList(array $filters, callable $callback): mixed
    {
        $filterHash = md5(serialize($filters));
        $key = self::tenantKey(self::KEY_BILL, "list:{$filterHash}");

        return Cache::remember($key, self::getTTL('CACHE_TTL_MEDIUM', 300), $callback);
    }

    /**
     * Flush bill list cache
     */
    public static function flushBillList(): void
    {
        // Use the original pattern-based approach
        self::flushByPattern(self::tenantKey(self::KEY_BILL, 'list:*'));
    }

    /**
     * Cache biller settings
     */
    public static function getBillerSettings(callable $callback): mixed
    {
        $key = self::tenantKey(self::KEY_SETTINGS, 'biller_settings');

        return Cache::remember($key, self::getTTL('CACHE_TTL_TENANT', 86400), $callback);
    }

    /**
     * Flush biller settings cache
     */
    public static function flushBillerSettings(): void
    {
        Cache::forget(self::tenantKey(self::KEY_SETTINGS, 'biller_settings'));
    }

    /**
     * Cache journal entry list with filters
     */
    public static function getJournalList(array $filters, callable $callback): mixed
    {
        $filterHash = md5(serialize($filters));
        $key = self::tenantKey(self::KEY_JOURNAL, "list:{$filterHash}");

        return Cache::remember($key, self::getTTL('CACHE_TTL_MEDIUM', 300), $callback);
    }

    /**
     * Flush journal entry list cache
     */
    public static function flushJournalList(): void
    {
        self::flushByPattern(self::tenantKey(self::KEY_JOURNAL, 'list:*'));
    }

    /**
     * Cache audit analytics data
     */
    public static function getAuditAnalytics(string $type, int $days, callable $callback): array
    {
        $key = self::tenantKey(self::KEY_AUDIT, "{$type}:{$days}d");

        return Cache::remember($key, self::getTTL('CACHE_TTL_MEDIUM', 300), $callback);
    }

    /**
     * Cache audit summary stats
     */
    public static function getAuditSummary(int $days, callable $callback): array
    {
        $key = self::tenantKey(self::KEY_AUDIT, "summary:{$days}d");

        return Cache::remember($key, self::getTTL('CACHE_TTL_SHORT', 60), $callback);
    }

    /**
     * Flush all audit analytics cache
     */
    public static function flushAuditAnalytics(): void
    {
        self::flushByPattern(self::tenantKey(self::KEY_AUDIT, '*'));
    }

    /**
     * Cache collection rate calculation
     */
    public static function getCollectionRate(callable $callback): float
    {
        $key = self::tenantKey(self::KEY_DASHBOARD, 'collection_rate');

        return Cache::remember($key, self::getTTL('CACHE_TTL_SHORT', 60), $callback);
    }

    /**
     * Cache aging report data
     */
    public static function getAgingReport(callable $callback): array
    {
        $key = self::tenantKey(self::KEY_REPORT, 'aging');

        return Cache::remember($key, self::getTTL('CACHE_TTL_MEDIUM', 300), $callback);
    }

    /**
     * Flush all cache for current tenant
     */
    public static function flushTenantCache(): void
    {
        $schemaName = Tenant::schema() ?? 'public';
        self::flushByPattern("*{$schemaName}:*");
    }

    /**
     * Flush cache by pattern
     * Supports Redis, Database, and other cache drivers
     */
    private static function flushByPattern(string $pattern): void
    {
        $store = config('cache.default');

        if ($store === 'redis' || $store === 'predis') {
            try {
                $redis = \Illuminate\Support\Facades\Redis::connection('cache');
                // Add the Redis connection prefix to match actual keys
                $redisPrefix = config('database.redis.options.prefix', '');
                $cachePrefix = config('cache.prefix', 'laravel-cache-');

                // Get all keys and filter manually in PHP since Redis pattern matching has issues
                $allKeys = $redis->keys('*');

                // Extract the meaningful part from pattern (remove wildcard)
                $patternSuffix = str_replace('*', '', $pattern);
                $matchingKeys = array_filter($allKeys, function($key) use ($patternSuffix) {
                    return str_contains($key, $patternSuffix);
                });

                if (! empty($matchingKeys)) {
                    $keysArray = array_values($matchingKeys);
                    foreach ($keysArray as $key) {
                        // Remove the Redis prefix to get the cache key
                        $cacheKey = str_replace($redisPrefix . $cachePrefix, '', $key);
                        Cache::forget($cacheKey);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Redis cache flush failed', [
                    'pattern' => $pattern,
                    'error' => $e->getMessage(),
                ]);
            }
        } elseif ($store === 'database') {
            // For database cache, delete matching keys directly
            $cachePrefix = config('cache.prefix', '');
            $fullPattern = $cachePrefix . str_replace('*', '%', $pattern);

            \DB::table('cache')
                ->where('key', 'like', $fullPattern)
                ->delete();
        } else {
            // For other stores (file, array, etc.), use cache store's flush method
            // or implement driver-specific logic as needed
            Cache::flush();
        }
    }

    /**
     * Get cache statistics (debug/admin use)
     */
    public static function getStats(): array
    {
        $store = config('cache.default');

        return [
            'store' => $store,
            'prefix' => config('cache.prefix'),
            'ttl_short' => self::TTL_SHORT,
            'ttl_medium' => self::TTL_MEDIUM,
            'ttl_long' => self::TTL_LONG,
            'tenant_id' => Tenant::id(),
        ];
    }
}
