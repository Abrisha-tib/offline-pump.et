<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class VerifyTurnstile
{
    public function handle(Request $request, Closure $next)
    {
        $secret = config('services.turnstile.secret_key');

        // If not configured, skip to avoid blocking environments inadvertently.
        if (! $secret) {
            return $next($request);
        }

        $turnstileResponse = $request->input('cf-turnstile-response');

        if (empty($turnstileResponse)) {
            throw ValidationException::withMessages([
                'captcha' => __('auth.login.captcha_required'),
            ]);
        }

        $http = Http::asForm();

        // Disable SSL verification in non-production environments (e.g. local dev
        // without a trusted CA bundle configured for PHP/cURL).
        if (! app()->isProduction()) {
            $http = $http->withoutVerifying();
        }

        $response = $http->post(
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            [
                'secret' => $secret,
                'response' => $turnstileResponse,
                'remoteip' => $request->ip(),
            ]
        );

        if (! $response->json('success')) {
            throw ValidationException::withMessages([
                'captcha' => __('auth.login.captcha_failed'),
            ]);
        }

        return $next($request);
    }
}
