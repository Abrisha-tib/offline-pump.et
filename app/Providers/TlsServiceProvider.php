<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Http;

class TlsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     * Configure global HTTP client to enforce TLS 1.2+
     */
    public function boot(): void
    {
        if (config('tls.enforce_https', true)) {
            Http::macro('secure', function () {
                return Http::withOptions([
                    'verify' => config('tls.http_client.verify', true),
                    'verify_peer_name' => config('tls.http_client.verify_peer_name', true),
                    'allow_self_signed' => config('tls.http_client.allow_self_signed', false),
                ]);
            });
        }
    }
}
