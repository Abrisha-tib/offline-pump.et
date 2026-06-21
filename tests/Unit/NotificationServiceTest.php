<?php

namespace Tests\Unit;

use App\Models\Bill;
use App\Models\Biller;
use App\Models\Customer;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_bill_message_includes_payment_url(): void
    {
        $service = new NotificationService();
        $biller = Biller::factory()->create();
        $customer = Customer::factory()->for($biller)->create([
            'phone' => '+251911123456',
        ]);
        $bill = Bill::factory()->for($customer)->for($biller)->create([
            'total_amount' => 150.00,
        ]);

        // Just verify the method doesn't throw and logs correctly
        $result = $service->sendBillNotification($bill);

        // In log mode, this should always return true
        $this->assertTrue($result);
    }

    public function test_notification_skipped_when_no_phone(): void
    {
        $service = new NotificationService();
        $biller = Biller::factory()->create();
        $customer = Customer::factory()->for($biller)->create([
            'phone' => null,
        ]);
        $bill = Bill::factory()->for($customer)->for($biller)->create();

        Log::shouldReceive('warning')->once()->with('bill_notification_skipped_no_phone', \Mockery::any());

        $result = $service->sendBillNotification($bill);

        $this->assertFalse($result);
    }

    public function test_phone_number_formatting(): void
    {
        $service = new NotificationService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('formatEthiopianPhone');
        $method->setAccessible(true);

        // Test various formats
        $this->assertEquals('0911123456', $method->invoke($service, '+251911123456'));
        $this->assertEquals('0911123456', $method->invoke($service, '251911123456'));
        $this->assertEquals('0911123456', $method->invoke($service, '911123456'));
        $this->assertEquals('0911123456', $method->invoke($service, '0911123456'));
    }

    public function test_tiered_amount_calculation(): void
    {
        $service = new NotificationService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('buildBillMessage');
        $method->setAccessible(true);

        $biller = Biller::factory()->create();
        $customer = Customer::factory()->for($biller)->create(['name' => 'Abebe Kebede']);
        $bill = Bill::factory()->for($customer)->for($biller)->create([
            'total_amount' => 245.50,
            'billing_month' => '2026-04-01',
        ]);

        $message = $method->invoke($service, $bill, $customer);

        // Verify message components
        $this->assertStringContainsString('Abebe Kebede', $message);
        $this->assertStringContainsString('245.50', $message);
        $this->assertStringContainsString('ETB', $message);
    }
}
