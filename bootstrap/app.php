<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES', '*'),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB
        );

        $middleware->append(\Illuminate\Http\Middleware\HandleCors::class);
        $middleware->append(\App\Http\Middleware\ForceHttps::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'resolve_tenant' => \App\Http\Middleware\ResolveTenant::class,
            'require_tenant' => \App\Http\Middleware\RequireTenant::class,
            'ensure_user_in_tenant' => \App\Http\Middleware\EnsureUserInTenant::class,
            'initialize_tenancy_by_biller' => \App\Http\Middleware\InitializeTenancyByBillerId::class,
            'telebirr_ip_allowlist' => \App\Http\Middleware\TelebirrIpAllowlist::class,
            'super_mfa' => \App\Http\Middleware\RequireSuperAdminMfa::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'turnstile' => \App\Http\Middleware\VerifyTurnstile::class,
            'brute_force' => \App\Http\Middleware\DetectBruteForce::class,
            'batch_import_guard' => \App\Http\Middleware\DetectAnomalousBatchImport::class,
            'batch_delete_guard' => \App\Http\Middleware\DetectAnomalousBatchDelete::class,
            'super_batch_delete_guard' => \App\Http\Middleware\DetectAnomalousSuperBatchDelete::class,
            'customer_creation_guard' => \App\Http\Middleware\DetectAnomalousCustomerCreation::class,
            'customer_deletion_guard' => \App\Http\Middleware\DetectAnomalousCustomerDeletion::class,
            'super_user_creation_guard' => \App\Http\Middleware\DetectAnomalousSuperUserCreation::class,
            'check_ip_ban' => \App\Http\Middleware\CheckIpBan::class,
            'require_captcha_after_rate_limit' => \App\Http\Middleware\RequireCaptchaAfterRateLimit::class,
            'track_device_fingerprint' => \App\Http\Middleware\TrackDeviceFingerprint::class,
            'check_ip_reputation' => \App\Http\Middleware\CheckIpReputation::class,
            'granular_rate_limit' => \App\Http\Middleware\GranularRateLimit::class,
            'detect_rule_based_anomalies' => \App\Http\Middleware\DetectRuleBasedAnomalies::class,
            'mfa_required' => \App\Http\Middleware\RequireMfa::class,
            'global_creation_limit' => \App\Http\Middleware\EnforceGlobalCreationLimits::class,
            'bind_session_ip' => \App\Http\Middleware\BindSessionToIpForCriticalOperations::class,
            'detect_automated_timing' => \App\Http\Middleware\DetectAutomatedRequestTiming::class,
            'enforce_concurrent_sessions' => \App\Http\Middleware\EnforceConcurrentSessionLimit::class,
            'enforce_session_timeout' => \App\Http\Middleware\EnforceSessionTimeout::class,
            'invalidate_sessions_on_new_device' => \App\Http\Middleware\InvalidateSessionsOnNewDevice::class,

            'log_validation' => \App\Http\Middleware\LogValidationFailures::class,
            'setlocale' => \App\Http\Middleware\SetLocale::class,
            'settimezone' => \App\Http\Middleware\SetTimezone::class,
            'setformatting' => \App\Http\Middleware\SetFormatting::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            // Let Laravel handle validation exceptions natively (redirects back with errors)
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return null;
            }

            // Log the error for debugging
            \Log::error('Exception occurred', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'user_id' => auth()->id(),
                'ip' => $request->ip(),
            ]);

            // API endpoints get JSON responses
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => config('app.debug') ? $e->getMessage() : 'An error occurred. Please try again.',
                    'error' => config('app.debug') ? [
                        'exception' => get_class($e),
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ] : null,
                ], 500);
            }

            // Detect if it's super admin subdomain
            $isSuperAdmin = str_contains($request->getHost(), 'super.');

            // Detect if it's a tenant subdomain (check subdomain pattern like ResolveTenant does)
            $host = $request->getHost();
            $parts = explode('.', $host);
            $reserved = ['www', 'api', 'super', 'mail', 'ftp', 'smtp', 'pop', 'imap'];
            $isTenantSubdomain = count($parts) >= 3 && !in_array(strtolower($parts[0]), $reserved, true);

            // Detect if it's a tenant (either has tenant context OR is a tenant subdomain)
            $isTenant = \App\Support\Tenant::get() !== null || $isTenantSubdomain;

            // Detect if it's public landing page (bare domain)
            $isPublic = !$isSuperAdmin && !$isTenant;

            // Determine HTTP status code for HTTP exceptions
            $statusCode = null;
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                $statusCode = $e->getStatusCode();
            }

            // ── Auth & session redirects — always fire in ALL environments ──────
            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                $loginRoute = $isSuperAdmin ? 'super.login' : 'login';
                return redirect()->guest(route($loginRoute, ['expired' => 1]));
            }

            if ($e instanceof \Illuminate\Session\TokenMismatchException) {
                $loginRoute = $isSuperAdmin ? 'super.login' : 'login';
                return redirect()->guest(route($loginRoute, ['expired' => 1]));
            }

            if ($statusCode === 404 && auth()->guest()) {
                // For guests on private zones, redirect to login instead of leaking 404
                if ($isSuperAdmin || $isTenant) {
                    $loginRoute = $isSuperAdmin ? 'super.login' : 'login';
                    return redirect()->guest(route($loginRoute));
                }
            }

            // ── HTTP errors always get the correct styled page ─────────────────
            // This must run in ALL environments so the public bare-domain always
            // gets the clean standalone 404 page, never the tenant admin layout.
            // Non-HTTP exceptions (500s) still fall through to Ignition in debug mode.
            if ($statusCode !== null) {
                $headers = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $e->getHeaders() : [];
                $message = $e->getMessage();
                
                // If the exception has a very generic short message, nullify it 
                // so the view falls back to our friendlier, longer explanation.
                if (in_array($message, ['', 'Too Many Attempts.', 'Server Error', 'This action is unauthorized.'])) {
                    $message = null;
                }
                
                if ($isSuperAdmin || $isTenant) {
                    $view = match($statusCode) {
                        404 => 'errors.404',
                        403 => 'errors.403',
                        401 => 'errors.401',
                        419 => 'errors.419',
                        429 => 'errors.429',
                        default => 'errors.500',
                    };
                    return response()->view($view, ['message' => $message], $statusCode)->withHeaders($headers);
                } else {
                    // Public bare-domain always gets the clean public error pages
                    $view = match($statusCode) {
                        404 => 'errors.404-public',
                        403 => 'errors.403-public',
                        401 => 'errors.401-public',
                        419 => 'errors.419',
                        429 => 'errors.429-public',
                        default => 'errors.500-public',
                    };
                    return response()->view($view, ['message' => $message], $statusCode)->withHeaders($headers);
                }
            }

            // ── Genuine 500 crashes — show Ignition in debug, styled page in prod ─
            if (!config('app.debug')) {
                $view = ($isSuperAdmin || $isTenant) ? 'errors.500' : 'errors.500-public';
                return response()->view($view, [], 500);
            }
        });
    })->create();
