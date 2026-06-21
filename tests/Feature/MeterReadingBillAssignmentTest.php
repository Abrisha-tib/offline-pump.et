<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Biller;
use App\Models\Customer;
use App\Models\MeterReading;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeterReadingBillAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_meter_reading_gets_linked_to_bill_on_generation(): void
    {
        $biller = Biller::factory()->create();
        $user = User::factory()->for($biller)->create();
        $customer = Customer::factory()->for($biller)->create();

        // Create a reading
        $reading = MeterReading::create([
            'biller_id' => $biller->id,
            'customer_id' => $customer->id,
            'current_reading' => 100.00,
            'reading_date' => now(),
            'status' => MeterReading::STATUS_PENDING,
            'read_by' => $user->id,
        ]);

        $this->assertNull($reading->bill_id);
        $this->assertEquals(MeterReading::STATUS_PENDING, $reading->status);

        // Generate bill from reading
        $service = new BillingService();
        $bill = $service->generateBillFromReading($reading);

        // Refresh and check assignment
        $reading->refresh();
        $this->assertEquals($bill->id, $reading->bill_id);
        $this->assertEquals(MeterReading::STATUS_BILLED, $reading->status);

        // Refresh bill to load relationship
        $bill->refresh();
        
        // Check bill has the reading relationship
        $this->assertEquals($reading->id, $bill->meterReading?->id);
        $this->assertNotNull($bill->notes);
        $this->assertStringContainsString('Generated from meter reading', $bill->notes);
    }

    public function test_reading_can_be_unlinked_from_bill(): void
    {
        $biller = Biller::factory()->create();
        $user = User::factory()->for($biller)->create();
        $customer = Customer::factory()->for($biller)->create();

        // Create reading and bill
        $reading = MeterReading::create([
            'biller_id' => $biller->id,
            'customer_id' => $customer->id,
            'current_reading' => 50.00,
            'reading_date' => now(),
            'status' => MeterReading::STATUS_PENDING,
        ]);

        $service = new BillingService();
        $bill = $service->generateBillFromReading($reading);

        $reading->refresh();
        $this->assertNotNull($reading->bill_id);

        // Unlink the reading
        $reading->update([
            'bill_id' => null,
            'status' => MeterReading::STATUS_PENDING,
        ]);

        $reading->refresh();
        $this->assertNull($reading->bill_id);
        $this->assertEquals(MeterReading::STATUS_PENDING, $reading->status);
    }

    public function test_bill_amount_based_on_consumption_calculation(): void
    {
        $biller = Biller::factory()->create();
        $customer = Customer::factory()->for($biller)->create();

        // First reading: baseline
        MeterReading::create([
            'biller_id' => $biller->id,
            'customer_id' => $customer->id,
            'current_reading' => 1000.00,
            'reading_date' => now()->subMonth(),
            'status' => MeterReading::STATUS_BILLED,
        ]);

        // Second reading: 150 units consumed
        $reading = MeterReading::create([
            'biller_id' => $biller->id,
            'customer_id' => $customer->id,
            'current_reading' => 1150.00,
            'reading_date' => now(),
            'status' => MeterReading::STATUS_PENDING,
        ]);

        $this->assertEquals(150.00, $reading->consumption);

        // Generate bill
        $service = new BillingService();
        $bill = $service->generateBillFromReading($reading);

        // With 4-tier default slabs:
        // 0-5 @ 2.50 = 12.50
        // 5-15 @ 4.00 = 40.00
        // 15-30 @ 6.50 = 97.50
        // 30-150 @ 10.00 = 1200.00
        // Total = 1350.00
        $this->assertGreaterThan(0, $bill->total_amount);
        $this->assertEquals(1350.00, $bill->total_amount);
    }
}
