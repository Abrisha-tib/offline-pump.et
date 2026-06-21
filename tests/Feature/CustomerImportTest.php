<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Feature tests for the hardened batch customer import endpoint.
 *
 * Covers the security recommendations from audit finding 6.2:
 *   - Batch size cap (max 100 rows)
 *   - Per-record strict validation
 *   - Duplicate reference_code / meter_no rejection
 *   - Route-level throttle (2 per 10 min)
 *   - Anomaly detection (5 per hour)
 *   - DB transaction atomicity (bad row rolls back the whole batch)
 */
class CustomerImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Create permission and an admin user who has it
        Permission::firstOrCreate(['name' => 'create_customers', 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo('create_customers');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Build an in-memory CSV UploadedFile with $rowCount data rows.
     */
    private function makeCsv(int $rowCount, array $overrideRow = []): UploadedFile
    {
        $lines = ["name,reference_code,meter_no,meter_inch,phone,kebele,address,customer_type,status\n"];

        for ($i = 1; $i <= $rowCount; $i++) {
            $defaults = [
                "Customer {$i}",       // name
                "",                    // reference_code (auto-generate)
                "MTR-{$i}",            // meter_no
                "1",                   // meter_inch (ID → 0.5)
                "0911000{$i}",         // phone
                "Kebele {$i}",         // kebele
                "Address {$i}",        // address
                "1",                   // customer_type (ID → personnel)
                "active",              // status
            ];
            $row = array_replace($defaults, $overrideRow);
            $lines[] = implode(',', $row) . "\n";
        }

        $content = implode('', $lines);

        // Write to a temp file and wrap with UploadedFile
        $tmpPath = tempnam(sys_get_temp_dir(), 'import_test_');
        file_put_contents($tmpPath, $content);

        return new UploadedFile($tmpPath, 'customers.csv', 'text/csv', null, true);
    }

    /**
     * Build a CSV with a specific raw row (columns in order).
     */
    private function makeCsvWithRow(array $row): UploadedFile
    {
        $content  = "name,reference_code,meter_no,meter_inch,phone,kebele,address,customer_type,status\n";
        $content .= implode(',', $row) . "\n";

        $tmpPath = tempnam(sys_get_temp_dir(), 'import_test_');
        file_put_contents($tmpPath, $content);

        return new UploadedFile($tmpPath, 'customers.csv', 'text/csv', null, true);
    }

    private function postImport(UploadedFile $file)
    {
        return $this->actingAs($this->admin)
            ->post(route('customers.import.store'), ['file' => $file]);
    }

    // =========================================================================
    // 1. Happy-path
    // =========================================================================

    public function test_valid_csv_with_under_limit_rows_succeeds(): void
    {
        $file = $this->makeCsv(5);
        $response = $this->postImport($file);

        $response->assertRedirect(route('customers.import'));
        $response->assertSessionHas('import_results');

        $results = session('import_results');
        $this->assertEquals(5, $results['imported']);
        $this->assertEquals(0, $results['failed']);
    }

    // =========================================================================
    // 2. Batch size cap
    // =========================================================================

    public function test_csv_exceeding_100_rows_is_rejected(): void
    {
        $file = $this->makeCsv(101);
        $response = $this->postImport($file);

        // Should fail validation before any DB write
        $response->assertSessionHasErrors('file');
        $this->assertEquals(0, Customer::count());
    }

    public function test_csv_with_exactly_100_rows_is_accepted(): void
    {
        $file = $this->makeCsv(100);
        $response = $this->postImport($file);

        $response->assertRedirect(route('customers.import'));
        $results = session('import_results');
        $this->assertEquals(100, $results['imported']);
    }

    // =========================================================================
    // 3. Per-record strict validation
    // =========================================================================

    public function test_row_with_missing_name_is_rejected(): void
    {
        $file = $this->makeCsvWithRow(['', '', 'MTR-X', '1', '', '', '', '1', 'active']);
        $response = $this->postImport($file);

        $results = session('import_results');
        $this->assertNotNull($results);
        $this->assertEquals(0, $results['imported']);
        $this->assertGreaterThan(0, $results['failed']);
    }

    public function test_row_with_invalid_meter_inch_is_rejected(): void
    {
        // 999 is outside [0.1, 24]
        $file = $this->makeCsvWithRow(['John Doe', '', 'MTR-Y', '999', '0911000001', '', '', '1', 'active']);
        $response = $this->postImport($file);

        $results = session('import_results');
        $this->assertEquals(0, $results['imported']);
        $this->assertStringContainsString('meter_inch', $results['errors'][0]);
    }

    public function test_row_with_invalid_customer_type_is_rejected(): void
    {
        // customer_type 'hacker' is not in the whitelist
        $file = $this->makeCsvWithRow(['Jane Doe', '', 'MTR-Z', '1', '', '', '', 'hacker', 'active']);
        $response = $this->postImport($file);

        $results = session('import_results');
        $this->assertEquals(0, $results['imported']);
        $this->assertGreaterThan(0, $results['failed']);
    }

    public function test_row_with_invalid_status_is_rejected(): void
    {
        $file = $this->makeCsvWithRow(['Jane Doe', '', 'MTR-ZZ', '1', '', '', '', '1', 'superadmin']);
        $response = $this->postImport($file);

        $results = session('import_results');
        $this->assertEquals(0, $results['imported']);
        $this->assertStringContainsString('status', $results['errors'][0]);
    }

    public function test_row_with_invalid_phone_format_is_rejected(): void
    {
        $file = $this->makeCsvWithRow(['Jane Doe', '', 'MTR-P', '1', 'not-a-phone!!!', '', '', '1', 'active']);
        $response = $this->postImport($file);

        $results = session('import_results');
        $this->assertEquals(0, $results['imported']);
        $this->assertStringContainsString('phone', $results['errors'][0]);
    }

    // =========================================================================
    // 4. Uniqueness checks
    // =========================================================================

    public function test_duplicate_reference_code_is_rejected(): void
    {
        Customer::factory()->create(['reference_code' => 'REF-001']);

        $file = $this->makeCsvWithRow(['John Doe', 'REF-001', 'MTR-NEW', '1', '', '', '', '1', 'active']);
        $response = $this->postImport($file);

        $results = session('import_results');
        $this->assertEquals(0, $results['imported']);
        $this->assertGreaterThan(0, $results['failed']);
    }

    public function test_duplicate_meter_no_is_rejected(): void
    {
        Customer::factory()->create(['meter_no' => 'MTR-DUP']);

        $file = $this->makeCsvWithRow(['John Doe', '', 'MTR-DUP', '1', '', '', '', '1', 'active']);
        $response = $this->postImport($file);

        $results = session('import_results');
        $this->assertEquals(0, $results['imported']);
        $this->assertGreaterThan(0, $results['failed']);
    }

    // =========================================================================
    // 5. DB transaction atomicity
    // =========================================================================

    public function test_single_bad_row_rolls_back_entire_batch(): void
    {
        // Row 1 is valid, row 2 has invalid customer_type — nothing should be inserted
        $content  = "name,reference_code,meter_no,meter_inch,phone,kebele,address,customer_type,status\n";
        $content .= "Valid Customer,,MTR-001,1,0911000001,,,1,active\n";
        $content .= "Bad Customer,,MTR-002,1,0911000002,,,INVALID,active\n";

        $tmpPath = tempnam(sys_get_temp_dir(), 'import_test_');
        file_put_contents($tmpPath, $content);
        $file = new UploadedFile($tmpPath, 'customers.csv', 'text/csv', null, true);

        $before = Customer::count();
        $this->postImport($file);

        // No new records should exist because the batch was rejected during validation pass
        $this->assertEquals($before, Customer::count());
    }

    // =========================================================================
    // 6. Route throttle (2 per 10 minutes)
    // =========================================================================

    public function test_third_import_within_10_minutes_is_throttled(): void
    {
        // Two successful requests should go through
        for ($i = 0; $i < 2; $i++) {
            $file = $this->makeCsv(1);
            $response = $this->postImport($file);
            $this->assertNotEquals(429, $response->getStatusCode(), "Request {$i} should not be throttled");
        }

        // Third request within the same window must be throttled
        $file = $this->makeCsv(1);
        $response = $this->postImport($file);
        $response->assertStatus(429);
    }

    // =========================================================================
    // 7. Anomaly detection (5 per rolling hour)
    // =========================================================================

    public function test_import_beyond_anomaly_threshold_is_blocked(): void
    {
        $threshold = (int) config('customers.import_anomaly_threshold', 5);
        $userId    = $this->admin->id;

        // Pre-fill the cache counter to just below the threshold
        Cache::put(
            "batch_import_attempts:{$userId}:127.0.0.1",
            $threshold,
            now()->addHour()
        );

        // The next request should be blocked by the anomaly middleware (429)
        $file = $this->makeCsv(1);
        $response = $this->postImport($file);

        $response->assertStatus(429);
    }
}
