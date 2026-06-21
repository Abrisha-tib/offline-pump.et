<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\AuditService;
use App\Services\CustomerQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves QR code images and handles token regeneration for the admin role.
 */
class CustomerQrController extends Controller
{
    public function __construct(
        private readonly CustomerQrService $qrService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Stream the customer's QR code as a PNG image.
     *
     * Route: GET /admin/customers/{customer}/qr
     * Used as the <img src="…"> target in the customer show view.
     */
    public function show(Request $request, int $customer): Response
    {
        try {
            $customer = Customer::findOrFail($customer);

            // Ensure the customer has a token (handles legacy records that pre-date
            // the migration back-fill, or any edge case where it's null).
            $this->qrService->ensureToken($customer);

            $png = $this->qrService->renderPng($customer);

            return response($png, 200, [
                'Content-Type'  => 'image/png',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma'        => 'no-cache',
                'Expires'       => '0',
            ]);
        } catch (\Throwable $e) {
            return response($e->getMessage(), 500, ['Content-Type' => 'text/plain']);
        }
    }

    /**
     * Regenerate the QR token, invalidating any previously printed QR codes.
     *
     * Route: POST /admin/customers/{customer}/qr/regenerate
     */
    public function regenerate(Request $request, int $customer): RedirectResponse
    {
        $customer = Customer::findOrFail($customer);

        $this->qrService->regenerateToken($customer);

        $this->auditService->record([
            'user_id'        => $request->user()?->id,
            'action'         => 'customer.qr_regenerated',
            'auditable_type' => Customer::class,
            'auditable_id'   => $customer->id,
            'ip'             => $request->ip(),
            'user_agent'     => $request->userAgent(),
        ]);

        return back()->with('status', __('customers.qr.regenerated'));
    }
}
