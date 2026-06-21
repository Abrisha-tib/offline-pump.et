<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\LogChannelService;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces global hard caps on total user/customer creations per time period.
 *
 * This prevents business logic abuse where attackers could create unlimited accounts
 * by staying under per-user rate limits. Tracks total creations across all users
 * and enforces system-wide limits using the hierarchical settings system.
 */
class EnforceGlobalCreationLimits
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly SettingsService $settingsService,
    ) {}

    public function handle(Request $request, Closure $next, string $type): Response
    {
        $type = strtolower($type);
        
        if (! in_array($type, ['user', 'customer'])) {
            return $next($request);
        }

        $tenantId = \App\Support\Tenant::get()?->id ?? null;
        
        // Use hierarchical settings: tenant override → platform default → ENV fallback
        if ($type === 'user') {
            $maxCreations = (int) $this->settingsService->get('SUPER_GLOBAL_CREATION_LIMIT_MAX', $tenantId, 50);
            $windowMinutes = (int) $this->settingsService->get('SUPER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES', $tenantId, 60);
        } else {
            $maxCreations = (int) $this->settingsService->get('CUSTOMER_GLOBAL_CREATION_LIMIT_MAX', $tenantId, 100);
            $windowMinutes = (int) $this->settingsService->get('CUSTOMER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES', $tenantId, 60);
        }

        if ($maxCreations <= 0) {
            return $next($request); // No limit configured
        }

        // Use tenant context for per-tenant limits, or global for super admin
        $cacheKey = "global_{$type}_creations:" . ($tenantId ?? 'global') . ":" . now()->format('Y-m-d-H');
        $currentCount = (int) Cache::get($cacheKey, 0);

        if ($currentCount >= $maxCreations) {
            LogChannelService::logCriticalIncident('global_creation_limit_exceeded', [
                'type' => $type,
                'current_count' => $currentCount,
                'max_creations' => $maxCreations,
                'window_minutes' => $windowMinutes,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
            ]);

            $this->auditService->record([
                'user_id' => $request->user()?->id ?? 'system',
                'action' => 'global_creation_limit_exceeded',
                'severity' => 'critical',
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'type' => $type,
                    'current_count' => $currentCount,
                    'max_creations' => $maxCreations,
                    'window_minutes' => $windowMinutes,
                ],
            ]);

            return response()->json([
                'message' => "Global {$type} creation limit exceeded. Please try again later.",
            ], 429)->withHeaders([
                'Retry-After' => $windowMinutes * 60,
            ]);
        }

        $response = $next($request);

        // Only increment on successful creation (2xx status)
        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            Cache::increment($cacheKey);
            // Set expiration if this is the first increment
            if ($currentCount === 0) {
                Cache::put($cacheKey, 1, now()->addMinutes($windowMinutes));
            }
        }

        return $response;
    }
}
