<?php

namespace App\Services;

use App\Models\Customer;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Illuminate\Support\Facades\URL;

/**
 * Handles QR token lifecycle and QR image generation for customers.
 *
 * Design decisions:
 *  - The QR encodes a *signed* URL so the destination cannot be forged.
 *  - The token itself is stored on the customer row so it can be regenerated
 *    (e.g. if a meter is reassigned) without changing the customer's primary key.
 *  - Image generation is done on-the-fly — no files stored on disk.
 */
class CustomerQrService
{
    /**
     * Generate and persist a fresh QR token for the given customer.
     * Safe to call on existing customers (idempotent if token already set,
     * but can be forced with $force = true for regeneration).
     */
    public function ensureToken(Customer $customer, bool $force = false): Customer
    {
        if ($force || empty($customer->qr_token)) {
            $customer->update(['qr_token' => $this->generateToken()]);
        }

        return $customer;
    }

    /**
     * Regenerate the QR token (invalidates any previously printed QR codes).
     * Should be called when a meter is replaced or the customer is reassigned.
     */
    public function regenerateToken(Customer $customer): Customer
    {
        return $this->ensureToken($customer, force: true);
    }

    /**
     * Build the signed URL that gets encoded into the QR image.
     *
     * The URL resolves to the worker meter-reading create form with the
     * customer pre-selected. Using a signed URL means:
     *  - The token in the QR is validated server-side on every scan.
     *  - Tampering with the customer_id param invalidates the signature.
     *  - Expiry is intentionally omitted (QR codes are printed on meters
     *    and must work indefinitely until explicitly regenerated).
     */
    public function buildScanUrl(Customer $customer): string
    {
        return URL::signedRoute('customers.qr.scan', [
            'token' => $customer->qr_token,
        ]);
    }

    /**
     * Render the QR code as a raw PNG binary string.
     *
     * Uses Error Correction Level M (15% recovery) — a good balance between
     * data density and resilience to dirt/damage on a physical meter label.
     */
    public function renderPng(Customer $customer, int $size = 300): string
    {
        $url = $this->buildScanUrl($customer);

        $builder = new Builder();
        $result  = $builder->build(
            data:               $url,
            size:               $size,
            margin:             12,
            encoding:           new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        return $result->getString();
    }

    /**
     * Render the QR code as a base64 data URI suitable for an <img src="…">.
     * Useful when embedding the QR inline in a Blade view without a round-trip.
     */
    public function renderDataUri(Customer $customer, int $size = 300): string
    {
        $png = $this->renderPng($customer, $size);

        return 'data:image/png;base64,' . base64_encode($png);
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function generateToken(): string
    {
        return bin2hex(random_bytes(32)); // 256-bit entropy
    }
}
