<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TelebirrPaymentConfirmationRequest;

/**
 * @deprecated Use TelebirrWebhookController instead.
 * This controller exists for backward compatibility and delegates to the new webhook controller.
 */
class TelebirrCallbackController extends Controller
{
    /**
     * Delegate to the new landlord-style webhook controller.
     *
     * @deprecated Use TelebirrWebhookController::paymentConfirmation directly.
     */
    public function handle(TelebirrPaymentConfirmationRequest $request)
    {
        return app(TelebirrWebhookController::class)->paymentConfirmation($request);
    }
}
