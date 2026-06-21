<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\BillController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Finance\JournalEntryController;
use App\Http\Controllers\Admin\MeterReadingController;
use App\Http\Controllers\Admin\MiscChargeController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReceiptController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Tenant\SettingsController as TenantSettingsController;
use App\Http\Controllers\Finance\FinancialStatementController;
use App\Http\Controllers\Finance\ReportController as FinanceReportController;
use App\Http\Controllers\Worker\BillAssignController;
use App\Http\Controllers\Worker\CustomerQrController as WorkerQrController;
use App\Http\Controllers\Admin\CustomerQrController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Unified RBAC Routes
|--------------------------------------------------------------------------
| Replaces role-prefixed routes with permission-gated routes.
| All routes are protected by `can:` middleware.
|
*/

// --- MFA Management (must be outside main group to avoid MFA requirement loop) ---
Route::middleware(['web', 'auth', 'check_ip_reputation', 'check_ip_ban', 'track_device_fingerprint', 'invalidate_sessions_on_new_device', 'enforce_concurrent_sessions', 'enforce_session_timeout', 'detect_rule_based_anomalies:general', 'resolve_tenant', 'require_tenant', 'ensure_user_in_tenant', 'setlocale', 'settimezone', 'setformatting'])->group(function () {
    Route::get('/mfa/setup', [App\Http\Controllers\MfaController::class, 'setup'])->name('mfa.setup');
    Route::get('/mfa/qr', [App\Http\Controllers\MfaController::class, 'qr'])->name('mfa.qr');
    Route::get('/mfa/confirm', fn () => redirect()->route('mfa.setup'))->name('mfa.confirm.get');
    Route::post('/mfa/confirm', [App\Http\Controllers\MfaController::class, 'confirm'])->name('mfa.confirm');
    Route::get('/mfa/recovery', [App\Http\Controllers\MfaController::class, 'recovery'])->name('mfa.recovery');
    Route::get('/mfa/verify', [App\Http\Controllers\MfaController::class, 'verify'])->name('mfa.verify');
    Route::post('/mfa/verify', [App\Http\Controllers\MfaController::class, 'verifySubmit'])->name('mfa.verify.submit');
    // MFA disable removed - only super admins can disable MFA for users
});

Route::middleware(['web', 'auth', 'check_ip_reputation', 'check_ip_ban', 'track_device_fingerprint', 'invalidate_sessions_on_new_device', 'enforce_concurrent_sessions', 'enforce_session_timeout', 'detect_rule_based_anomalies:general', 'resolve_tenant', 'require_tenant', 'ensure_user_in_tenant', 'setlocale', 'settimezone', 'setformatting', 'mfa_required'])->group(function () {

    // --- Dashboard ---
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware('can:view_dashboard');

    // --- Customers ---
    Route::middleware('can:view_customers')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/export/{format}', [CustomerController::class, 'export'])->name('customers.export');
    });

    Route::middleware('can:create_customers')->group(function () {
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store')
            ->middleware(['throttle:customer_creation', 'customer_creation_guard', 'global_creation_limit:customer', 'bind_session_ip', 'detect_automated_timing']);
        Route::get('/customers/import', [CustomerController::class, 'showImportForm'])->name('customers.import');
        Route::post('/customers/import', [CustomerController::class, 'import'])
            ->name('customers.import.store')
            ->middleware(['throttle:batch_import', 'batch_import_guard', 'global_creation_limit:customer', 'bind_session_ip', 'detect_automated_timing']);
        Route::get('/customers/import/sample', [CustomerController::class, 'downloadSample'])->name('customers.import.sample');
        Route::get('/customers/generate-reference', [CustomerController::class, 'generateReference'])->name('customers.generate-reference');
    });

    Route::middleware('can:view_customer_qr')->group(function () {
        Route::get('/customers/print-qr', [CustomerController::class, 'printQr'])->name('customers.print-qr');
    });

    Route::middleware('can:view_customers')->group(function () {
        Route::get('/customers/print', [CustomerController::class, 'printList'])->name('customers.print');
    });

    Route::middleware('can:view_customers')->group(function () {
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    });

    Route::middleware('can:edit_customers')->group(function () {
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::patch('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update')
            ->middleware('throttle:sensitive');
        Route::patch('/customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:delete_customers')->group(function () {
        Route::delete('/customers/bulk', [CustomerController::class, 'bulkDestroy'])
            ->name('customers.bulk-destroy')
            ->middleware(['throttle:batch_delete', 'batch_delete_guard']);
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy')
            ->middleware(['throttle:customer_deletion', 'customer_deletion_guard']);
    });

    Route::middleware('can:view_customer_qr')->group(function () {
        Route::get('/customers/{customer}/qr', [CustomerQrController::class, 'show'])->name('customers.qr');
    });

    Route::middleware('can:regenerate_customer_qr')->group(function () {
        Route::post('/customers/{customer}/qr', [CustomerQrController::class, 'regenerate'])->name('customers.qr.regenerate');
    });

    Route::get('/qr/scan', [WorkerQrController::class, 'scan'])
        ->name('customers.qr.scan')
        ->middleware('signed');

    // --- Meter Readings ---
    // Static GET routes MUST come before parameterized routes
    Route::middleware('can:view_meter_readings')->group(function () {
        Route::get('/meter-readings', [MeterReadingController::class, 'index'])->name('meter-readings.index');
        Route::get('/meter-readings/unbilled', [MeterReadingController::class, 'unbilled'])->name('meter-readings.unbilled');
        Route::get('/meter-readings/flagged', [MeterReadingController::class, 'flagged'])->name('meter-readings.flagged');
        Route::get('/meter-readings/export/{format}', [MeterReadingController::class, 'export'])->name('meter-readings.export');
        Route::get('/api/customers/{customer}/has-readings', [MeterReadingController::class, 'checkHasReadings'])->name('meter-readings.has-readings');
    });

    Route::middleware('can:create_meter_readings')->group(function () {
        Route::get('/meter-readings/create', [MeterReadingController::class, 'create'])->name('meter-readings.create');
        Route::get('/meter-readings/csv/upload', [MeterReadingController::class, 'showCsvUpload'])->name('meter-readings.csv.upload');
        Route::get('/meter-readings/csv/sample', [MeterReadingController::class, 'downloadSampleCsv'])->name('meter-readings.csv.sample');
        Route::post('/meter-readings', [MeterReadingController::class, 'store'])->name('meter-readings.store');
        Route::post('/meter-readings/csv', [MeterReadingController::class, 'uploadCsv'])->name('meter-readings.csv.store');
    });

    Route::middleware('can:view_meter_readings')->group(function () {
        Route::get('/meter-readings/{reading}', [MeterReadingController::class, 'show'])->name('meter-readings.show');
    });

    Route::middleware('can:edit_meter_readings')->group(function () {
        Route::get('/meter-readings/{reading}/edit', [MeterReadingController::class, 'edit'])->name('meter-readings.edit');
        Route::patch('/meter-readings/{reading}', [MeterReadingController::class, 'update'])->name('meter-readings.update');
        Route::get('/meter-readings/{reading}/unlink', [MeterReadingController::class, 'unlinkFromBill'])->name('meter-readings.unlink');
    });

    Route::middleware('can:approve_meter_readings')->group(function () {
        Route::post('/meter-readings/{reading}/approve', [MeterReadingController::class, 'approve'])->name('meter-readings.approve');
    });

    Route::middleware('can:generate_bills_from_readings')->group(function () {
        Route::post('/meter-readings/{reading}/bill', [MeterReadingController::class, 'generateBill'])->name('meter-readings.bill');
        Route::post('/meter-readings/bulk-bill', [MeterReadingController::class, 'bulkGenerateBills'])->name('meter-readings.bulk-bill');
    });

    Route::middleware('can:delete_meter_readings')->group(function () {
        Route::delete('/meter-readings/{reading}', [MeterReadingController::class, 'destroy'])->name('meter-readings.destroy');
    });

    // --- Bills ---
    Route::middleware('can:view_bills')->group(function () {
        Route::get('/bills', [BillController::class, 'index'])->name('bills.index');
        Route::get('/bills/voided', [BillController::class, 'voided'])->name('bills.voided');
        Route::get('/bills/{id}', [BillController::class, 'show'])->name('bills.show');
    });

    Route::middleware('can:edit_bills')->group(function () {
        Route::get('/bills/{id}/edit', [BillController::class, 'edit'])->name('bills.edit');
        Route::patch('/bills/{id}', [BillController::class, 'update'])->name('bills.update');
        Route::post('/bills/{id}/assign', [BillAssignController::class, 'assign'])->name('bills.assign');
        Route::post('/bills/{id}/penalty', [BillAssignController::class, 'applyPenalty'])->name('bills.penalty');
    });

    Route::middleware('can:delete_bills')->group(function () {
        Route::delete('/bills/{id}', [BillController::class, 'destroy'])->name('bills.destroy');
        Route::post('/bills/{id}/void', [BillController::class, 'void'])->name('bills.void');
    });

    // --- Inventory ---
    Route::prefix('inventory')->middleware('can:view_inventory')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/create', [\App\Http\Controllers\Admin\InventoryController::class, 'create'])->name('inventory.create')->middleware('can:manage_inventory');
        Route::post('/', [\App\Http\Controllers\Admin\InventoryController::class, 'store'])->name('inventory.store')->middleware('can:manage_inventory');
        Route::get('/{inventory}', [\App\Http\Controllers\Admin\InventoryController::class, 'show'])->name('inventory.show');
        Route::get('/{inventory}/edit', [\App\Http\Controllers\Admin\InventoryController::class, 'edit'])->name('inventory.edit')->middleware('can:manage_inventory');
        Route::patch('/{inventory}', [\App\Http\Controllers\Admin\InventoryController::class, 'update'])->name('inventory.update')->middleware('can:manage_inventory');
        Route::delete('/{inventory}', [\App\Http\Controllers\Admin\InventoryController::class, 'destroy'])->name('inventory.destroy')->middleware('can:manage_inventory');
        Route::post('/{inventory}/adjust', [\App\Http\Controllers\Admin\InventoryController::class, 'adjustStock'])->name('inventory.adjust')->middleware('can:manage_inventory');
        Route::get('/{inventory}/serials', [\App\Http\Controllers\Admin\InventoryController::class, 'serials'])->name('inventory.serials')->middleware('can:view_inventory');
        Route::post('/{inventory}/serials', [\App\Http\Controllers\Admin\InventoryController::class, 'storeSerial'])->name('inventory.serials.store')->middleware('can:manage_inventory');
        Route::patch('/serials/{serial}', [\App\Http\Controllers\Admin\InventoryController::class, 'updateSerialStatus'])->name('inventory.serials.update')->middleware('can:manage_inventory');
    });

    Route::prefix('inventory-categories')->middleware('can:view_inventory')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\InventoryController::class, 'categories'])->name('inventory.categories');
        Route::get('/create', [\App\Http\Controllers\Admin\InventoryController::class, 'createCategory'])->name('inventory.categories.create')->middleware('can:manage_inventory');
        Route::post('/', [\App\Http\Controllers\Admin\InventoryController::class, 'storeCategory'])->name('inventory.categories.store')->middleware('can:manage_inventory');
        Route::get('/{category}', [\App\Http\Controllers\Admin\InventoryController::class, 'showCategory'])->name('inventory.categories.show');
        Route::get('/{category}/edit', [\App\Http\Controllers\Admin\InventoryController::class, 'editCategory'])->name('inventory.categories.edit')->middleware('can:manage_inventory');
        Route::patch('/{category}', [\App\Http\Controllers\Admin\InventoryController::class, 'updateCategory'])->name('inventory.categories.update')->middleware('can:manage_inventory');
        Route::delete('/{category}', [\App\Http\Controllers\Admin\InventoryController::class, 'destroyCategory'])->name('inventory.categories.destroy')->middleware('can:manage_inventory');
    });

    // --- Payments ---
    Route::middleware('can:view_payments')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    });

    Route::middleware('can:create_payments')->group(function () {
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store')
            ->middleware('throttle:sensitive');
        Route::post('/payments/manual', [PaymentController::class, 'storeManual'])->name('payments.storeManual')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:edit_payments')->group(function () {
        Route::get('/payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
        Route::patch('/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update')
            ->middleware('throttle:sensitive');
    });

    Route::middleware('can:delete_payments')->group(function () {
        Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy')
            ->middleware('throttle:sensitive');
    });

    // --- Misc Charges ---
    Route::middleware('can:view_misc_charges')->group(function () {
        Route::get('/misc-charges', [MiscChargeController::class, 'index'])->name('misc-charges.index');
        Route::get('/misc-charges/voided', [MiscChargeController::class, 'voided'])->name('misc-charges.voided');
    });

    Route::middleware('can:create_misc_charges')->group(function () {
        Route::get('/misc-charges/create', [MiscChargeController::class, 'create'])->name('misc-charges.create');
        Route::post('/misc-charges', [MiscChargeController::class, 'store'])->name('misc-charges.store');
    });

    Route::middleware('can:view_misc_charges')->group(function () {
        Route::get('/misc-charges/{charge}', [MiscChargeController::class, 'show'])->name('misc-charges.show');
    });

    Route::middleware('can:edit_misc_charges')->group(function () {
        Route::get('/misc-charges/{charge}/edit', [MiscChargeController::class, 'edit'])->name('misc-charges.edit');
        Route::patch('/misc-charges/{charge}', [MiscChargeController::class, 'update'])->name('misc-charges.update');
    });

    Route::middleware('can:delete_misc_charges')->group(function () {
        Route::delete('/misc-charges/{charge}', [MiscChargeController::class, 'destroy'])->name('misc-charges.destroy');
    });

    Route::middleware('can:void_misc_charges')->group(function () {
        Route::post('/misc-charges/{charge}/void', [MiscChargeController::class, 'void'])->name('misc-charges.void');
        Route::post('/misc-charges/{charge}/cancel', [MiscChargeController::class, 'cancel'])->name('misc-charges.cancel');
        Route::post('/misc-charges/{charge}/pay', [MiscChargeController::class, 'initiatePayment'])->name('misc-charges.pay');
    });

    // --- Reports ---
    Route::middleware('can:view_reports')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/collections', [ReportController::class, 'collections'])->name('reports.collections');
        Route::get('/reports/outstanding', [ReportController::class, 'outstanding'])->name('reports.outstanding');
        Route::get('/reports/customers', [ReportController::class, 'customers'])->name('reports.customers');
        Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
        Route::get('/reports/activity', [ReportController::class, 'activity'])->name('reports.activity');
        Route::get('/reports/trend-data', [ReportController::class, 'trendData'])->name('reports.trend-data');
    });

    Route::middleware('can:export_reports')->group(function () {
        Route::get('/reports/export/{type}', [ReportController::class, 'export'])->name('reports.export');
    });

    // --- Audits ---
    Route::middleware('can:view_audits')->group(function () {
        Route::get('/audits', [AuditController::class, 'index'])->name('audits.index');
        Route::get('/audits/{auditLog}', [AuditController::class, 'show'])->name('audits.show');
    });

    // --- Settings (Legacy Admin Settings) ---
    Route::middleware('can:view_settings')->group(function () {
        Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
    });

    Route::middleware('can:edit_settings')->group(function () {
        Route::patch('/settings', [AdminSettingsController::class, 'update'])->name('settings.update')
            ->middleware('throttle:sensitive');
    });

    // --- Tenant Settings (New Hierarchical Settings) ---
    Route::middleware('can:manage_tenant_settings')->group(function () {
        Route::prefix('tenant-settings')->name('tenant.settings.')->group(function () {
            // Tenant Settings UI
            Route::get('/', function () {
                return view('admin.settings.tenant');
            })->name('ui');

            // Get all tenant settings
            Route::get('/api', [TenantSettingsController::class, 'index'])->name('index')
                ->middleware('throttle:api');

            // Get specific setting
            Route::get('/api/{key}', [TenantSettingsController::class, 'show'])->name('show')
                ->middleware('throttle:api');

            // Update setting
            Route::put('/api', [TenantSettingsController::class, 'update'])->name('update')
                ->middleware('throttle:sensitive');

            // Bulk update settings
            Route::post('/api/bulk', [TenantSettingsController::class, 'bulkUpdate'])->name('bulk-update')
                ->middleware('throttle:sensitive');

            // Revert to platform default
            Route::delete('/api/{key}', [TenantSettingsController::class, 'destroy'])->name('destroy')
                ->middleware('throttle:sensitive');

            // Get hard caps (read-only)
            Route::get('/api/system/hard-caps', [TenantSettingsController::class, 'getHardCaps'])->name('hard-caps')
                ->middleware('throttle:api');

            // Get audit trail
            Route::get('/api/audit', [TenantSettingsController::class, 'getAudit'])->name('audit')
                ->middleware('throttle:api');
            Route::get('/api/audit/{key}', [TenantSettingsController::class, 'getAudit'])->name('audit.key')
                ->middleware('throttle:api');
        });
    });

    // --- Journal Entries ---
    Route::middleware('can:create_journal_entries')->group(function () {
        Route::get('/journal-entries/create', [JournalEntryController::class, 'create'])->name('journal-entries.create');
        Route::post('/journal-entries', [JournalEntryController::class, 'store'])->name('journal-entries.store');
    });

    Route::middleware('can:edit_journal_entries')->group(function () {
        Route::get('/journal-entries/{entry}/edit', [JournalEntryController::class, 'editPage'])->name('journal-entries.edit');
        Route::patch('/journal-entries/{entry}', [JournalEntryController::class, 'update'])->name('journal-entries.update');
        Route::delete('/journal-entries/{entry}', [JournalEntryController::class, 'destroy'])->name('journal-entries.destroy');
    });

    Route::middleware('can:view_journal_entries')->group(function () {
        Route::get('/journal-entries', [JournalEntryController::class, 'index'])->name('journal-entries.index');
        Route::get('/journal-entries/list', [JournalEntryController::class, 'list'])->name('journal-entries.list');
        Route::get('/journal-entries/{entry}', [JournalEntryController::class, 'showPage'])->name('journal-entries.show');
    });

    Route::middleware('can:export_journal_entries')->group(function () {
        Route::get('/journal-entries/export/{format}', [JournalEntryController::class, 'export'])->name('journal-entries.export');
    });

    // --- Financial Statements ---
    Route::middleware('can:view_financial_statements')->group(function () {
        Route::get('/financial-statements', [FinancialStatementController::class, 'index'])->name('financial-statements.index');
        Route::get('/chart-of-accounts', [FinancialStatementController::class, 'chartOfAccounts'])->name('chart-of-accounts');
        Route::get('/trial-balance', [FinancialStatementController::class, 'previewTrialBalance'])->name('trial-balance.preview');
        Route::get('/trial-balance/download', [FinancialStatementController::class, 'downloadTrialBalance'])->name('trial-balance.download');
        Route::get('/income-statement', [FinancialStatementController::class, 'previewIncomeStatement'])->name('income-statement.preview');
        Route::get('/income-statement/download', [FinancialStatementController::class, 'downloadIncomeStatement'])->name('income-statement.download');
        Route::get('/balance-sheet', [FinancialStatementController::class, 'previewBalanceSheet'])->name('balance-sheet.preview');
        Route::get('/balance-sheet/download', [FinancialStatementController::class, 'downloadBalanceSheet'])->name('balance-sheet.download');
    });

    // --- Receipts ---
    Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');

    // --- Account ---
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
});
