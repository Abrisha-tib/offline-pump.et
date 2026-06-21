<?php

namespace Tests\Feature;

use App\Models\Biller;
use App\Models\Customer;
use App\Models\MeterReading;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeterReadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_meter_reading_calculates_consumption_automatically(): void
    {
        $biller = Biller::factory()->create();
        $customer = Customer::factory()->for($biller)->create();

        // First reading - consumption equals current reading
        $reading1 = MeterReading::create([
            'biller_id' => $biller->id,
            'customer_id' => $customer->id,
            'current_reading' => 100.00,
            'reading_date' => now(),
            'status' => MeterReading::STATUS_PENDING,
        ]);

        $this->assertEquals(100.00, $reading1->consumption);
        $this->assertNull($reading1->previous_reading);

        // Second reading - consumption calculated from previous
        $reading2 = MeterReading::create([
            'biller_id' => $biller->id,
            'customer_id' => $customer->id,
            'current_reading' => 150.00,
            'reading_date' => now()->addMonth(),
            'status' => MeterReading::STATUS_PENDING,
        ]);

        $this->assertEquals(50.00, $reading2->consumption);
        $this->assertEquals(100.00, $reading2->previous_reading);
    }

    public function test_meter_reading_detects_anomaly(): void
    {
        $biller = Biller::factory()->create();
        $customer = Customer::factory()->for($biller)->create();

        // Create 3 normal readings to establish baseline
        for ($i = 1; $i <= 3; $i++) {
            MeterReading::create([
                'biller_id' => $biller->id,
                'customer_id' => $customer->id,
                'current_reading' => $i * 10.00,
                'reading_date' => now()->subMonths(4 - $i),
                'status' => MeterReading::STATUS_PENDING,
            ]);
        }

        // Anomalous reading (5x normal)
        $anomaly = MeterReading::create([
            'biller_id' => $biller->id,
            'customer_id' => $customer->id,
            'current_reading' => 500.00, // Way too high
            'reading_date' => now(),
            'status' => MeterReading::STATUS_PENDING,
        ]);

        $this->assertEquals(MeterReading::STATUS_FLAGGED, $anomaly->status);
        $this->assertStringContainsString('ANOMALY', $anomaly->notes);
    }

    public function test_billing_service_calculates_tiered_amount(): void
    {
        $service = new BillingService();

        $slabs = [
            ['limit' => 5, 'rate' => 2.50],
            ['limit' => 15, 'rate' => 4.00],
            ['limit' => null, 'rate' => 6.50],
        ];

        // 3 m³ consumption (first tier only)
        $this->assertEquals(7.50, $service->calculateTieredAmount(3, $slabs));

        // 10 m³ consumption (5 at 2.50 + 5 at 4.00 = 12.50 + 20.00)
        $this->assertEquals(32.50, $service->calculateTieredAmount(10, $slabs));

        // 20 m³ consumption (5 at 2.50 + 10 at 4.00 + 5 at 6.50 = 12.50 + 40.00 + 32.50)
        $this->assertEquals(85.00, $service->calculateTieredAmount(20, $slabs));
    }

    public function test_approve_flagged_reading(): void
    {
        $biller = Biller::factory()->create();
        $customer = Customer::factory()->for($biller)->create();

        $reading = MeterReading::create([
            'biller_id' => $biller->id,
            'customer_id' => $customer->id,
            'current_reading' => 999.00,
            'reading_date' => now(),
            'status' => MeterReading::STATUS_FLAGGED,
            'notes' => '[ANOMALY] Test',
        ]);

        $reading->approve('Verified with customer');

        $this->assertEquals(MeterReading::STATUS_PENDING, $reading->fresh()->status);
        $this->assertStringContainsString('[APPROVED]', $reading->fresh()->notes);
    }
}
