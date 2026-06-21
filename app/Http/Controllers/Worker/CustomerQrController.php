<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\CustomerQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Handles QR scan resolution for the worker role.
 *
 * The URL encoded in every customer QR code points to the `scan` action here.
 * Laravel's signed URL middleware validates the signature before this controller
 * is ever reached, so we only need to look up the customer and redirect.
 */
class CustomerQrController extends Controller
{
    public function __construct(
        private readonly CustomerQrService $qrService,
    ) {}

    /**
     * Resolve a scanned QR token and redirect to the meter-reading create form
     * with the customer pre-selected.
     *
     * Route: GET /worker/qr/scan?token={token}&signature={sig}
     * Middleware: signed (validates Laravel URL signature)
     */
    public function scan(Request $request): RedirectResponse
    {
        $token = $request->query('token');

        $customer = Customer::where('qr_token', $token)
            ->firstOrFail();

        return redirect()->route('meter-readings.create', [
            'customer_id' => $customer->id,
        ]);
    }
}
