<?php

namespace App\Jobs;

use App\Models\Biller;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;

class ProcessMeterReadingsCsv implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;
    public int $timeout = 300; // 5 minutes

    public function __construct(
        private readonly string $filePath,
        private readonly int $billerId,
        private readonly int $readBy,
        private readonly string $importId,
    ) {}

    public function handle(BillingService $billingService): void
    {
        Log::info('csv_import_started', [
            'import_id' => $this->importId,
            'biller_id' => $this->billerId,
            'file' => $this->filePath,
        ]);

        $fullPath = Storage::path($this->filePath);
        
        if (! file_exists($fullPath)) {
            throw new \RuntimeException('CSV file not found: ' . $this->filePath);
        }

        $csv = Reader::createFromPath($fullPath, 'r');
        $csv->setHeaderOffset(0);
        $records = $csv->getRecords();

        $results = [
            'processed' => 0,
            'successful' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        foreach ($records as $index => $row) {
            $results['processed']++;
            $rowNumber = $index + 2; // +1 for header, +1 for 0-index

            try {
                $billingService->processCsvRow($row, $this->billerId, $this->readBy);
                $results['successful']++;

            } catch (\Throwable $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'row' => $rowNumber,
                    'meter_no' => $row['meter_no'] ?? 'N/A',
                    'error' => $e->getMessage(),
                ];

                Log::warning('csv_row_failed', [
                    'import_id' => $this->importId,
                    'row' => $rowNumber,
                    'meter_no' => $row['meter_no'] ?? null,
                    'error' => $e->getMessage(),
                ]);
            }

            // Batch logging every 100 rows to avoid memory issues
            if ($results['processed'] % 100 === 0) {
                Log::info('csv_progress', [
                    'import_id' => $this->importId,
                    'processed' => $results['processed'],
                    'successful' => $results['successful'],
                    'failed' => $results['failed'],
                ]);
            }
        }

        // Store results for retrieval
        Storage::put(
            'imports/' . $this->importId . '_results.json',
            json_encode($results, JSON_PRETTY_PRINT)
        );

        // Cleanup uploaded file
        Storage::delete($this->filePath);

        Log::info('csv_import_completed', [
            'import_id' => $this->importId,
            'processed' => $results['processed'],
            'successful' => $results['successful'],
            'failed' => $results['failed'],
        ]);

        // Notify user if there were failures
        if ($results['failed'] > 0) {
            $this->notifyUserOfCompletion($results);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('csv_import_job_failed', [
            'import_id' => $this->importId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);

        // Store failure status
        Storage::put(
            'imports/' . $this->importId . '_error.txt',
            $exception->getMessage() . "\n\n" . $exception->getTraceAsString()
        );
    }

    private function notifyUserOfCompletion(array $results): void
    {
        // Could integrate with notification system here
        // For now, just log it
        Log::info('csv_import_partial_failure', [
            'import_id' => $this->importId,
            'failed_count' => $results['failed'],
            'errors' => array_slice($results['errors'], 0, 10), // First 10 errors
        ]);
    }
}
