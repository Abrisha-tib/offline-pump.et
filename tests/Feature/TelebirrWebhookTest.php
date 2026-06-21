<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Biller;
use App\Models\Customer;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\TelebirrCallback;
use App\Enums\PaymentStatus;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class TelebirrWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // Reset tenant state to prevent test isolation issues
        Tenant::set(null);

        parent::tearDown();
    }

    public function test_payment_confirmation_rejects_missing_signature(): void
    {
        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
            ]);

        config(['services.telebirr.allow_ips' => ['127.0.0.1']]);

        $response = $this->withHeaders([
            'X-Biller-Code' => $biller->biller_code,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ])->postJson('/api/payment-confirmation', [
            'merch_order_id' => 'PAY-'.$payment->id,
            'payment_order_id' => 'gw-123',
            'trans_id' => 'tx-123',
            'status' => 'SUCCESS',
        ]);

        // With store-then-process, we always return 200 OK but record the failure
        $response->assertOk()->assertJson(['ack' => true]);

        // Verify the callback was stored with failed status
        $this->assertDatabaseHas('telebirr_callbacks', [
            'processing_status' => 'failed',
            'error_message' => 'Signature verification failed',
        ]);
    }

    public function test_payment_confirmation_persists_callback_and_audit(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $privateKeyPem);
        $publicKeyPem = openssl_pkey_get_details($key)['key'];

        config([
            'services.telebirr.public_key' => $publicKeyPem,
            'services.telebirr.allow_ips' => ['127.0.0.1'],
        ]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
                'status' => PaymentStatus::INITIATED->value,
            ]);

        $basePayload = [
            'merch_order_id' => 'PAY-'.$payment->id,
            'payment_order_id' => 'gw-222',
            'trans_id' => 'tx-222',
            'status' => 'SUCCESS',
            'merchant_id' => $biller->merchant_id,
        ];

        $payload = $basePayload + [
            'sign' => $this->signPayload($basePayload, $privateKeyPem),
        ];

        $headers = [
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        $response = $this->withHeaders($headers)->postJson('/api/payment-confirmation', $payload);

        $response->assertOk()->assertJson(['ack' => true]);

        $this->assertTrue(
            TelebirrCallback::query()->where('telebirr_txn_id', 'gw-222')->exists()
        );

        // With store-then-process, the callback record serves as the audit trail
        $this->assertDatabaseHas('telebirr_callbacks', [
            'telebirr_txn_id' => 'gw-222',
            'processing_status' => 'completed',
        ]);

        $payment->refresh();
        $bill->refresh();

        $this->assertSame('success', $payment->status?->value ?? (string) $payment->status);
        $this->assertSame('gw-222', $payment->telebirr_txn_id);
        $this->assertSame('paid', $bill->status?->value ?? (string) $bill->status);
        $this->assertTrue(in_array($payment->receipt_number, ['tx-222', 'gw-222', null], true));
    }

    public function test_payment_confirmation_accepts_valid_signature(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $privateKeyPem);
        $publicKeyPem = openssl_pkey_get_details($key)['key'];

        config([
            'services.telebirr.public_key' => $publicKeyPem,
            'services.telebirr.allow_ips' => ['127.0.0.1'],
        ]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
            ]);

        $basePayload = [
            'merch_order_id' => 'PAY-'.$payment->id,
            'payment_order_id' => 'gw-456',
            'trans_id' => 'tx-456',
            'status' => 'SUCCESS',
            'merchant_id' => $biller->merchant_id,
        ];

        $payload = $basePayload + [
            'sign' => $this->signPayload($basePayload, $privateKeyPem),
        ];

        $response = $this->withHeaders([
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ])->postJson('/api/payment-confirmation', $payload);

        $response->assertOk()->assertJson(['ack' => true]);
    }

    public function test_payment_confirmation_rejects_wrong_merchant_when_strict(): void
    {
        config([
            'services.telebirr.strict_merchant' => true,
            'services.telebirr.allow_ips' => ['127.0.0.1'],
        ]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
            ]);

        $response = $this->withHeaders([
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => 'WRONG',
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ])->postJson('/api/payment-confirmation', [
            'merch_order_id' => 'PAY-'.$payment->id,
            'payment_order_id' => 'gw-789',
            'trans_id' => 'tx-789',
            'status' => 'SUCCESS',
        ]);

        // With store-then-process, we always return 200 OK but record the failure
        $response->assertOk()->assertJson(['ack' => true]);

        // Verify the callback was stored with failed status
        $this->assertDatabaseHas('telebirr_callbacks', [
            'processing_status' => 'failed',
            'error_message' => 'Invalid merchant ID for biller: ' . $biller->biller_code,
        ]);
    }

    public function test_payment_confirmation_rejects_bad_signature(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $privateKeyPem);
        $publicKeyPem = openssl_pkey_get_details($key)['key'];

        config([
            'services.telebirr.public_key' => $publicKeyPem,
            'services.telebirr.allow_ips' => ['127.0.0.1'],
        ]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
            ]);

        $payload = [
            'merch_order_id' => 'PAY-'.$payment->id,
            'payment_order_id' => 'gw-000',
            'trans_id' => 'tx-000',
            'status' => 'SUCCESS',
            'merchant_id' => $biller->merchant_id,
            'sign' => 'invalid-signature',
        ];

        $response = $this->withHeaders([
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ])->postJson('/api/payment-confirmation', $payload);

        // With store-then-process, we always return 200 OK but record the failure
        $response->assertOk()->assertJson(['ack' => true]);

        // Verify the callback was stored with failed status
        $this->assertDatabaseHas('telebirr_callbacks', [
            'processing_status' => 'failed',
            'error_message' => 'Signature verification failed',
        ]);
    }

    public function test_payment_confirmation_rejects_disallowed_ip(): void
    {
        config([
            'services.telebirr.allow_ips' => ['127.0.0.1'],
        ]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
            ]);

        $response = $this->withHeaders([
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '10.0.0.1',
            'REMOTE_ADDR' => '10.0.0.1',
        ])->postJson('/api/payment-confirmation', [
            'merch_order_id' => 'PAY-'.$payment->id,
            'payment_order_id' => 'gw-999',
            'trans_id' => 'tx-999',
            'status' => 'SUCCESS',
        ]);

        $response->assertStatus(403);
    }

    public function test_payment_confirmation_hits_rate_limit(): void
    {
        RateLimiter::for('telebirr-callback', function (Request $request) {
            return Limit::perMinute(1)->by($request->ip());
        });

        config([
            'services.telebirr.allow_ips' => ['127.0.0.1'],
        ]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
            ]);

        $headers = [
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        $payload = [
            'merch_order_id' => 'PAY-'.$payment->id,
            'payment_order_id' => 'gw-rate-1',
            'trans_id' => 'tx-rate-1',
            'status' => 'SUCCESS',
        ];

        $this->withHeaders($headers)->postJson('/api/payment-confirmation', $payload);

        $response = $this->withHeaders($headers)->postJson('/api/payment-confirmation', $payload);

        $response->assertStatus(429);
    }

    public function test_bill_inquiry_hits_rate_limit(): void
    {
        RateLimiter::for('telebirr', function (Request $request) {
            return Limit::perMinute(1)->by($request->ip());
        });

        config([
            'services.telebirr.allow_ips' => ['127.0.0.1'],
        ]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $headers = [
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        $payload = [
            'reference_code' => $customer->reference_code,
        ];

        $this->withHeaders($headers)->postJson('/api/bill-inquiry', $payload);

        $response = $this->withHeaders($headers)->postJson('/api/bill-inquiry', $payload);

        $response->assertStatus(429);
    }

    public function test_payment_confirmation_rejects_missing_required_fields(): void
    {
        config(['services.telebirr.allow_ips' => ['127.0.0.1']]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $headers = [
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        // Missing merch_order_id and payment_order_id
        $response = $this->withHeaders($headers)->postJson('/api/payment-confirmation', [
            'status' => 'SUCCESS',
        ]);

        // With store-then-process, we always return 200 OK but record the failure
        $response->assertOk()->assertJson(['ack' => true]);

        // Verify the callback was stored with failed status
        $this->assertDatabaseHas('telebirr_callbacks', [
            'processing_status' => 'failed',
        ]);
    }

    public function test_payment_confirmation_rejects_invalid_merch_order_id_format(): void
    {
        config(['services.telebirr.allow_ips' => ['127.0.0.1']]);

        $biller = Biller::factory()->create([
            'biller_code' => 'TEST123',
            'merchant_id' => 'MERCH-OK',
        ]);

        $headers = [
            'X-Biller-Code' => $biller->biller_code,
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        $response = $this->withHeaders($headers)->postJson('/api/payment-confirmation', [
            'merch_order_id' => 'INVALID123',
            'payment_order_id' => 'gw-bad',
            'trans_id' => 'tx-bad',
            'status' => 'SUCCESS',
        ]);

        // With store-then-process, we always return 200 OK but record the failure
        $response->assertOk()->assertJson(['ack' => true]);

        // Verify the callback was stored with failed status
        $this->assertDatabaseHas('telebirr_callbacks', [
            'processing_status' => 'failed',
        ]);
    }

    /**
     * @test
     * This is the key test for landlord-style webhook routing.
     * The webhook should work WITHOUT X-Biller-Code header by resolving
     * tenant from the merch_order_id -> payment -> biller relationship.
     */
    public function test_payment_confirmation_works_without_biller_code_header(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $privateKeyPem);
        $publicKeyPem = openssl_pkey_get_details($key)['key'];

        config([
            'services.telebirr.public_key' => $publicKeyPem,
            'services.telebirr.allow_ips' => ['127.0.0.1'],
        ]);

        $biller = Biller::factory()->create([
            'biller_code' => 'NOHEADER',
            'merchant_id' => 'MERCH-NOHEADER',
        ]);

        $customer = Customer::factory()->create([
            'biller_id' => $biller->id,
        ]);

        $bill = Bill::factory()
            ->for($biller)
            ->for($customer)
            ->create();

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
                'status' => PaymentStatus::INITIATED->value,
            ]);

        $basePayload = [
            'merch_order_id' => 'PAY-'.$payment->id,
            'payment_order_id' => 'gw-noheader',
            'trans_id' => 'tx-noheader',
            'status' => 'SUCCESS',
            'merchant_id' => $biller->merchant_id,
        ];

        $payload = $basePayload + [
            'sign' => $this->signPayload($basePayload, $privateKeyPem),
        ];

        // Note: NO X-Biller-Code header - this is the key difference!
        $response = $this->withHeaders([
            'X-Merchant-Id' => $biller->merchant_id,
            'X-Forwarded-For' => '127.0.0.1',
            'REMOTE_ADDR' => '127.0.0.1',
        ])->postJson('/api/payment-confirmation', $payload);

        // Should succeed because tenant is resolved from payment record
        $response->assertOk()->assertJson(['ack' => true]);

        // Verify the callback was recorded with correct biller and completed status
        $this->assertDatabaseHas('telebirr_callbacks', [
            'telebirr_txn_id' => 'gw-noheader',
            'status' => 'SUCCESS',
            'biller_id' => $biller->id,
            'processing_status' => 'completed',
        ]);
    }

    private function signPayload(array $payload, string $privateKeyPem): string
    {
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

        openssl_sign($origin, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);

        return base64_encode($signature);
    }
}
