<?php

namespace App\Http\Middleware;

use App\Services\CacheService;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $billerCode = $this->resolveBillerCode($request);

        if (! $billerCode) {
            Tenant::set(null);
            return $next($request);
        }

        $biller = CacheService::getBillerByCode($billerCode);

        if (! $biller) {
            if ($request->hasSession()) {
                $request->session()->forget('tenant_biller_code');
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Invalid tenant.'], 404);
            }

            // Redirect to home page for both local and production
            return redirect()->route('home');
        }

        Tenant::set($biller);

        if ($request->hasSession()) {
            $request->session()->put('tenant_biller_code', $biller->biller_code);
        }

        return $next($request);
    }

    private function resolveBillerCode(Request $request): ?string
    {
        // 1. Subdomain — production canonical method
        //    bahirdar.palabapay.com → BAHIRDAR
        $host  = $request->getHost();
        $parts = explode('.', $host);

        if (count($parts) >= 3) {
            $subdomain = strtolower($parts[0]);
            $reserved  = ['www', 'api', 'super', 'mail', 'ftp', 'smtp', 'pop', 'imap'];

            if (! in_array($subdomain, $reserved, true)) {
                return strtoupper($subdomain);
            }
        }

        // 2. Session — preserves tenant across redirects within the same session
        if ($request->hasSession()) {
            $sessionCode = trim((string) $request->session()->get('tenant_biller_code'));
            if ($sessionCode !== '') {
                return $sessionCode;
            }
        }

        // 3. X-Biller-Code header — for API / programmatic access
        $header = trim((string) $request->header('X-Biller-Code'));
        if ($header !== '') {
            return $header;
        }

        // 4. Local dev only — ?biller_code= query param or POST field
        //    Allows testing without subdomain DNS setup.
        if (app()->environment('local')) {
            $input = $request->input('biller_code');
            if (is_string($input) && trim($input) !== '') {
                return strtoupper(trim($input));
            }
        }

        return null;
    }
}
