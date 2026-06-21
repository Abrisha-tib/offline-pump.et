<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TelebirrIpAllowlist
{
    public function handle(Request $request, Closure $next): Response
    {
        $allow = config('services.telebirr.allow_ips', []);

        $allow = array_values(array_filter(array_map(fn ($v) => trim((string) $v), is_array($allow) ? $allow : [])));
        if (count($allow) === 0) {
            return $next($request);
        }

        $ip = (string) $request->ip();
        if (! in_array($ip, $allow, true)) {
            abort(403);
        }

        return $next($request);
    }
}
