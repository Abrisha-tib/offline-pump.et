<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Support\Tenant;
use App\Services\CacheService;
use Carbon\Carbon;

class JournalEntryController extends Controller
{
    /**
     * Chart of Accounts for PalabaPay Financial System
     */
    private function chartOfAccounts(): array
    {
        return [
            // ASSETS (1000-1999)
            'Assets (1000-1999)' => [
                '1010' => 'Cash on Hand (ጥሬ-ገንዘብ በእጅ ያለ)',
                '1020' => 'Bank Account - CBE (የCBE ባንክ አካዉንት)',
                '1030' => 'Bank Account - Telebirr (የTelebirr መቁርጠሚያ)',
                '1040' => 'Accounts Receivable - Water (የውኃ ተበዳሪ)',
                '1050' => 'Accounts Receivable - Misc (ሌሎች ተበዳሪዎች)',
                '1100' => 'Prepaid Expenses (ቀድሞ የተከፈለ ወጪዎች)',
                '1200' => 'Property & Equipment (ንብረት እና መሳሪያዎች)',
                '1210' => 'Accumulated Depreciation (የእርጅና ተቀናናሽ ውዝፍ)',
                '1300' => 'Software & Licenses (ሶፍትዌር እና ፍቃዶች)',
            ],

            // LIABILITIES (2000-2999)
            'Liabilities (2000-2999)' => [
                '2010' => 'Accounts Payable (የመክፈያ ተከፋይ)',
                '2020' => 'Accrued Expenses (የተጠራቀመ ወጪ)',
                '2100' => 'Customer Deposits (የደንበኞች ተቀማጭ)',
                '2200' => 'Taxes Payable (የሚከፈል ታክስ)',
                '2300' => 'Short-term Loans (የአጭር ጊዜ ብድር)',
                '2400' => 'Long-term Loans (የረጅም ጊዜ ብድር)',
            ],

            // EQUITY (3000-3999)
            'Equity (3000-3999)' => [
                '3010' => 'Owner Capital (የባለቤት ርስት)',
                '3020' => 'Retained Earnings (የተከማቸ ገቢ)',
                '3030' => 'Current Year Earnings (የአሁኑ ዓመት ገቢ)',
            ],

            // REVENUE (4000-4999)
            'Revenue (4000-4999)' => [
                '4010' => 'Water Sales Revenue (የውኃ ሽያጭ ገቢ)',
                '4020' => 'Penalty Revenue (የቅጣት ገቢ)',
                '4030' => 'Miscellaneous Revenue (ልዩ ልዩ ገቢ)',
                '4040' => 'Connection Fee Revenue (የግንኙነት ዋጋ ገቢ)',
                '4100' => 'Interest Income (የወለድ ገቢ)',
            ],

            // EXPENSES (5000-5999)
            'Expenses (5000-5999)' => [
                '5010' => 'Salaries & Wages (ደመወዝ እና ዋጋ)',
                '5020' => 'Rent Expense (የኪራይ ወጪ)',
                '5030' => 'Utilities - Electricity (የመብራት ወጪ)',
                '5040' => 'Utilities - Water (የውኃ ወጪ)',
                '5050' => 'Office Supplies (የቢሮ ዕቃዎች)',
                '5060' => 'Maintenance & Repairs (ጥገና እና ደራሽ)',
                '5070' => 'Transportation (ትራንስፖርት)',
                '5080' => 'Communication (መገናኛ)',
                '5090' => 'Insurance (መድን)',
                '5100' => 'Professional Fees (የባለሙያ ዋጋ)',
                '5200' => 'Depreciation Expense (የእርጅና ወጪ)',
                '5300' => 'Bank Charges (የባንክ አገልግሎት)',
                '5400' => 'Taxes & Licenses (ታክስ እና ፍቃዶች)',
                '5500' => 'Training & Development (ስልጠና እና ልማት)',
                '5600' => 'Marketing & Advertising (ግብይት እና ማስታወቂያ)',
                '5700' => 'Bad Debt Expense (የማይሰበሰብ ዕዳ ወጪ)',
            ],

            // COST OF SALES (6000-6999)
            'Cost of Sales (6000-6999)' => [
                '6010' => 'Water Purchase Cost (የውኃ ግዥ ወጪ)',
                '6020' => 'Treatment Cost (የማጥራት ወጪ)',
                '6030' => 'Distribution Cost (የአከፋፋል ወጪ)',
            ],
        ];
    }

    /**
     * Display journal entries page
     */
    public function index()
    {
        return view('finance.journal-entries.index');
    }

    /**
     * Show the create journal entry form
     */
    public function create()
    {
        return view('finance.journal-entries.form', [
            'chartOfAccounts' => $this->chartOfAccounts(),
            'entry' => null,
        ]);
    }

    /**
     * Show a read-only journal entry page
     */
    public function showPage($id)
    {
        $entry = DB::table('journal_entries')
            ->where('id', $id)
            ->first();

        if (!$entry) {
            abort(404);
        }

        $entry->entries = json_decode($entry->entries, true) ?? [];

        return view('finance.journal-entries.show', compact('entry'));
    }

    /**
     * Show the edit journal entry form
     */
    public function editPage($id)
    {
        $billerId = Tenant::id();

        $entry = DB::table('journal_entries')
            ->where('id', $id)
            ->first();

        if (!$entry) {
            abort(404);
        }

        $entry->entries = json_decode($entry->entries, true);

        return view('finance.journal-entries.form', [
            'chartOfAccounts' => $this->chartOfAccounts(),
            'entry' => $entry,
        ]);
    }

    /**
     * List journal entries with filters
     */
    public function list(Request $request): JsonResponse
    {
        $filters = [
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->status,
            'page' => $request->page ?? 1,
            'per_page' => $request->per_page ?? 20,
        ];

        $result = CacheService::getJournalList($filters, function () use ($request) {
            $query = DB::table('journal_entries')
                ->orderBy('transaction_date', 'desc')
                ->orderBy('created_at', 'desc');

            if ($request->start_date) {
                $query->where('transaction_date', '>=', $request->start_date);
            }

            if ($request->end_date) {
                $query->where('transaction_date', '<=', $request->end_date);
            }

            if ($request->filled('status')) {
                if ($request->status === 'Balanced') {
                    $query->where('is_balanced', 1);
                } elseif ($request->status === 'Out of Balance') {
                    $query->where('is_balanced', 0);
                }
            }

            $perPage = $request->per_page ?? 20;
            $entries = $query->paginate($perPage);

            $formattedEntries = $entries->map(function ($entry) {
                $lines = json_decode($entry->entries, true) ?? [];
                return [
                    'id' => $entry->id,
                    'date' => $entry->transaction_date,
                    'reference' => $entry->reference,
                    'debit_total' => $entry->total_debit,
                    'credit_total' => $entry->total_credit,
                    'status' => $entry->is_balanced ? 'Balanced' : 'Unbalanced',
                    'created_at' => $entry->created_at,
                    'entries' => $lines,
                    'notes' => $entry->notes,
                ];
            });

            return [
                'data' => $formattedEntries,
                'pagination' => [
                    'current_page' => $entries->currentPage(),
                    'last_page' => $entries->lastPage(),
                    'per_page' => $entries->perPage(),
                    'total' => $entries->total(),
                    'from' => $entries->firstItem(),
                    'to' => $entries->lastItem(),
                ]
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $result['data'],
            'pagination' => $result['pagination'],
        ]);
    }

    /**
     * Store a single journal entry
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'lines' => 'required|array|min:2',
            'lines.*.account_code' => 'required|string|max:10',
            'lines.*.account_name' => 'required|string|max:255',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $totalDebit = 0;
            $totalCredit = 0;
            $lines = [];

            foreach ($request->lines as $line) {
                $debit = (float) ($line['debit'] ?? 0);
                $credit = (float) ($line['credit'] ?? 0);

                // Validate: each line must have either debit or credit, not both
                if ($debit > 0 && $credit > 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Each line must have either debit OR credit, not both'
                    ], 400);
                }

                if ($debit == 0 && $credit == 0) {
                    continue; // Skip empty lines
                }

                $totalDebit += $debit;
                $totalCredit += $credit;

                $lines[] = [
                    'account_code' => $line['account_code'],
                    'account_name' => $line['account_name'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => $line['description'] ?? '',
                ];
            }

            if (count($lines) < 2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Journal entry must have at least 2 lines'
                ], 400);
            }

            if (abs($totalDebit - $totalCredit) >= 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'Journal entry must balance: Total Debits must equal Total Credits'
                ], 400);
            }

            $journalEntryId = DB::table('journal_entries')->insertGetId([
                                'transaction_date' => $request->date,
                'reference' => $request->reference,
                'entries' => json_encode($lines),
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'is_balanced' => true,
                'created_by' => Auth::id(),
                'notes' => $request->notes,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();
            CacheService::flushJournalList();

            return response()->json([
                'success' => true,
                'message' => 'Journal entry recorded successfully',
                'data' => ['id' => $journalEntryId]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to record journal entry: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk store multiple journal entries
     */
    public function storeBulk(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'entries' => 'required|array|min:1',
            'entries.*.date' => 'required|date',
            'entries.*.reference' => 'nullable|string|max:255',
            'entries.*.lines' => 'required|array|min:2',
            'entries.*.lines.*.account_code' => 'required|string|max:10',
            'entries.*.lines.*.account_name' => 'required|string|max:255',
            'entries.*.lines.*.debit' => 'nullable|numeric|min:0',
            'entries.*.lines.*.credit' => 'nullable|numeric|min:0',
            'entries.*.notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $insertedIds = [];

            foreach ($request->entries as $entry) {
                $totalDebit = 0;
                $totalCredit = 0;
                $lines = [];

                foreach ($entry['lines'] as $line) {
                    $debit = (float) ($line['debit'] ?? 0);
                    $credit = (float) ($line['credit'] ?? 0);

                    if ($debit == 0 && $credit == 0) {
                        continue;
                    }

                    $totalDebit += $debit;
                    $totalCredit += $credit;

                    $lines[] = [
                        'account_code' => $line['account_code'],
                        'account_name' => $line['account_name'],
                        'debit' => $debit,
                        'credit' => $credit,
                        'description' => $line['description'] ?? '',
                    ];
                }

                if (abs($totalDebit - $totalCredit) >= 0.01) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Entry with reference ' . ($entry['reference'] ?? 'N/A') . ' is not balanced'
                    ], 400);
                }

                $insertedIds[] = DB::table('journal_entries')->insertGetId([
                                        'transaction_date' => $entry['date'],
                    'reference' => $entry['reference'] ?? null,
                    'entries' => json_encode($lines),
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                    'is_balanced' => true,
                    'created_by' => Auth::id(),
                    'notes' => $entry['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($insertedIds) . ' journal entries recorded successfully',
                'data' => ['ids' => $insertedIds]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to record journal entries: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single journal entry details
     */
    public function show($id): JsonResponse
    {
        $entry = DB::table('journal_entries')
            ->where('id', $id)
            ->first();

        if (!$entry) {
            return response()->json([
                'success' => false,
                'message' => 'Journal entry not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $entry->id,
                'date' => $entry->transaction_date,
                'reference' => $entry->reference,
                'debit_total' => $entry->total_debit,
                'credit_total' => $entry->total_credit,
                'status' => $entry->is_balanced ? 'Balanced' : 'Unbalanced',
                'created_at' => $entry->created_at,
                'entries' => json_decode($entry->entries, true),
                'notes' => $entry->notes,
            ]
        ]);
    }

    /**
     * Update a journal entry (only if created today)
     */
    public function update(Request $request, $id): JsonResponse
    {
        $entry = DB::table('journal_entries')
            ->where('id', $id)
            ->first();

        if (!$entry) {
            return response()->json([
                'success' => false,
                'message' => 'Journal entry not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'lines' => 'required|array|min:2',
            'lines.*.account_code' => 'required|string|max:10',
            'lines.*.account_name' => 'required|string|max:255',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $totalDebit = 0;
            $totalCredit = 0;
            $lines = [];

            foreach ($request->lines as $line) {
                $debit = (float) ($line['debit'] ?? 0);
                $credit = (float) ($line['credit'] ?? 0);

                if ($debit == 0 && $credit == 0) {
                    continue;
                }

                $totalDebit += $debit;
                $totalCredit += $credit;

                $lines[] = [
                    'account_code' => $line['account_code'],
                    'account_name' => $line['account_name'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => $line['description'] ?? '',
                ];
            }

            if (abs($totalDebit - $totalCredit) >= 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'Journal entry must balance'
                ], 400);
            }

            DB::table('journal_entries')
                ->where('id', $id)
                ->update([
                    'transaction_date' => $request->date,
                    'reference' => $request->reference,
                    'entries' => json_encode($lines),
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                    'is_balanced' => true,
                    'notes' => $request->notes,
                    'updated_at' => now(),
                ]);

            DB::commit();
            CacheService::flushJournalList();

            return response()->json([
                'success' => true,
                'message' => 'Journal entry updated successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update journal entry: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a journal entry (only if created today)
     */
    public function destroy($id): JsonResponse
    {
        $entry = DB::table('journal_entries')
            ->where('id', $id)
            ->first();

        if (!$entry) {
            return response()->json([
                'success' => false,
                'message' => 'Journal entry not found'
            ], 404);
        }

        DB::table('journal_entries')->where('id', $id)->delete();
        CacheService::flushJournalList();

        return response()->json([
            'success' => true,
            'message' => 'Journal entry deleted successfully'
        ]);
    }

    /**
     * Get chart of accounts
     */
    public function getChartOfAccounts(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->chartOfAccounts()
        ]);
    }

    /**
     * Export journal entries to CSV
     */
    public function export(Request $request)
    {
        $query = DB::table('journal_entries')
            ->orderBy('transaction_date', 'desc');

        if ($request->start_date) {
            $query->where('transaction_date', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->where('transaction_date', '<=', $request->end_date);
        }

        $entries = $query->get();

        $filename = 'journal_entries_' . now()->format('Y-m-d_His') . '.csv';

        $callback = function() use ($entries) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Reference', 'Account Code', 'Account Name', 'Debit', 'Credit', 'Description', 'Status']);

            foreach ($entries as $entry) {
                $lines = json_decode($entry->entries, true) ?? [];
                $first = true;
                foreach ($lines as $line) {
                    fputcsv($out, [
                        $first ? $entry->transaction_date : '',
                        $first ? ($entry->reference ?? '') : '',
                        $line['account_code'] ?? '',
                        $line['account_name'] ?? '',
                        $line['debit'] ? number_format($line['debit'], 2) : '',
                        $line['credit'] ? number_format($line['credit'], 2) : '',
                        $line['description'] ?? '',
                        $first ? ($entry->is_balanced ? 'Balanced' : 'Unbalanced') : '',
                    ]);
                    $first = false;
                }
            }
            fclose($out);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
