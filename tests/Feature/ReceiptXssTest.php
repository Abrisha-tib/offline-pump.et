<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptXssTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_html_escapes_bill_notes(): void
    {
        $payload = "<script>alert('xss')</script>";

        $bill = Bill::factory()->create([
            'notes' => $payload,
        ]);

        $payment = Payment::factory()
            ->for($bill, 'bill')
            ->create();

        $payment->loadMissing(['bill', 'customer']);

        $html = (string) view('receipts.default', ['payment' => $payment])->render();

        $this->assertStringNotContainsString($payload, $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', $html);
    }
}
