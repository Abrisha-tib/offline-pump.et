<?php

namespace App\Console\Commands;

use App\Exceptions\BillHoldException;
use App\Models\Biller;
use App\Models\MeterReading;
use App\Services\BillingService;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Processes meter readings that have passed their biller's hold window
 * and generates bills for them automatically.
 *
 * Schedule: run hourly via the Laravel scheduler.
 *
 * In schema-per-tenant mode this command iterates over all active billers,
 * switches the search_path for each, and processes their pending readings.
 *
 * Usage:
 *   php artisan billing:process-pending
 *   php artisan billing:process-pending --dry-run
 *   php artisan billing:process-pending --biller=BAHIRDAR_WATER
 */
class ProcessPendingBills extends Command
{
    protected $signature = 'billing:process-pending
                            {--dry-run : Preview which readings would be billed without generating}
                            {--biller= : Only process a specific biller (by biller_code)}';

    protected $description = 'Generate bills for pending meter readings that have passed the hold window';

    public function __construct(private readonly BillingService $billingService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $billerCode = $this->option('biller')
            ? strtoupper((string) $this->option('biller'))
            : null;

        if ($dryRun) {
            $this->info('[DRY RUN] No bills will be generated.');
        }

        $billers = $billerCode
            ? Biller::where('biller_code', $billerCode)->where('active', true)->get()
            : Biller::where('active', true)->get();

        if ($billers->isEmpty()) {
            $this->warn('No active billers found.');
            return self::SUCCESS;
        }

        $totalProcessed = 0;
        $totalBilled    = 0;
        $totalSkipped   = 0;
        $totalFailed    = 0;

        foreach ($billers as $biller) {
            $schema = Tenant::schemaForBiller($biller);

            // Skip billers whose schema hasn't been provisioned yet
            $schemaExists = DB::selectOne(
                "SELECT 1 FROM information_schema.schemata WHERE schema_name = ?",
                [$schema]
            );

            if (! $schemaExists) {
                $this->warn("SKIP [{$biller->biller_code}] — schema not provisioned.");
                continue;
            }

            $this->line("Processing [{$biller->biller_code}]...");

            [$processed, $billed, $skipped, $failed] = Tenant::runAs(
                $biller,
                fn () => $this->processBiller($biller, $dryRun)
            );

            $totalProcessed += $processed;
            $totalBilled    += $billed;
            $totalSkipped   += $skipped;
            $totalFailed    += $failed;
        }

        $this->newLine();
        $this->info(sprintf(
            'Done. Processed: %d | Billed: %d | Skipped (in hold): %d | Failed: %d',
            $totalProcessed, $totalBilled, $totalSkipped, $totalFailed,
        ));

        return $totalFailed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function processBiller(Biller $biller, bool $dryRun): array
    {
        $processed = 0;
        $billed    = 0;
        $skipped   = 0;
        $failed    = 0;

        MeterReading::query()
            ->where('status', MeterReading::STATUS_PENDING)
            ->whereNull('bill_id')
            ->with(['customer.biller.setting'])
            ->orderBy('created_at')
            ->chunk(200, function ($readings) use ($biller, $dryRun, &$processed, &$billed, &$skipped, &$failed) {
                foreach ($readings as $reading) {
                    $processed++;

                    $holdHours = (int) ($reading->customer?->biller?->setting?->bill_hold_hours ?? 48);
                    $ageHours  = $reading->created_at->diffInHours(now());

                    if ($holdHours > 0 && $ageHours < $holdHours) {
                        $skipped++;
                        $this->line(sprintf(
                            '  SKIP  Reading #%d — %dh old, hold is %dh (%.0fh remaining)',
                            $reading->id,
                            $ageHours,
                            $holdHours,
                            $holdHours - $ageHours,
                        ));
                        continue;
                    }

                    if ($dryRun) {
                        $billed++;
                        $this->line(sprintf(
                            '  WOULD BILL  Reading #%d — customer %s, %s m³, %dh old',
                            $reading->id,
                            $reading->customer?->name ?? 'unknown',
                            number_format((float) $reading->consumption, 2),
                            $ageHours,
                        ));
                        continue;
                    }

                    try {
                        $bill = $this->billingService->generateBillFromReading(
                            $reading,
                            ignoreHold: true,
                        );

                        $billed++;
                        $this->line(sprintf(
                            '  BILLED  Reading #%d → Bill #%d (customer: %s)',
                            $reading->id,
                            $bill->id,
                            $reading->customer?->name ?? 'unknown',
                        ));

                        Log::info('billing:process-pending billed', [
                            'biller'     => $biller->biller_code,
                            'reading_id' => $reading->id,
                            'bill_id'    => $bill->id,
                        ]);

                    } catch (BillHoldException) {
                        $skipped++;
                    } catch (\Throwable $e) {
                        $failed++;
                        $this->warn(sprintf(
                            '  FAILED  Reading #%d — %s',
                            $reading->id,
                            $e->getMessage(),
                        ));

                        Log::error('billing:process-pending failed', [
                            'biller'     => $biller->biller_code,
                            'reading_id' => $reading->id,
                            'error'      => $e->getMessage(),
                        ]);
                    }
                }
            });

        return [$processed, $billed, $skipped, $failed];
    }
}
