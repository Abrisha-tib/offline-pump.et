<?php

namespace App\Http\Controllers\Api;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TelebirrBillInquiryRequest;
use App\Http\Requests\Api\TelebirrPaymentConfirmationRequest;
use App\Models\Bill;
use App\Models\BillerSetting;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\TelebirrCallback;
use App\Services\AuditService;
use App\Services\CacheService;
use App\Services\LedgerService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class TelebirrApiController extends Controller
{
    public function billInquiry(TelebirrBillInquiryRequest $request)
    {
        if (! $this->validateMerchant($request)) {
            return response()->json(['message' => 'Invalid merchant'], Response::HTTP_FORBIDDEN);
        }

        $data = $request->validated();
        $referenceCode = $data['reference_code'];

        // Use cached customer lookup - high traffic endpoint
        $customer = CacheService::getCustomerByReference($referenceCode, function () use ($referenceCode) {
            return Customer::all()->first(function ($customer) use ($referenceCode) {
                return $customer->reference_code === $referenceCode;
            });
        });

        if (! $customer) {
            return response()->json(['message' => 'Customer not found'], Response::HTTP_NOT_FOUND);
        }

        // Cache bill inquiry result with short TTL (bill data changes with payments)
        $inquiryData = CacheService::getBillInquiry($customer->id, function () use ($customer) {
            $bill = Bill::query()
                ->where('customer_id', $customer->id)
                ->orderByDesc('billing_month')
                ->first();

            if (! $bill) {
                return ['error' => 'no_bill'];
            }

            if ($bill->status === BillStatus::PAID) {
                return ['error' => 'already_paid', 'bill' => $bill];
            }

            // Calculate penalty on-the-fly based on settings
            $calculatedPenalty = $this->calculatePenalty($bill);

            return [
                'bill' => $bill,
                'penalty' => $calculatedPenalty,
                'customer_data' => $customer->only(['name', 'meter_no', 'reference_code']),
            ];
        });

        // Handle cached error responses
        if (isset($inquiryData['error'])) {
            return match($inquiryData['error']) {
                'no_bill' => response()->json(['message' => 'No bill found'], Response::HTTP_NOT_FOUND),
                'already_paid' => response()->json(['message' => 'Bill already paid'], Response::HTTP_CONFLICT),
                default => response()->json(['message' => 'Unknown error'], Response::HTTP_INTERNAL_SERVER_ERROR),
            };
        }

        return response()->json([
            'biller_code' => Tenant::get()?->biller_code,
            'customer' => $inquiryData['customer_data'],
            'bill' => [
                'bill_id' => $inquiryData['bill']->id,
                'billing_month' => optional($inquiryData['bill']->billing_month)->format('Y-m'),
                'amount' => $inquiryData['bill']->amount,
                'penalty_amount' => $inquiryData['penalty'],
                'total_amount' => $inquiryData['bill']->amount + $inquiryData['penalty'],
                'status' => (string) $inquiryData['bill']->status,
                'due_date' => optional($inquiryData['bill']->due_date)->toDateString(),
            ],
        ], Response::HTTP_OK);
    }

    /**
     * @deprecated Use TelebirrWebhookController::paymentConfirmation instead.
     * This method requires tenant middleware and won't work with blind Telebirr callbacks.
     * Kept for backward compatibility only.
     */
    public function paymentConfirmation(TelebirrPaymentConfirmationRequest $request)
    {
        // Delegate to the new landlord-style webhook controller
        return app(TelebirrWebhookController::class)->paymentConfirmation($request);
    }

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

    private function validateMerchant(Request $request): bool
    {
        $biller = Tenant::get();
        if (! $biller || ! $biller->merchant_id) {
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

    /**
     * Calculate penalty on-the-fly based on biller settings (cached)
     */
    private function calculatePenalty(Bill $bill): float
    {
        // Get biller settings from cache
        $settings = CacheService::getBillerSettings(Tenant::id(), function () {
            return BillerSetting::first();
        });

        // If no settings or bill has no due date, return existing penalty
        if (! $settings || ! $bill->due_date) {
            return (float) ($bill->penalty_amount ?? 0);
        }

        // Check if bill is past grace period
        $now = now();
        $gracePeriodDays = (int) ($settings->penalty_grace_period_days ?? 0);
        $penaltyStartDate = $bill->due_date->copy()->addDays($gracePeriodDays);

        // If not past grace period, no penalty
        if ($now->lessThan($penaltyStartDate)) {
            return (float) ($bill->penalty_amount ?? 0);
        }

        // Calculate days overdue (after grace period)
        $daysOverdue = (int) $now->diffInDays($penaltyStartDate);

        // Get penalty configuration
        $penaltyType = $settings->penalty_type ?? 'flat';
        $penaltyAmount = (float) ($settings->penalty_amount ?? 0);
        $penaltyPercentage = (float) ($settings->penalty_percentage ?? 0);
        $maxPenalty = (float) ($settings->penalty_max ?? 0);

        $calculatedPenalty = 0.0;

        switch ($penaltyType) {
            case 'daily':
                // Daily rate: penalty_amount × days_overdue
                $calculatedPenalty = $penaltyAmount * $daysOverdue;
                break;

            case 'percentage':
                // Percentage: bill_amount × (penalty_percentage / 100)
                $calculatedPenalty = $bill->amount * ($penaltyPercentage / 100);
                break;

            case 'flat':
            default:
                // Flat rate: fixed penalty amount (one-time)
                $calculatedPenalty = $penaltyAmount;
                break;
        }

        // Apply maximum penalty cap if set
        if ($maxPenalty > 0 && $calculatedPenalty > $maxPenalty) {
            $calculatedPenalty = $maxPenalty;
        }

        return round($calculatedPenalty, 2);
    }
}
