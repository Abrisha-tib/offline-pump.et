<?php

namespace App\Http\Controllers\Api;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TelebirrPaymentConfirmationRequest;
use App\Models\Biller;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\TelebirrCallback;
use App\Services\AuditService;
use App\Services\CacheService;
use App\Services\LedgerService;
use App\Support\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Landlord-style webhook controller for Telebirr callbacks.
 * Resolves tenant from payload rather than headers/subdomains.
 */
class TelebirrWebhookController extends Controller
{
    /**
     * Handle payment confirmation from Telebirr.
     * Tenant is resolved from the merch_order_id in the payload.
     */
    public function paymentConfirmation(TelebirrPaymentConfirmationRequest $request)
    {
        $payload = $request->validated();

        // ============================================================================
        // STEP 0: IMMEDIATELY STORE RAW CALLBACK (Store-then-Process Pattern)
        // This ensures we never lose a callback, even if validation fails later.
        // ============================================================================
        $rawPayload = $request->getContent();
        $headers = json_encode($request->headers->all());

        // Try to extract txn_id early for duplicate detection
        $gatewayTxnId = $payload['payment_order_id'] ?? $payload['trans_id'] ?? null;

        // Create the callback record immediately with 'received' status
        $callback = TelebirrCallback::create([
            'biller_id' => null, // Will be updated after tenant resolution
            'telebirr_txn_id' => $gatewayTxnId, // May be null if payload is malformed
            'status' => (string) ($payload['status'] ?? 'unknown'),
            'processing_status' => 'received',
            'payload' => $payload,
            'raw_payload' => $rawPayload,
            'headers' => $headers,
            'signature' => $payload['sign'] ?? null,
            'processed_at' => null,
            'error_message' => null,
        ]);

        Log::channel('stack')->info('telebirr_callback_received', [
            'callback_id' => $callback->id,
            'merch_order_id' => $payload['merch_order_id'] ?? null,
            'trans_id' => $gatewayTxnId,
        ]);

        // ============================================================================
        // STEP 1-5: VALIDATION & TENANT RESOLUTION (with error tracking)
        // ============================================================================
        try {
            // Step 1: Extract payment ID from merch_order_id
            $merchOrderId = $payload['merch_order_id'] ?? null;
            if (! $merchOrderId) {
                throw new \RuntimeException('Missing merch_order_id');
            }

            // Determine whether this is a regular bill payment (PAY-) or a
            // miscellaneous charge payment (CHG-).
            $isMiscCharge = str_starts_with($merchOrderId, 'CHG');

            if ($isMiscCharge) {
                // ── Misc charge payment path ──────────────────────────────
                // Format: CHG{id} (no hyphen — Telebirr requires ^[A-Za-z0-9]+$)
                $idPart = substr($merchOrderId, 3); // strip "CHG"

                if ($idPart === '' || ! ctype_digit($idPart)) {
                    throw new \RuntimeException('Invalid charge ID in merch_order_id: ' . $merchOrderId);
                }

                $chargeId = (int) $idPart;
                $charge   = \App\Models\MiscCharge::withoutGlobalScope(\App\Models\Concerns\TenantScoped::class)
                    ->find($chargeId);

                if (! $charge) {
                    throw new \RuntimeException('MiscCharge not found: ' . $chargeId);
                }

                // Find the initiated payment linked to this charge
                $payment = Payment::withoutGlobalScope(\App\Models\Concerns\TenantScoped::class)
                    ->where('charge_id', $chargeId)
                    ->where('status', \App\Enums\PaymentStatus::INITIATED->value)
                    ->latest()
                    ->first();

                if (! $payment) {
                    throw new \RuntimeException('No initiated payment found for charge: ' . $chargeId);
                }

                $biller = Biller::find($charge->biller_id);
            } elseif (str_starts_with($merchOrderId, 'PAY')) {
                // ── Regular bill payment path ─────────────────────────────
                $idPart = str_starts_with($merchOrderId, 'PAY-')
                    ? substr($merchOrderId, 4)
                    : substr($merchOrderId, 3);

                if ($idPart === '' || ! ctype_digit($idPart)) {
                    throw new \RuntimeException('Invalid payment ID in merch_order_id: ' . $merchOrderId);
                }

                $paymentId = (int) $idPart;
                $payment   = Payment::findForWebhook($paymentId);
                $charge    = null;

                if (! $payment) {
                    throw new \RuntimeException('Payment not found: ' . $paymentId);
                }

                $biller = Biller::find($payment->biller_id);
            } else {
                throw new \RuntimeException('Invalid merch_order_id format: ' . $merchOrderId);
            }

            if (! $biller || ! $biller->active) {
                throw new \RuntimeException('Invalid or inactive biller');
            }

            // Update callback with biller_id now that we know it
            $callback->update(['biller_id' => $biller->id]);

            // Step 4: Set tenant context
            Tenant::set($biller);

            // Step 5: Validate merchant if strict mode is enabled
            if (! $this->validateMerchant($request, $biller)) {
                throw new \RuntimeException('Invalid merchant ID for biller: ' . $biller->biller_code);
            }

            // Step 6: Verify signature
            if (! $this->verifySignature($payload)) {
                throw new \RuntimeException('Signature verification failed');
            }

            // Step 7: Replay protection
            if (isset($payload['timestamp'])) {
                $ts = (int) $payload['timestamp'];
                if ($ts > 0 && now()->diffInMinutes(Carbon::createFromTimestamp($ts)) > 10) {
                    throw new \RuntimeException('Stale callback (replay protection)');
                }
            }

            // Step 8: Consistency checks
            if (! empty($payload['customer_id']) && (int) $payload['customer_id'] !== (int) $payment->customer_id) {
                throw new \RuntimeException(
                    'Customer mismatch: expected ' . $payment->customer_id . ', got ' . $payload['customer_id']
                );
            }

            if (! empty($payload['bill_id']) && (int) $payload['bill_id'] !== (int) $payment->bill_id) {
                throw new \RuntimeException(
                    'Bill mismatch: expected ' . $payment->bill_id . ', got ' . $payload['bill_id']
                );
            }

            if (array_key_exists('amount', $payload) && $payload['amount'] !== null && $payload['amount'] !== '') {
                $amount = (float) $payload['amount'];
                if ($amount <= 0) {
                    throw new \RuntimeException('Invalid amount: ' . $amount);
                }

                if ($payment->bill && abs($amount - (float) $payment->bill->total_amount) > 0.01) {
                    throw new \RuntimeException(
                        'Amount mismatch: expected ' . $payment->bill->total_amount . ', got ' . $amount
                    );
                }
            }

            // Step 9: Check for duplicates
            if (! $gatewayTxnId) {
                throw new \RuntimeException('Missing transaction ID (payment_order_id or trans_id)');
            }

            $existingCallback = TelebirrCallback::query()
                ->where('telebirr_txn_id', $gatewayTxnId)
                ->where('processing_status', 'completed')
                ->first();

            if ($existingCallback) {
                Log::info('telebirr_payment_confirmation_duplicate', [
                    'merch_order_id' => $payload['merch_order_id'] ?? null,
                    'trans_id' => $payload['trans_id'] ?? null,
                ]);

                // Mark this callback as duplicate and return success
                $callback->update(['processing_status' => 'completed']);
                return response()->json(['ack' => true], Response::HTTP_OK);
            }

            // ============================================================================
            // STEP 10: PROCESS PAYMENT (within transaction)
            // ============================================================================
            $previousPaymentStatus = $payment->status?->value ?? (string) $payment->status;
            $previousBillStatus = $payment->bill ? ($payment->bill->status?->value ?? (string) $payment->bill->status) : null;

            $storedPayload = collect($payload)->only([
                'merch_order_id',
                'trans_id',
                'payment_order_id',
                'status',
                'sign',
            ])->toArray();

            DB::transaction(function () use ($payment, $storedPayload, $gatewayTxnId, $biller, $callback, $charge) {
                // Update callback to processing status
                $callback->update(['processing_status' => 'processing']);

                $callback->update([
                    'status'            => (string) ($storedPayload['status'] ?? 'unknown'),
                    'payload'           => $storedPayload,
                    'signature'         => $storedPayload['sign'] ?? null,
                    'processed_at'      => now(),
                    'processing_status' => 'completed',
                ]);

                $payment->update([
                    'status'         => PaymentStatus::SUCCESS,
                    'telebirr_txn_id' => $gatewayTxnId,
                    'paid_at'        => now(),
                    'receipt_number' => $payload['trans_id'] ?? $gatewayTxnId,
                    'raw_payload'    => $storedPayload,
                ]);

                if ($charge) {
                    // Misc charge payment — mark the charge as paid
                    $charge->update([
                        'status'     => \App\Models\MiscCharge::STATUS_PAID,
                        'payment_id' => $payment->id,
                        'paid_at'    => now(),
                    ]);
                } elseif ($payment->bill) {
                    // Regular bill payment
                    $payment->bill->update(['status' => BillStatus::PAID]);
                }

            });

            app(LedgerService::class)->recordPaymentSuccess($payment->fresh());

            // For misc charge payments, also record the charge-specific ledger entry
            if ($charge) {
                app(LedgerService::class)->recordMiscChargePayment($payment->fresh(), $charge->fresh());
            }

            /** @var AuditService $audit */
            $audit = app(AuditService::class);
            $audit->record([
                'user_id' => null,
                'biller_id' => $biller->id,
                'action' => 'payment.status_changed',
                'auditable_type' => Payment::class,
                'auditable_id' => $payment->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'from' => $previousPaymentStatus,
                    'to' => PaymentStatus::SUCCESS->value,
                    'telebirr_txn_id' => $gatewayTxnId,
                    'bill_status_from' => $previousBillStatus,
                    'bill_status_to' => BillStatus::PAID->value,
                ],
            ]);

            Log::channel('stack')->info('telebirr_callback_processed_successfully', [
                'callback_id' => $callback->id,
                'payment_id' => $payment->id,
                'trans_id' => $gatewayTxnId,
            ]);

            return response()->json(['ack' => true], Response::HTTP_OK);

        } catch (\Throwable $e) {
            // Log the failure and update callback with error details
            $errorMessage = $e->getMessage();

            Log::error('telebirr_callback_validation_failed', [
                'callback_id' => $callback->id,
                'error' => $errorMessage,
                'merch_order_id' => $payload['merch_order_id'] ?? null,
            ]);

            $callback->update([
                'processing_status' => 'failed',
                'error_message' => $errorMessage,
            ]);

            // Still return 200 OK to Telebirr to prevent retries
            // (we've stored the callback and will debug later)
            return response()->json(['ack' => true], Response::HTTP_OK);
        }
    }

    /**
     * Verify the signature from Telebirr.
     */
    private function verifySignature(array $payload): bool
    {
        $publicKey = config('services.telebirr.public_key');
        if (! $publicKey) {
            Log::warning('telebirr_public_key_missing');

            return false;
        }

        $sign = $payload['sign'] ?? null;
        if (! $sign) {
            return false;
        }

        $exclude = ['sign', 'sign_type', 'header', 'refund_info', 'openType', 'raw_request', 'biz_content', 'wallet_reference_data'];
        $fields = [];
        $map = [];

        foreach ($payload as $k => $v) {
            if (in_array($k, $exclude, true)) {
                continue;
            }
            $fields[] = $k;
            $map[$k] = $v;
        }

        sort($fields, SORT_STRING);
        $parts = [];
        foreach ($fields as $field) {
            $parts[] = $field.'='.$map[$field];
        }
        $origin = implode('&', $parts);

        $pub = openssl_pkey_get_public($publicKey);
        if (! $pub) {
            Log::warning('telebirr_public_key_invalid');

            return false;
        }

        $verified = openssl_verify($origin, base64_decode($sign), $pub, OPENSSL_ALGO_SHA256) === 1;
        openssl_free_key($pub);

        return $verified;
    }

    /**
     * Validate merchant ID against the biller.
     */
    private function validateMerchant($request, Biller $biller): bool
    {
        if (! $biller->merchant_id) {
            return true;
        }

        $strict = (bool) config('services.telebirr.strict_merchant', false);

        $merchant = $request->header('X-Merchant-Id');
        if (is_string($merchant) && trim($merchant) !== '') {
            return hash_equals($biller->merchant_id, trim($merchant));
        }

        $merchant = $request->input('merchant_id');
        if (is_string($merchant) && trim($merchant) !== '') {
            return hash_equals($biller->merchant_id, trim($merchant));
        }

        return $strict ? false : true;
    }
}
