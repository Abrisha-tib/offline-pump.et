<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Tenant::id()) {
            return $next($request);
        }

        // Super subdomain never needs a tenant — let it pass through.
        $appDomain = config('app.domain');
        if ($request->getHost() === 'super.' . $appDomain) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'No tenant resolved. Access via your biller subdomain.'], 404);
        }

        return redirect('https://' . $appDomain);
    }
}
