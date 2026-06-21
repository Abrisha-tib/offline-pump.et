<?php

use App\Http\Controllers\Super\AuthController;
use App\Http\Controllers\Super\AccountController;
use App\Http\Controllers\Super\AuditController;
use App\Http\Controllers\Super\BillerController;
use App\Http\Controllers\Super\DashboardController;
use App\Http\Controllers\Super\MfaController;
use App\Http\Controllers\Super\RoleController;
use App\Http\Controllers\Super\SettingsController;
use App\Http\Controllers\Super\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('super.login');
    Route::post('login', [AuthController::class, 'login'])->name('super.login.submit')->middleware(['throttle:login', 'turnstile', 'brute_force']);
});

Route::middleware(['auth', 'check_ip_reputation', 'check_ip_ban', 'track_device_fingerprint', 'invalidate_sessions_on_new_device', 'enforce_concurrent_sessions', 'enforce_session_timeout', 'mfa_required', 'role:super-admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->name('super.dashboard')
        ->middleware('can:view_super_dashboard');

    // --- Billers ---
    Route::middleware('can:view_billers')->group(function () {
        Route::get('billers', [BillerController::class, 'index'])->name('billers.index');
    });
    
    // API endpoint for settings - uses manage_platform_settings permission
    Route::middleware('can:manage_platform_settings')->group(function () {
        Route::get('api/billers', [BillerController::class, 'apiIndex'])->name('billers.api');
    });

    Route::middleware('can:create_billers')->group(function () {
        Route::get('billers/create', [BillerController::class, 'create'])->name('billers.create');
        Route::post('billers', [BillerController::class, 'store'])->name('billers.store')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:edit_billers')->group(function () {
        Route::get('billers/{biller}/edit', [BillerController::class, 'edit'])->name('billers.edit');
        Route::put('billers/{biller}', [BillerController::class, 'update'])->name('billers.update')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:delete_billers')->group(function () {
        Route::delete('billers/{biller}', [BillerController::class, 'destroy'])->name('billers.destroy')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:view_billers')->group(function () {
        Route::get('billers/{biller}', [BillerController::class, 'show'])->name('billers.show');
    });

    // Biller mass actions
    Route::middleware('can:delete_billers')->group(function () {
        Route::post('billers/mass-destroy', [BillerController::class, 'massDestroy'])->name('billers.mass-destroy')
            ->middleware(['throttle:super_batch_delete', 'super_batch_delete_guard']);
        Route::post('billers/mass-force-destroy', [BillerController::class, 'massForceDestroy'])->name('billers.mass-force-destroy')
            ->middleware(['throttle:super_batch_delete', 'super_batch_delete_guard']);
        Route::post('billers/mass-restore', [BillerController::class, 'massRestore'])->name('billers.mass-restore');
        Route::post('billers/{biller}/restore', [BillerController::class, 'restore'])->name('billers.restore');
        Route::delete('billers/{biller}/force-destroy', [BillerController::class, 'forceDestroy'])->name('billers.force-destroy')
            ->middleware('throttle:sensitive');
    });

    // --- Users ---
    Route::middleware('can:view_users')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
    });

    Route::middleware('can:create_users')->group(function () {
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store')
            ->middleware(['throttle:super_user_creation', 'super_user_creation_guard', 'global_creation_limit:user', 'bind_session_ip', 'detect_automated_timing']);
    });

    Route::middleware('can:edit_users')->group(function () {
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update')
            ->middleware('throttle:sensitive');
        Route::post('users/{user}/toggle-mfa', [UserController::class, 'toggleMfa'])->name('users.toggle-mfa');
    });

    Route::middleware('can:delete_users')->group(function () {
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy')
            ->middleware('throttle:sensitive');
    });

    // User mass actions
    Route::middleware('can:delete_users')->group(function () {
        Route::post('users/mass-destroy', [UserController::class, 'massDestroy'])->name('users.mass-destroy')
            ->middleware(['throttle:super_batch_delete', 'super_batch_delete_guard']);
        Route::post('users/mass-force-destroy', [UserController::class, 'massForceDestroy'])->name('users.mass-force-destroy')
            ->middleware(['throttle:super_batch_delete', 'super_batch_delete_guard']);
        Route::post('users/mass-restore', [UserController::class, 'massRestore'])->name('users.mass-restore');
        Route::post('users/{user}/restore', [UserController::class, 'restore'])->name('users.restore');
        Route::delete('users/{user}/force-destroy', [UserController::class, 'forceDestroy'])->name('users.force-destroy')
            ->middleware('throttle:sensitive');
    });

    // --- Roles ---
    Route::middleware('can:view_roles')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    });

    Route::middleware('can:create_roles')->group(function () {
        Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:edit_roles')->group(function () {
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:delete_roles')->group(function () {
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:view_roles')->group(function () {
        Route::get('roles/{role}', [RoleController::class, 'show'])->name('roles.show');
    });

    // --- Audits ---
    Route::middleware('can:view_super_audits')->group(function () {
        Route::prefix('audits')->name('super.audits.')->group(function () {
            Route::get('/', [AuditController::class, 'index'])->name('index');
            Route::get('/analytics', [AuditController::class, 'analytics'])->name('analytics');
            Route::get('/export', [AuditController::class, 'export'])->name('export')
                ->middleware('throttle:sensitive');
            Route::post('/save-filter', [AuditController::class, 'saveFilter'])->name('save-filter');
            Route::delete('/filters/{filter}', [AuditController::class, 'deleteFilter'])->name('delete-filter');
            Route::get('/{auditLog}', [AuditController::class, 'show'])->name('show');
        });
    });

    // --- Settings ---
    Route::middleware('can:manage_platform_settings')->group(function () {
        Route::prefix('settings')->name('super.settings.')->group(function () {
            // Platform Settings UI
            Route::get('platform', function () {
                return view('super.settings.platform');
            })->name('platform.ui');
            
            // Platform Settings API
            Route::get('platform/api', [SettingsController::class, 'getPlatformSettings'])->name('platform')
                ->middleware('throttle:api');
            Route::get('platform/api/metadata', [SettingsController::class, 'getPlatformMetadata'])->name('platform.metadata')
                ->middleware('throttle:api');
            Route::get('platform/api/settings-metadata', [SettingsController::class, 'getSettingsMetadata'])->name('platform.settings-metadata')
                ->middleware('throttle:api');
            Route::post('platform/api', [SettingsController::class, 'updatePlatformSetting'])->name('platform.update')
                ->middleware('throttle:sensitive');
            Route::post('platform/api/bulk', [SettingsController::class, 'bulkUpdatePlatformSettings'])->name('platform.bulk-update')
                ->middleware('throttle:sensitive');
            Route::post('platform/api/rollback', [SettingsController::class, 'rollbackPlatformSetting'])->name('platform.rollback')
                ->middleware('throttle:sensitive');
            Route::get('platform/hard-caps', [SettingsController::class, 'getHardCaps'])->name('platform.hard-caps')
                ->middleware('throttle:api');
            
            // Tenant Settings UI
            Route::get('tenant', function () {
                return view('super.settings.tenant');
            })->name('tenant.ui');
            
            // Tenant Settings API
            Route::get('tenant/{tenantId}', [SettingsController::class, 'getTenantSettings'])->name('tenant')
                ->middleware('throttle:api');
            Route::post('tenant/{tenantId}', [SettingsController::class, 'updateTenantSetting'])->name('tenant.update')
                ->middleware('throttle:sensitive');
            Route::post('tenant/{tenantId}/bulk', [SettingsController::class, 'bulkUpdateTenantSettings'])->name('tenant.bulk-update')
                ->middleware('throttle:sensitive');
            Route::post('tenant/{tenantId}/rollback', [SettingsController::class, 'rollbackTenantSetting'])->name('tenant.rollback')
                ->middleware('throttle:sensitive');
            Route::delete('tenant/{tenantId}/{key}', [SettingsController::class, 'deleteTenantSetting'])->name('tenant.delete')
                ->middleware('throttle:sensitive');

            // Audit Trail
            Route::get('audit/{key}', [SettingsController::class, 'getSettingAudit'])->name('audit')
                ->middleware('throttle:api');
            Route::get('audit/{key}/{tenantId}', [SettingsController::class, 'getSettingAudit'])->name('audit.tenant')
                ->middleware('throttle:api');
        });
    });

    // --- Account ---
    Route::get('account', [AccountController::class, 'edit'])->name('super.account.edit');
    Route::put('account', [AccountController::class, 'update'])->name('super.account.update')
        ->middleware('throttle:sensitive');
});

Route::middleware(['auth', 'check_ip_reputation', 'check_ip_ban', 'track_device_fingerprint', 'invalidate_sessions_on_new_device', 'enforce_concurrent_sessions', 'enforce_session_timeout', 'mfa_required', 'role:super-admin'])->group(function () {
    Route::get('mfa/setup', [MfaController::class, 'setup'])->name('super.mfa.setup');
    Route::get('mfa/qr', [MfaController::class, 'qr'])->name('super.mfa.qr');
    Route::get('mfa/confirm', fn () => redirect()->route('super.mfa.setup'))->name('super.mfa.confirm.get');
    Route::post('mfa/confirm', [MfaController::class, 'confirm'])->name('super.mfa.confirm');
    Route::get('mfa/recovery', [MfaController::class, 'recovery'])->name('super.mfa.recovery');
    Route::get('mfa/verify', [MfaController::class, 'verify'])->name('super.mfa.verify');
    Route::post('mfa/verify', [MfaController::class, 'verifySubmit'])->name('super.mfa.verify.submit');
});
