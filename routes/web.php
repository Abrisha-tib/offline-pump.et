<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BillerSelectionController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Mpdf\Mpdf;

/*
|--------------------------------------------------------------------------
| Subdomain Routing
|--------------------------------------------------------------------------
|
| super.{domain}   → super-admin panel
| *.{domain}       → tenant login + app (tenant resolved from host by ResolveTenant)
| {domain}         → bare domain landing page
|
| NOTE: No {subdomain} route parameter is used — that would require every
| route() call to pass ['subdomain' => ...]. Instead, all tenant routes are
| registered without a domain constraint and ResolveTenant middleware
| extracts the tenant from request()->getHost() on every request.
|
*/

$appDomain = config('app.domain', 'localhost');

// ── Super-admin subdomain ─────────────────────────────────────────────────────
Route::domain('super.' . $appDomain)->middleware(['web'])->group(function () {
    Route::get('/', function () {
        if (auth()->check() && auth()->user()->hasRole('super-admin')) {
            return redirect()->route('super.dashboard');
        }
        return redirect()->route('super.login');
    });

    require __DIR__ . '/super.php';
});

// ── Bare domain landing page ──────────────────────────────────────────────────
Route::domain($appDomain)->middleware(['web'])->group(function () {
    Route::get('/', fn () => view('public.landing'))->name('home');

    Route::get('/security-testing-doc', fn () => view('public.security-testing-doc'))
        ->name('security.testing.doc');

    Route::get('/offline', fn () => view('public.offline'))
        ->name('offline');

    Route::get('/security-testing-doc.pdf', function () {
        @ini_set('memory_limit', '768M');

        $html = View::make('public.security-testing-doc-pdf')->render();
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $html) ?? $html;
        $html = preg_replace('/<pre[^>]*class="[^"]*mermaid[^"]*"[^>]*>.*?<\/pre>/si', '<div><em>Diagram omitted in PDF.</em></div>', $html) ?? $html;
        $html = preg_replace('/<img\b[^>]*>/i', '<div><em>Image omitted in PDF.</em></div>', $html) ?? $html;

        $tempDir = storage_path('app/mpdf');
        File::ensureDirectoryExists($tempDir);

        $mpdf = new Mpdf([
            'tempDir'          => $tempDir,
            'format'           => 'A4',
            'margin_top'       => 10,
            'margin_bottom'    => 10,
            'margin_left'      => 10,
            'margin_right'     => 10,
            'simpleTables'     => true,
            'useSubstitutions' => false,
        ]);

        $mpdf->WriteHTML($html);

        $disposition = request()->boolean('download')
            ? 'attachment; filename="security-testing-doc.pdf"'
            : 'inline; filename="security-testing-doc.pdf"';

        return response(
            $mpdf->Output('security-testing-doc.pdf', \Mpdf\Output\Destination::STRING_RETURN),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => $disposition,
            ]
        );
    })->name('security.testing.doc.pdf');
});

// ── Tenant routes (no domain constraint — works on any subdomain) ─────────────
// ResolveTenant reads request()->getHost() and sets the tenant context.
// RequireTenant rejects requests where no valid tenant was resolved.
// We skip this group entirely for the super subdomain.
Route::middleware(['web', 'resolve_tenant', 'require_tenant', 'setlocale', 'settimezone', 'setformatting'])
    ->group(function () {

    // Only apply tenant routing when NOT on the super subdomain
    Route::get('/', function () {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }
        return redirect()->route('login');
    });

    Route::middleware('guest')->group(function () {
        Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [LoginController::class, 'login'])
            ->middleware(['throttle:login', 'brute_force']);
    });

    Route::post('/logout', [LoginController::class, 'logout'])
        ->middleware('auth')
        ->name('logout');

    Route::post('/locale', [LocaleController::class, 'switch'])
        ->name('locale.switch');
});

// ── RBAC routes (tenant-scoped) ───────────────────────────────────────────────
require __DIR__ . '/rbac.php';
