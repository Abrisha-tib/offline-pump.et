<?php

namespace App\Providers;

use App\Models\Bill;
use App\Models\Biller;
use App\Models\BillerSetting;
use App\Models\Payment;
use App\Observers\BillObserver;
use App\Observers\BillerObserver;
use App\Observers\BillerSettingObserver;
use App\Observers\PaymentObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Restore locale from session if set (for guest users)
        if (Session::has('locale')) {
            App::setLocale(Session::get('locale'));
        }

        // Register model observers for cache invalidation
        Payment::observe(PaymentObserver::class);
        Bill::observe(BillObserver::class);
        Biller::observe(BillerObserver::class);
        BillerSetting::observe(BillerSettingObserver::class);

        // Placeholders for global boot logic if needed later (e.g., polymorphic map)

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();

        // Register Audit Log Event Listeners
        Event::listen(
            \App\Events\AuditLogCreated::class,
            \App\Listeners\CheckAuditAlerts::class,
        );

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');
            $username = (string) $request->input('username');
            $identifier = $email ?: $username;

            return Limit::perMinute(env('LOGIN_RATE_LIMIT', 5))
                ->by($request->ip().'|'.$identifier)
                ->response(function () {
                    return back()->withErrors([
                        'email' => 'Too many attempts. Please try again in a minute.',
                    ])->onlyInput('email');
                });
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(env('API_RATE_LIMIT', 60))
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('telebirr', function (Request $request) {
            return Limit::perMinute(env('TELEBIRR_RATE_LIMIT', 100))->by($request->ip());
        });

        RateLimiter::for('telebirr-callback', function (Request $request) {
            return Limit::perMinute(env('TELEBIRR_CALLBACK_RATE_LIMIT', 200))->by($request->ip());
        });

        RateLimiter::for('batch_import', function (Request $request) {
            $attempts = config('customers.import_rate_limit_attempts', 2);
            $minutes = config('customers.import_rate_limit_minutes', 10);
            // Use both user_id AND IP to prevent IP rotation bypass
            $key = ($request->user()?->id ?? 'guest') . '|' . $request->ip();
            return Limit::perMinutes($minutes, $attempts)->by($key);
        });

        RateLimiter::for('batch_delete', function (Request $request) {
            $attempts = config('customers.bulk_delete_rate_limit_attempts', 3);
            $minutes  = config('customers.bulk_delete_rate_limit_minutes', 10);
            // Use both user_id AND IP to prevent IP rotation bypass
            $key = ($request->user()?->id ?? 'guest') . '|' . $request->ip();
            return Limit::perMinutes($minutes, $attempts)->by($key);
        });

        RateLimiter::for('customer_creation', function (Request $request) {
            $attempts = config('customers.creation_rate_limit_attempts', 3);
            $minutes  = config('customers.creation_rate_limit_minutes', 10);
            // Use both user_id AND IP to prevent IP rotation bypass
            $key = ($request->user()?->id ?? 'guest') . '|' . $request->ip();
            return Limit::perMinutes($minutes, $attempts)->by($key);
        });

        RateLimiter::for('customer_deletion', function (Request $request) {
            $attempts = config('customers.deletion_rate_limit_attempts', 3);
            $minutes  = config('customers.deletion_rate_limit_minutes', 10);
            // Use both user_id AND IP to prevent IP rotation bypass
            $key = ($request->user()?->id ?? 'guest') . '|' . $request->ip();
            return Limit::perMinutes($minutes, $attempts)->by($key);
        });

        RateLimiter::for('super_batch_delete', function (Request $request) {
            $attempts = config('superadmin.bulk_delete_rate_limit_attempts', 3);
            $minutes  = config('superadmin.bulk_delete_rate_limit_minutes', 10);
            // Use both user_id AND IP to prevent IP rotation bypass
            $key = ($request->user()?->id ?? 'guest') . '|' . $request->ip();
            return Limit::perMinutes($minutes, $attempts)->by($key);
        });

        RateLimiter::for('super_user_creation', function (Request $request) {
            $attempts = config('superadmin.user_creation_rate_limit_attempts', 3);
            $minutes  = config('superadmin.user_creation_rate_limit_minutes', 10);
            // Use both user_id AND IP to prevent IP rotation bypass
            $key = ($request->user()?->id ?? 'guest') . '|' . $request->ip();
            return Limit::perMinutes($minutes, $attempts)->by($key);
        });

        RateLimiter::for('sensitive', function (Request $request) {
            return Limit::perMinute(env('SENSITIVE_RATE_LIMIT', 30))
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('health', function (Request $request) {
            return Limit::perMinute(env('HEALTH_RATE_LIMIT', 10))->by($request->ip());
        });


        // Blade directive for formatting dates according to user settings
        // Usage: @formatDate($dateObject)
        Blade::directive('formatDate', function ($expression) {
            return "<?php
                \$__dateFormat = \$date_format ?? 'd/m/Y';
                if ({$expression} instanceof \Carbon\Carbon || {$expression} instanceof \DateTime) {
                    echo {$expression}->format(\$__dateFormat);
                } else {
                    echo {$expression};
                }
            ?>";
        });

        // Blade directive for formatting currency according to user settings
        // Usage: @formatCurrency($amount)
        Blade::directive('formatCurrency', function ($expression) {
            return "<?php
                \$__display = \$currency_display ?? 'code';
                \$__symbol = \$currency_symbol ?? 'ETB';
                \$__formatted = number_format((float) ({$expression}), 2);
                \$__locale = app()->getLocale();
                
                if (\$__display === 'name') {
                    \$__name = \$__locale === 'am' ? 'ብር' : 'Birr';
                    echo \$__formatted . ' ' . \$__name;
                } else {
                    \$__code = \$__locale === 'am' ? 'ኢትብ' : 'ETB';
                    echo \$__code . ' ' . \$__formatted;
                }
            ?>";
        });
    }
}
