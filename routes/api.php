<?php

use App\Http\Controllers\Api\TelebirrApiController;
use App\Http\Controllers\Api\TelebirrWebhookController;
use App\Http\Controllers\Api\CustomerDuplicateController;
use Illuminate\Support\Facades\Route;

/**
 * Bill inquiry endpoint - requires tenant resolution via headers/subdomain.
 * Telebirr hits this to check customer/bill status.
 */
Route::middleware(['resolve_tenant', 'require_tenant', 'telebirr_ip_allowlist'])->group(function () {
    Route::post('bill-inquiry', [TelebirrApiController::class, 'billInquiry'])->middleware('throttle:telebirr');
});

/**
 * Payment confirmation webhook - landlord style, no tenant middleware.
 * Tenant is resolved from the merch_order_id in the payload.
 * This allows Telebirr to send callbacks to a single URL without custom headers.
 */
Route::middleware(['telebirr_ip_allowlist'])->group(function () {
    Route::post('payment-confirmation', [TelebirrWebhookController::class, 'paymentConfirmation'])->middleware('throttle:telebirr-callback');
});

Route::middleware(['auth', 'resolve_tenant', 'require_tenant'])->group(function () {
    Route::get('/customers/check-duplicates', [CustomerDuplicateController::class, 'check'])
        ->middleware('throttle:api');
});

Route::get('/health', fn () => ['status' => 'running'])
    ->middleware('throttle:health');
