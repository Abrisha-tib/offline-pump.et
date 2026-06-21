<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessMeterReadingsCsv;
use App\Models\Customer;
use App\Models\MeterReading;
use App\Services\AuditService;
use App\Services\BehavioralAnomalyService;
use App\Services\BillingService;
use App\Services\MeterReadingQuotaService;
use App\Exceptions\BillHoldException;
use Illuminate\Http\Request;
use App\Support\Tenant;
use Illuminate\Support\Facades\Log;
class MeterReadingController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
        private readonly AuditService $auditService,
        private readonly MeterReadingQuotaService $readingQuotaService,
        private readonly BehavioralAnomalyService $anomalyService,
    ) {}

    /**
     * List meter readings with filters
     */
    public function index(Request $request)
    {
        $filters = $request->only(['status', 'reading_date', 'month', 'year', 'customer_id']);

        // Get per_page from request or default to 20
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

                $readings = MeterReading::query()
            ->with(['customer', 'reader', 'bill'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('reading_date'), fn ($q) => $q->whereDate('reading_date', $request->reading_date))
            ->when($request->filled('month'), fn ($q) => $q->whereMonth('reading_date', $request->month))
            ->when($request->filled('year'), fn ($q) => $q->whereYear('reading_date', $request->year))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.meter-readings.index', compact('readings', 'filters', 'perPage'));
    }

    /**
     * Check if a customer has previous meter readings (API endpoint)
     */
    public function checkHasReadings(int $customer)
    {
        $customerRecord = Customer::find($customer);

        if (! $customerRecord) {
            return response()->json([
                'has_readings' => false,
                'meter_changed' => false,
                'meter_change_reason' => null,
            ]);
        }

        $hasReadings = MeterReading::where('customer_id', $customer)->exists();

        // Check if meter was changed/reset
        $meterChanged = $customerRecord->meter_changed;

        return response()->json([
            'has_readings' => $hasReadings && !$meterChanged, // Treat as first reading if meter changed
            'meter_changed' => $meterChanged,
            'meter_change_reason' => $meterChanged ? $customerRecord->meter_change_reason : null,
        ]);
    }

    /**
     * Show form for manual reading entry
     */
    public function create()
    {
                $customers = Customer::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $customersJson = $customers->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'reference' => $c->reference_code,
                'meter' => $c->meter_no,
                'phone' => $c->phone,
            ];
        })->toJson();

        return view('admin.meter-readings.create', compact('customersJson'));
    }

    /**
     * Store a manual reading
     */
    public function store(Request $request)
    {
        $customer = null;
        if ($request->filled('customer_id')) {
            $customer = Customer::find($request->customer_id);
        }

        // Check if this is the first reading for the customer OR if meter was changed
        $hasHistory = false;
        $meterChanged = false;
        if ($customer) {
            $hasHistory = MeterReading::where('customer_id', $customer->id)->exists();
            $meterChanged = $customer->meter_changed;
        }

        // Conditional validation: previous_reading required if no history OR meter changed
        $rules = [
            'customer_id' => 'required|exists:customers,id',
            'current_reading' => 'required|numeric|min:0',
            'reading_date' => 'required|date',
            'notes' => 'nullable|string',
        ];

        if (!$hasHistory || $meterChanged) {
            $rules['previous_reading'] = 'required|numeric|min:0';
        }

        $data = $request->validate($rules);

        $customer = Customer::findOrFail($data['customer_id']);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to create this reading.
        // A user can create a reading if:
        // 1. The customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has create_meter_readings permission (checked via middleware)
        $currentUser = $request->user();
        if ($currentUser->tenant_id && $customer->biller_id !== $currentUser->tenant_id) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'meter_reading.create_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => MeterReading::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempted_customer_id' => $customer->id,
                    'customer_biller_id'    => $customer->biller_id,
                    'user_tenant_id'       => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('meter_readings.errors.create_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        // ── READING QUOTA CHECK (Business Logic Abuse Prevention) ─────────
        // Verify that the user has not exceeded their daily reading quota.
        // This quota is tied to user_id (identity), not IP or session,
        // preventing bypass via IP rotation or multiple sessions.
        $quotaCheck = $this->readingQuotaService->checkQuota($currentUser->id, $currentUser->tenant_id, 1);
        if (!$quotaCheck['allowed']) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'meter_reading.quota_exceeded',
                'severity'       => 'critical',
                'auditable_type' => MeterReading::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'quota_current'   => $quotaCheck['current'],
                    'quota_limit'     => $quotaCheck['quota'],
                    'quota_remaining' => $quotaCheck['remaining'],
                    'quota_reason'    => $quotaCheck['reason'],
                    'tenant_quota'    => $quotaCheck['tenant'],
                ],
            ]);

            return redirect()->back()
                ->withInput()
                ->withErrors(['current_reading' => __('meter_readings.errors.quota_exceeded', [
                    'remaining' => $quotaCheck['remaining'],
                    'quota' => $quotaCheck['quota'],
                ])]);
        }
        // ── END QUOTA CHECK ─────────────────────────────────────────────

        // ── BEHAVIORAL ANOMALY DETECTION ───────────────────────────────
        // Check for suspicious behavior patterns (multiple accounts from same IP,
        // high action frequency, distributed attack patterns).
        $anomalyCheck = $this->anomalyService->checkAnomaly($request->ip(), $currentUser->id, 'meter_reading.created');
        if ($anomalyCheck['flagged']) {
            // Log the anomaly (already done by the service)
            // Optionally block the request or require additional verification
            return redirect()->back()
                ->withInput()
                ->withErrors(['current_reading' => __('security.errors.anomaly_detected', [
                    'reason' => $anomalyCheck['reason'],
                ])]);
        }
        // ── END ANOMALY DETECTION ───────────────────────────────────────

        // Resolve previous reading for validation (manual or from history)
        $previousReading = $data['previous_reading'] ?? null;
        if ($previousReading === null && $hasHistory) {
            $lastReading = MeterReading::where('customer_id', $customer->id)
                ->where('status', '!=', MeterReading::STATUS_FLAGGED)
                ->orderBy('reading_date', 'desc')
                ->orderBy('id', 'desc')
                ->first();
            $previousReading = $lastReading?->current_reading;
        }

        // Validate current reading is not less than previous reading
        if ($previousReading !== null && $data['current_reading'] < $previousReading) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['current_reading' => __('meter_readings.errors.reading_less_than_previous', [
                    'previous' => number_format($previousReading, 2),
                ])]);
        }

        // Check for duplicate in the same billing month
        $readingDate = \Carbon\Carbon::parse($data['reading_date']);
        $existing = MeterReading::query()
            ->where('customer_id', $data['customer_id'])
            ->whereYear('reading_date', $readingDate->year)
            ->whereMonth('reading_date', $readingDate->month)
            ->first();

        if ($existing) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['reading_date' => __('meter_readings.errors.duplicate_reading', [
                    'customer' => $customer->name,
                    'date' => $existing->reading_date->format('M d, Y'),
                    'reading' => number_format($existing->current_reading, 2),
                    'url' => route('meter-readings.edit', $existing),
                ])]);
        }

        // ── ANOMALOUS READING DETECTION (Approval Workflow) ─────────────────
        // Check if the current reading differs significantly from the previous reading.
        // If variance exceeds threshold (default 20%), flag for admin approval.
        $anomalyThreshold = (float) config('meter_readings.anomaly_threshold_percent', 20);
        $readingStatus = MeterReading::STATUS_PENDING;
        $anomalyReason = null;

        if ($previousReading !== null && $previousReading > 0) {
            $consumption = $data['current_reading'] - $previousReading;
            $variancePercent = ($consumption / $previousReading) * 100;

            // If variance exceeds threshold, flag for approval
            if (abs($variancePercent) > $anomalyThreshold) {
                $readingStatus = MeterReading::STATUS_FLAGGED;
                $anomalyReason = $variancePercent > 0
                    ? "Reading variance: +" . number_format($variancePercent, 2) . "% exceeds threshold of {$anomalyThreshold}%"
                    : "Reading variance: " . number_format($variancePercent, 2) . "% (negative) exceeds threshold";
            }
        }
        // ── END ANOMALY DETECTION ───────────────────────────────────────────

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        $reading = DB::transaction(function () use ($data, $request, $meterChanged, $customer, $readingStatus, $anomalyReason) {
            $reading = MeterReading::create([
                'customer_id' => $data['customer_id'],
                'previous_reading' => $data['previous_reading'] ?? null,
                'current_reading' => $data['current_reading'],
                'reading_date' => $data['reading_date'],
                'status' => $readingStatus,
                'read_by' => $request->user()->id,
                'notes' => $anomalyReason ? ($data['notes'] ?? '') . " | {$anomalyReason}" : $data['notes'],
                'meter_changed' => $meterChanged,
                'meter_change_reason' => $meterChanged ? $customer->meter_change_reason : null,
            ]);

            // Auto-clear meter_changed flag after recording reading
            if ($meterChanged) {
                $customer->update([
                    'meter_changed' => false,
                    'meter_change_previous_reading' => null,
                    'meter_change_reason' => null,
                ]);
            }

            return $reading;
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        // Auto-generate bill (subject to biller's hold window)
        try {
            $bill = $this->billingService->generateBillFromReading($reading);
            $message = $reading->status === MeterReading::STATUS_FLAGGED
                ? __('meter_readings.messages.reading_flagged')
                : __('meter_readings.messages.reading_saved');
        } catch (BillHoldException) {
            $message = __('meter_readings.messages.reading_saved_hold');
        } catch (\Throwable $e) {
            // If bill generation fails, still save the reading but show error
            Log::error('auto_bill_generation_failed', [
                'reading_id' => $reading->id,
                'error' => $e->getMessage(),
            ]);
            $message = __('meter_readings.messages.reading_saved_no_bill', ['error' => $e->getMessage()]);
        }

        $this->auditService->record([
            'user_id' => $request->user()->id,
            'action' => 'meter_reading.created',
            'auditable_type' => MeterReading::class,
            'auditable_id' => $reading->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'customer_id' => $data['customer_id'],
                'consumption' => $reading->consumption,
                'status' => $reading->status,
                'meter_changed' => $meterChanged,
            ],
        ]);

        return redirect()->route('meter-readings.index')
            ->with('status', $message);
    }

    /**
     * Show form for editing a reading
     */
    public function edit(int $id)
    {
                $reading = MeterReading::with('customer')->findOrFail($id);
        
        $customers = Customer::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $customersJson = $customers->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'reference' => $c->reference_code,
                'meter' => $c->meter_no,
                'phone' => $c->phone,
            ];
        })->toJson();

        return view('admin.meter-readings.edit', compact('reading', 'customersJson'));
    }

    /**
     * Update a reading
     */
    public function update(Request $request, int $id)
    {
        $reading = MeterReading::with('customer')->findOrFail($id);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to update this reading.
        // A user can update a reading if:
        // 1. The reading's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has edit_meter_readings permission (checked via middleware)
        $currentUser = $request->user();
        $hasAccess = false;

        // Check 1: Tenant ownership (reading's customer belongs to user's biller/tenant)
        if ($currentUser->tenant_id && $reading->customer && $reading->customer->biller_id === $currentUser->tenant_id) {
            $hasAccess = true;
        }

        // Check 2: Role-based permissions (admin/editor can update any reading in their tenant)
        if (!$hasAccess && $currentUser->can('edit_meter_readings')) {
            if ($currentUser->tenant_id === null || ($reading->customer && $reading->customer->biller_id === $currentUser->tenant_id)) {
                $hasAccess = true;
            }
        }

        if (!$hasAccess) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'meter_reading.update_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => MeterReading::class,
                'auditable_id'   => $reading->id,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'reading_id'        => $reading->id,
                    'customer_id'       => $reading->customer_id,
                    'customer_biller_id' => $reading->customer?->biller_id,
                    'user_tenant_id'    => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('meter_readings.errors.update_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'current_reading' => 'required|numeric|min:0',
            'reading_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $customer = Customer::findOrFail($data['customer_id']);

        // Validate current reading is not less than previous reading
        if ($data['current_reading'] < $reading->previous_reading) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['current_reading' => __('meter_readings.errors.reading_less_than_previous', [
                    'previous' => number_format($reading->previous_reading, 2),
                ])]);
        }

        // Check for duplicate in the same billing month (excluding current reading)
        $readingDate = \Carbon\Carbon::parse($data['reading_date']);
        $existing = MeterReading::query()
            ->where('customer_id', $data['customer_id'])
            ->whereYear('reading_date', $readingDate->year)
            ->whereMonth('reading_date', $readingDate->month)
            ->where('id', '!=', $reading->id)
            ->first();

        if ($existing) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['reading_date' => __('meter_readings.errors.duplicate_reading', [
                    'customer' => $customer->name,
                    'date' => $existing->reading_date->format('M d, Y'),
                    'reading' => number_format($existing->current_reading, 2),
                    'url' => route('meter-readings.edit', $existing),
                ])]);
        }

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        DB::transaction(function () use ($reading, $data) {
            $reading->update([
                'customer_id' => $data['customer_id'],
                'current_reading' => $data['current_reading'],
                'reading_date' => $data['reading_date'],
                'notes' => $data['notes'],
            ]);
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        // Auto-generate bill if reading doesn't have one
        if (! $reading->bill_id) {
            try {
                $bill = $this->billingService->generateBillFromReading($reading);
                $message = __('meter_readings.messages.reading_saved');
            } catch (BillHoldException) {
                $message = __('meter_readings.messages.reading_saved_hold');
            } catch (\Throwable $e) {
                Log::error('auto_bill_generation_failed', [
                    'reading_id' => $reading->id,
                    'error' => $e->getMessage(),
                ]);
                $message = __('meter_readings.messages.reading_saved_no_bill', ['error' => $e->getMessage()]);
            }
        } else {
            $message = __('meter_readings.messages.updated');
        }

        $this->auditService->record([
            'user_id' => $request->user()->id,
                        'action' => 'meter_reading.updated',
            'auditable_type' => MeterReading::class,
            'auditable_id' => $reading->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('meter-readings.show', $reading)
            ->with('status', $message);
    }

    /**
     * Export meter readings to CSV or Excel
     */
    public function export(Request $request, string $format = 'csv')
    {
                $query = MeterReading::query()
            ->with(['customer', 'reader'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('reading_date'), fn ($q) => $q->whereDate('reading_date', $request->reading_date))
            ->when($request->filled('month'), fn ($q) => $q->whereMonth('reading_date', $request->month))
            ->when($request->filled('year'), fn ($q) => $q->whereYear('reading_date', $request->year))
            ->orderByDesc('reading_date')
            ->orderByDesc('id');

        $readings = $query->get();

        if ($readings->isEmpty()) {
            return back()->with('error', __('meter_readings.export.no_results'));
        }

        $exportHeaders = [
            __('meter_readings.table.customer'),
            __('meter_readings.table.meter_no'),
            __('meter_readings.table.previous'),
            __('meter_readings.table.current'),
            __('meter_readings.table.consumption'),
            __('meter_readings.table.reading_date'),
            __('meter_readings.table.status'),
            __('meter_readings.table.reader'),
            __('meter_readings.table.notes'),
        ];

        $rows = [];
        foreach ($readings as $reading) {
            $rows[] = [
                $reading->customer->name ?? '-',
                $reading->customer->meter_no ?? '-',
                $reading->previous_reading ?? 'N/A',
                $reading->current_reading,
                $reading->consumption ?? 'N/A',
                $reading->reading_date->format('Y-m-d'),
                __('meter_readings.status.' . $reading->status),
                $reading->reader->name ?? '-',
                $reading->notes ?? '-',
            ];
        }

        if ($format === 'pdf') {
            $biller = \App\Support\Tenant::get();
            $html = view('admin.meter-readings.print-list', compact('readings', 'biller'))->render();

            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];
            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];

            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_top' => 38,
                'margin_right' => 12,
                'margin_bottom' => 25,
                'margin_left' => 12,
                'margin_header' => 8,
                'margin_footer' => 8,
                'fontDir' => array_merge($fontDirs, [public_path('fonts')]),
                'fontdata' => $fontData + [
                    'notosansethiopic' => [
                        'R' => 'NotoSansEthiopic-Regular.ttf',
                    ],
                ],
                'default_font' => 'notosansethiopic',
            ]);
            $mpdf->defaultfooterfontstyle = 'I';
            $mpdf->defaultfooterfontsize = 8;
            $mpdf->setFooter('{PAGENO} / {nb}');
            $mpdf->WriteHTML($html);

            $filename = 'meter-readings-' . now()->format('Y-m-d-His') . '.pdf';
            return response($mpdf->Output($filename, 'S'), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ]);
        }

        if ($format === 'xlsx' || $format === 'xls') {
            if (! class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
                return redirect()->back()->with('error', __('customers.import.excel_not_installed'));
            }

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            $sheet->fromArray([$exportHeaders], null, 'A1');
            $sheet->fromArray($rows, null, 'A2');

            $filename = 'meter-readings-' . now()->format('Y-m-d-His') . '.xlsx';
            $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');

            $tempFile = tempnam(sys_get_temp_dir(), 'export_');
            $writer->save($tempFile);

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ])->deleteFileAfterSend();
        }

        // CSV export
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $exportHeaders);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $filename = 'meter-readings-' . now()->format('Y-m-d-His') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Show CSV upload form
     */
    public function showCsvUpload()
    {
        return view('admin.meter-readings.csv-upload');
    }

    /**
     * Download sample CSV for meter readings upload
     */
    public function downloadSampleCsv()
    {
        $headers = [
            __('customers.table.name'),
            __('meter_readings.table.current_reading'),
            __('meter_readings.table.reading_date'),
            __('meter_readings.table.notes'),
        ];
        $rows = [
            ['John Doe', '1250', now()->format('Y-m-d'), ''],
            ['Jane Smith', '567', now()->format('Y-m-d'), ''],
        ];

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="meter-readings-sample.csv"',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Normalize CSV/Excel headers to internal field names (supports EN and AM)
     */
    private function normalizeImportHeaders(array $headers): array
    {
        $map = [
            // name
            'name' => 'name',
            'customer' => 'name',
            'customer name' => 'name',
            'ስም' => 'name',
            'ደንበኛ' => 'name',
            // current_reading
            'current_reading' => 'current_reading',
            'current reading' => 'current_reading',
            'current' => 'current_reading',
            'reading' => 'current_reading',
            'አሁናዊ' => 'current_reading',
            // reading_date
            'reading_date' => 'reading_date',
            'reading date' => 'reading_date',
            'date' => 'reading_date',
            'የማንበብ ቀን' => 'reading_date',
            'የተነበበት ቀን' => 'reading_date',
            // notes
            'notes' => 'notes',
            'note' => 'notes',
            'ማስታወሻ' => 'notes',
            'ማስታወሻዎች' => 'notes',
        ];

        $normalized = [];
        foreach ($headers as $header) {
            $key = mb_strtolower(trim($header));
            $normalized[] = $map[$key] ?? trim($header);
        }

        return $normalized;
    }

    public function uploadCsv(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls|max:10240',
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $billerId = $request->user()->biller_id;
        $readBy = $request->user()->id;

        $results = [
            'total' => 0,
            'imported' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        try {
            if ($extension === 'csv') {
                $handle = fopen($file->getPathname(), 'r');
                $headers = $this->normalizeImportHeaders(fgetcsv($handle));

                $rowNumber = 2;
                while (($row = fgetcsv($handle)) !== false) {
                    $results['total']++;

                    $mappedRow = [];
                    foreach ($headers as $i => $header) {
                        $mappedRow[$header] = $row[$i] ?? null;
                    }

                    try {
                        $this->billingService->processCsvRow($mappedRow, $billerId, $readBy);
                        $results['imported']++;
                    } catch (\Throwable $e) {
                        $results['failed']++;
                        $results['errors'][] = "Row {$rowNumber}: " . $e->getMessage();
                    }

                    $rowNumber++;
                }

                fclose($handle);
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                if (! class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
                    return redirect()->back()->with('error', __('customers.import.excel_not_installed'));
                }

                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
                $worksheet = $spreadsheet->getActiveSheet();
                $allRows = $worksheet->toArray();

                $headers = $this->normalizeImportHeaders(array_shift($allRows));

                foreach ($allRows as $index => $row) {
                    if (empty(array_filter($row))) {
                        continue;
                    }

                    $results['total']++;
                    $rowNumber = $index + 2;

                    $mappedRow = [];
                    foreach ($headers as $i => $header) {
                        $mappedRow[$header] = $row[$i] ?? null;
                    }

                    try {
                        $this->billingService->processCsvRow($mappedRow, $billerId, $readBy);
                        $results['imported']++;
                    } catch (\Throwable $e) {
                        $results['failed']++;
                        $results['errors'][] = "Row {$rowNumber}: " . $e->getMessage();
                    }
                }
            }

            return redirect()->route('meter-readings.csv.upload')
                ->with('import_results', $results);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Show a reading with approval controls for flagged readings
     */
    public function show(int $id)
    {
                $reading = MeterReading::with(['customer', 'reader'])->findOrFail($id);
        $history = MeterReading::where('customer_id', $reading->customer_id)
            ->where('id', '!=', $reading->id)
            ->orderBy('reading_date', 'desc')
            ->take(6)
            ->get();

        return view('admin.meter-readings.show', compact('reading', 'history'));
    }

    /**
     * Approve a flagged reading
     */
    public function approve(Request $request, int $id)
    {
        $reading = MeterReading::findOrFail($id);

        if ($reading->status !== MeterReading::STATUS_FLAGGED) {
            return redirect()->back()->with('error', __('meter_readings.errors.only_flagged_can_approve'));
        }

        $request->validate([
            'approver_notes' => 'required|string|min:3',
        ]);

        $reading->approve($request->input('approver_notes'));

        $this->auditService->record([
            'user_id' => $request->user()->id,
                        'action' => 'meter_reading.approved',
            'auditable_type' => MeterReading::class,
            'auditable_id' => $reading->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('meter-readings.show', $reading)
            ->with('status', __('meter_readings.messages.approved'));
    }

    /**
     * Generate bill from a reading
     */
    public function generateBill(Request $request, int $id)
    {
        $reading = MeterReading::findOrFail($id);

        if ($reading->status !== MeterReading::STATUS_PENDING) {
            return redirect()->back()
                ->with('error', __('meter_readings.errors.only_pending_can_bill'));
        }

        try {
            // Admin manually triggering bill generation bypasses the hold window.
            $bill = $this->billingService->generateBillFromReading($reading, ignoreHold: true);

            $this->auditService->record([
                'user_id' => $request->user()->id,
                                'action' => 'bill.generated_from_reading',
                'auditable_type' => \App\Models\Bill::class,
                'auditable_id' => $bill->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'reading_id' => $reading->id,
                    'consumption' => $reading->consumption,
                    'amount' => $bill->total_amount,
                ],
            ]);

            return redirect()->route('bills.show', $bill)
                ->with('status', __('meter_readings.messages.bill_generated'));

        } catch (\Throwable $e) {
            Log::error('bill_generation_failed', [
                'reading_id' => $reading->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->with('error', __('meter_readings.errors.bill_generation_failed', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Generate bills for multiple readings at once
     */
    public function bulkGenerateBills(Request $request)
    {
                $request->validate([
            'reading_ids' => 'required|array|min:1',
            'reading_ids.*' => 'integer|exists:meter_readings,id',
        ]);

        $readingIds = $request->input('reading_ids');

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────────
        // Verify that the current user has permission to generate bills for EACH reading.
        // A user can generate a bill if:
        // 1. The reading's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has admin/editor permissions (checked via role/permissions)
        // If ANY reading fails this check, the entire batch operation aborts with 403.
        $currentUser = $request->user();
        $readings = MeterReading::with('customer')->findMany($readingIds);

        if ($readings->isEmpty()) {
            return redirect()->route('meter-readings.unbilled')
                ->with('error', __('meter_readings.errors.no_valid_readings'));
        }

        $unauthorizedReadings = collect();

        foreach ($readings as $reading) {
            $hasAccess = false;

            // Check 1: Tenant ownership (reading's customer belongs to user's biller/tenant)
            if ($currentUser->tenant_id && $reading->customer && $reading->customer->biller_id === $currentUser->tenant_id) {
                $hasAccess = true;
            }

            // Check 2: Role-based permissions (admin/editor can generate bills for any reading in their tenant)
            if (!$hasAccess && $currentUser->can('generate_bills')) {
                // Ensure the reading's customer is in the user's tenant context
                if ($currentUser->tenant_id === null || ($reading->customer && $reading->customer->biller_id === $currentUser->tenant_id)) {
                    $hasAccess = true;
                }
            }

            if (!$hasAccess) {
                $unauthorizedReadings->push($reading);
            }
        }

        // If any reading is unauthorized, abort the entire operation
        if ($unauthorizedReadings->isNotEmpty()) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'meter_reading.bulk_generate_bills_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => MeterReading::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempted_ids'       => $readingIds,
                    'unauthorized_ids'    => $unauthorizedReadings->pluck('id')->all(),
                    'user_tenant_id'      => $currentUser->tenant_id,
                ],
            ]);

            return redirect()->route('meter-readings.unbilled')
                ->with('error', __('meter_readings.errors.bulk_generate_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────────────

        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        foreach ($readings as $reading) {
            try {
                if ($reading->status !== MeterReading::STATUS_PENDING) {
                    $results['failed']++;
                    continue;
                }

                // Admin bulk action bypasses the hold window.
                $bill = $this->billingService->generateBillFromReading($reading, ignoreHold: true);

                $this->auditService->record([
                    'user_id' => $request->user()->id,
                                        'action' => 'bill.generated_from_reading',
                    'auditable_type' => \App\Models\Bill::class,
                    'auditable_id' => $bill->id,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'meta' => [
                        'reading_id' => $reading->id,
                        'consumption' => $reading->consumption,
                        'amount' => $bill->total_amount,
                        'bulk' => true,
                    ],
                ]);

                $results['success']++;

            } catch (\Throwable $e) {
                Log::error('bulk_bill_generation_failed', [
                    'reading_id' => $reading->id,
                    'error' => $e->getMessage(),
                ]);
                $results['failed']++;
                $results['errors'][] = "Reading #{$reading->id}: " . $e->getMessage();
            }
        }

        $message = __('meter_readings.messages.bulk_complete', [
            'success' => $results['success'],
            'failed' => $results['failed']
        ]);

        if ($results['failed'] > 0 && ! empty($results['errors'])) {
            return redirect()->route('meter-readings.unbilled')
                ->with('status', $message)
                ->with('error', implode('<br>', array_slice($results['errors'], 0, 5)));
        }

        return redirect()->route('meter-readings.unbilled')
            ->with('status', $message);
    }

    /**
     * Show unbilled readings ready for billing
     */
    public function unbilled(Request $request)
    {
        $filters = $request->only(['reading_date', 'month', 'year']);

        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

                $readings = MeterReading::query()
            ->with(['customer'])
            ->where('status', MeterReading::STATUS_PENDING)
            ->whereNull('bill_id')
            ->when($request->filled('reading_date'), fn ($q) => $q->whereDate('reading_date', $request->reading_date))
            ->when($request->filled('month'), fn ($q) => $q->whereMonth('reading_date', $request->month))
            ->when($request->filled('year'), fn ($q) => $q->whereYear('reading_date', $request->year))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->whereHas('customer', function ($cq) use ($term) {
                    $cq->where('name', 'like', $term)
                       ->orWhere('reference_code', 'like', $term)
                       ->orWhere('meter_no', 'like', $term);
                });
            })
            ->latest('reading_date')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.meter-readings.unbilled', compact('readings', 'filters', 'perPage'));
    }

    /**
     * Show flagged readings that need approval
     */
    public function flagged(Request $request)
    {
        $filters = $request->only(['reading_date', 'month', 'year']);

        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

                $readings = MeterReading::query()
            ->with(['customer'])
            ->where('status', MeterReading::STATUS_FLAGGED)
            ->whereNull('bill_id')
            ->when($request->filled('reading_date'), fn ($q) => $q->whereDate('reading_date', $request->reading_date))
            ->when($request->filled('month'), fn ($q) => $q->whereMonth('reading_date', $request->month))
            ->when($request->filled('year'), fn ($q) => $q->whereYear('reading_date', $request->year))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->whereHas('customer', function ($cq) use ($term) {
                    $cq->where('name', 'like', $term)
                       ->orWhere('reference_code', 'like', $term)
                       ->orWhere('meter_no', 'like', $term);
                });
            })
            ->latest('reading_date')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.meter-readings.flagged', compact('readings', 'filters', 'perPage'));
    }

    /**
     * Unlink a reading from its bill (for error correction)
     */
    public function unlinkFromBill(Request $request, int $id)
    {
        $reading = MeterReading::findOrFail($id);

        if (! $reading->bill_id) {
            return redirect()->back()->with('error', __('meter_readings.errors.not_linked_to_bill'));
        }

        $billId = $reading->bill_id;

        $reading->update([
            'bill_id' => null,
            'status' => MeterReading::STATUS_PENDING,
        ]);

        $this->auditService->record([
            'user_id' => $request->user()->id,
                        'action' => 'meter_reading.unlinked_from_bill',
            'auditable_type' => MeterReading::class,
            'auditable_id' => $reading->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => ['previous_bill_id' => $billId],
        ]);

        return redirect()->back()
            ->with('status', __('meter_readings.messages.unlinked_from_bill'));
    }

    /**
     * Delete a meter reading
     */
    public function destroy(int $id)
    {
        $reading = MeterReading::with('customer')->findOrFail($id);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to delete this reading.
        // A user can delete a reading if:
        // 1. The reading's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has delete_meter_readings permission (checked via middleware)
        $currentUser = request()->user();
        $hasAccess = false;

        // Check 1: Tenant ownership (reading's customer belongs to user's biller/tenant)
        if ($currentUser->tenant_id && $reading->customer && $reading->customer->biller_id === $currentUser->tenant_id) {
            $hasAccess = true;
        }

        // Check 2: Role-based permissions (admin/editor can delete any reading in their tenant)
        if (!$hasAccess && $currentUser->can('delete_meter_readings')) {
            if ($currentUser->tenant_id === null || ($reading->customer && $reading->customer->biller_id === $currentUser->tenant_id)) {
                $hasAccess = true;
            }
        }

        if (!$hasAccess) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'meter_reading.delete_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => MeterReading::class,
                'auditable_id'   => $reading->id,
                'ip'             => request()->ip(),
                'user_agent'     => request()->userAgent(),
                'meta'           => [
                    'reading_id'        => $reading->id,
                    'customer_id'       => $reading->customer_id,
                    'customer_biller_id' => $reading->customer?->biller_id,
                    'user_tenant_id'    => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('meter_readings.errors.delete_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        // Prevent deletion if reading is already billed
        if ($reading->bill_id) {
            return redirect()->back()
                ->with('error', __('meter_readings.errors.cannot_delete_billed'));
        }

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        DB::transaction(function () use ($reading) {
            $reading->delete();
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        $this->auditService->record([
            'user_id' => request()->user()?->id,
                        'action' => 'meter_reading.deleted',
            'auditable_type' => MeterReading::class,
            'auditable_id' => $reading->id,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->route('meter-readings.index')
            ->with('status', __('meter_readings.messages.deleted'));
    }
}
