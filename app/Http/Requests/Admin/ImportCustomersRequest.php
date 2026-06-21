<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Http\UploadedFile;

class ImportCustomersRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create_customers') ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:csv,xlsx,xls',
                'max:10240', // 10 MB
            ],
        ];
    }

    /**
     * Count the rows in the uploaded file before processing begins.
     * Returns the row count (excluding the header) or throws a validation
     * exception if the batch exceeds the configured maximum.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function validateBatchSize(): int
    {
        $max      = config('customers.import_max_rows', 100);
        $file     = $this->file('file');
        $ext      = strtolower($file->getClientOriginalExtension());
        $rowCount = 0;

        if ($ext === 'csv') {
            $rowCount = $this->countCsvRows($file);
        } elseif (in_array($ext, ['xlsx', 'xls'])) {
            $rowCount = $this->countSpreadsheetRows($file);
        }

        if ($rowCount > $max) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'file' => [
                    "The import file contains {$rowCount} data rows, which exceeds the maximum allowed batch size of {$max}. Please split the file and re-upload.",
                ],
            ]);
        }

        return $rowCount;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function countCsvRows(UploadedFile $file): int
    {
        $handle = fopen($file->getPathname(), 'r');

        // Skip BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        // Skip header row
        fgetcsv($handle);

        $count = 0;
        while (fgetcsv($handle) !== false) {
            $count++;
        }

        fclose($handle);

        return $count;
    }

    private function countSpreadsheetRows(UploadedFile $file): int
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            // Cannot count; let the controller handle the missing-library error
            return 0;
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
        $rows        = $spreadsheet->getActiveSheet()->toArray();

        // Subtract 1 for the header row; guard against empty files
        return max(0, count($rows) - 1);
    }

    /**
     * Get the redirect route for validation failures.
     * Always redirect to the import GET page to prevent form resubmission dialogs.
     */
    protected function getRedirectRoute(): string
    {
        return 'customers.import';
    }
}
