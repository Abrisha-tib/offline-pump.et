<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class FinancialStatementController extends Controller
{
    /**
     * Complete Chart of Accounts with Account Types
     */
    private function chartOfAccounts(): array
    {
        return [
            // ASSETS (1000-1999) - Debit Normal Balance
            '1010' => ['name' => 'Cash on Hand', 'category' => 'asset', 'subcategory' => 'current'],
            '1020' => ['name' => 'Bank Account - CBE', 'category' => 'asset', 'subcategory' => 'current'],
            '1030' => ['name' => 'Bank Account - Telebirr', 'category' => 'asset', 'subcategory' => 'current'],
            '1040' => ['name' => 'Accounts Receivable - Water', 'category' => 'asset', 'subcategory' => 'current'],
            '1050' => ['name' => 'Accounts Receivable - Misc', 'category' => 'asset', 'subcategory' => 'current'],
            '1100' => ['name' => 'Prepaid Expenses', 'category' => 'asset', 'subcategory' => 'current'],
            '1200' => ['name' => 'Property & Equipment', 'category' => 'asset', 'subcategory' => 'fixed'],
            '1210' => ['name' => 'Accumulated Depreciation', 'category' => 'asset', 'subcategory' => 'contra'],
            '1300' => ['name' => 'Software & Licenses', 'category' => 'asset', 'subcategory' => 'intangible'],

            // LIABILITIES (2000-2999) - Credit Normal Balance
            '2010' => ['name' => 'Accounts Payable', 'category' => 'liability', 'subcategory' => 'current'],
            '2020' => ['name' => 'Accrued Expenses', 'category' => 'liability', 'subcategory' => 'current'],
            '2100' => ['name' => 'Customer Deposits', 'category' => 'liability', 'subcategory' => 'current'],
            '2200' => ['name' => 'Taxes Payable', 'category' => 'liability', 'subcategory' => 'current'],
            '2300' => ['name' => 'Short-term Loans', 'category' => 'liability', 'subcategory' => 'current'],
            '2400' => ['name' => 'Long-term Loans', 'category' => 'liability', 'subcategory' => 'long_term'],

            // EQUITY (3000-3999) - Credit Normal Balance
            '3010' => ['name' => 'Owner Capital', 'category' => 'equity', 'subcategory' => 'capital'],
            '3020' => ['name' => 'Retained Earnings', 'category' => 'equity', 'subcategory' => 'retained'],
            '3030' => ['name' => 'Current Year Earnings', 'category' => 'equity', 'subcategory' => 'retained'],

            // REVENUE (4000-4999) - Credit Normal Balance
            '4010' => ['name' => 'Water Sales Revenue', 'category' => 'revenue', 'subcategory' => 'operating'],
            '4020' => ['name' => 'Penalty Revenue', 'category' => 'revenue', 'subcategory' => 'operating'],
            '4030' => ['name' => 'Miscellaneous Revenue', 'category' => 'revenue', 'subcategory' => 'operating'],
            '4040' => ['name' => 'Connection Fee Revenue', 'category' => 'revenue', 'subcategory' => 'operating'],
            '4100' => ['name' => 'Interest Income', 'category' => 'revenue', 'subcategory' => 'non_operating'],

            // EXPENSES (5000-5999) - Debit Normal Balance
            '5010' => ['name' => 'Salaries & Wages', 'category' => 'expense', 'subcategory' => 'operating'],
            '5020' => ['name' => 'Rent Expense', 'category' => 'expense', 'subcategory' => 'operating'],
            '5030' => ['name' => 'Utilities - Electricity', 'category' => 'expense', 'subcategory' => 'operating'],
            '5040' => ['name' => 'Utilities - Water', 'category' => 'expense', 'subcategory' => 'operating'],
            '5050' => ['name' => 'Office Supplies', 'category' => 'expense', 'subcategory' => 'operating'],
            '5060' => ['name' => 'Maintenance & Repairs', 'category' => 'expense', 'subcategory' => 'operating'],
            '5070' => ['name' => 'Transportation', 'category' => 'expense', 'subcategory' => 'operating'],
            '5080' => ['name' => 'Communication', 'category' => 'expense', 'subcategory' => 'operating'],
            '5090' => ['name' => 'Insurance', 'category' => 'expense', 'subcategory' => 'operating'],
            '5100' => ['name' => 'Professional Fees', 'category' => 'expense', 'subcategory' => 'operating'],
            '5200' => ['name' => 'Depreciation Expense', 'category' => 'expense', 'subcategory' => 'non_cash'],
            '5300' => ['name' => 'Bank Charges', 'category' => 'expense', 'subcategory' => 'operating'],
            '5400' => ['name' => 'Taxes & Licenses', 'category' => 'expense', 'subcategory' => 'operating'],
            '5500' => ['name' => 'Training & Development', 'category' => 'expense', 'subcategory' => 'operating'],
            '5600' => ['name' => 'Marketing & Advertising', 'category' => 'expense', 'subcategory' => 'operating'],
            '5700' => ['name' => 'Bad Debt Expense', 'category' => 'expense', 'subcategory' => 'operating'],

            // COST OF SALES (6000-6999) - Debit Normal Balance
            '6010' => ['name' => 'Water Purchase Cost', 'category' => 'cogs', 'subcategory' => 'direct'],
            '6020' => ['name' => 'Treatment Cost', 'category' => 'cogs', 'subcategory' => 'direct'],
            '6030' => ['name' => 'Distribution Cost', 'category' => 'cogs', 'subcategory' => 'direct'],
        ];
    }

    /**
     * Base Aggregation Engine
     * Single source of truth for all account balances across date ranges
     *
     * Queries the database, parses JSON entries, aggregates debits/credits,
     * and applies normal balance math.
     *
     * @param string $startDate Starting date for aggregation (inclusive)
     * @param string $endDate Ending date for aggregation (inclusive)
     * @param int|null $billerId Optional biller ID override (defaults to current tenant)
     * @return array Associative array keyed by account code with balance data
     */
    private function getAggregatedBalances(string $startDate, string $endDate, ?int $billerId = null): array
    {
        $entries = DB::table('journal_entries')
            ->whereDate('transaction_date', '>=', $startDate)
            ->whereDate('transaction_date', '<=', $endDate)
            ->get();

        $accounts = [];
        $chartOfAccounts = $this->chartOfAccounts();

        // Initialize all accounts with zero balances
        foreach ($chartOfAccounts as $code => $info) {
            $accounts[$code] = [
                'code' => $code,
                'name' => $info['name'],
                'category' => $info['category'],
                'subcategory' => $info['subcategory'],
                'debit' => 0.0,
                'credit' => 0.0,
                'balance' => 0.0,
            ];
        }

        // Aggregate journal entry data from JSON entries column
        foreach ($entries as $entry) {
            $lines = json_decode($entry->entries, true) ?? [];
            if (!is_array($lines)) {
                continue;
            }
            foreach ($lines as $line) {
                if (!is_array($line)) {
                    continue;
                }
                $code = $line['account_code'] ?? '';
                if (!$code || !isset($accounts[$code])) {
                    continue;
                }

                $debit = (float) ($line['debit'] ?? 0);
                $credit = (float) ($line['credit'] ?? 0);

                $accounts[$code]['debit'] += $debit;
                $accounts[$code]['credit'] += $credit;
            }
        }

        // Apply normal balance math
        // Assets, Expenses, COGS: Debit increases = positive balance (Debit - Credit)
        // Liabilities, Equity, Revenue: Credit increases = positive balance (Credit - Debit)
        foreach ($accounts as $code => &$account) {
            if (in_array($account['category'], ['asset', 'expense', 'cogs'])) {
                $account['balance'] = $account['debit'] - $account['credit'];
            } else {
                $account['balance'] = $account['credit'] - $account['debit'];
            }
        }

        return $accounts;
    }

    /**
     * Legacy alias for backwards compatibility
     * @deprecated Use getAggregatedBalances() instead
     */
    private function getAccountBalances(string $startDate, string $endDate, ?int $billerId = null): array
    {
        return $this->getAggregatedBalances($startDate, $endDate, $billerId);
    }

    // ==================== TRIAL BALANCE ====================

    /**
     * Preview Trial Balance
     */
    public function previewTrialBalance(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $data = $this->generateTrialBalanceData($request->start_date, $request->end_date);

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download Trial Balance
     */
    public function downloadTrialBalance(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'format' => 'required|in:pdf,csv',
        ]);

        $data = $this->generateTrialBalanceData($request->start_date, $request->end_date);
        $dateLabel = Carbon::parse($request->start_date)->format('M j, Y') . ' - ' . Carbon::parse($request->end_date)->format('M j, Y');

        if ($request->format === 'csv') {
            return $this->downloadTrialBalanceCsv($data, $dateLabel);
        }

        return $this->downloadTrialBalancePdf($data, $dateLabel);
    }

    /**
     * Generate Trial Balance Data
     * Uses getAggregatedBalances as the single source of truth
     */
    private function generateTrialBalanceData(string $startDate, string $endDate): array
    {
        $accounts = $this->getAggregatedBalances($startDate, $endDate);

        $rows = [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($accounts as $code => $account) {
            if ($account['debit'] == 0 && $account['credit'] == 0) {
                continue;
            }

            $rows[] = [
                'code' => $code,
                'account_name' => $account['name'],
                'category' => $account['category'],
                'debit' => round($account['debit'], 2),
                'credit' => round($account['credit'], 2),
                'balance' => round($account['balance'], 2),
            ];

            $totalDebit += $account['debit'];
            $totalCredit += $account['credit'];
        }

        // Sort by account code
        usort($rows, fn($a, $b) => $a['code'] <=> $b['code']);

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'generated_at' => now()->toISOString(),
            ],
            'accounts' => $rows,
            'summary' => [
                'total_debit' => round($totalDebit, 2),
                'total_credit' => round($totalCredit, 2),
                'balanced' => abs($totalDebit - $totalCredit) < 0.01,
            ],
        ];
    }

    // ==================== INCOME STATEMENT ====================

    /**
     * Preview Income Statement
     */
    public function previewIncomeStatement(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $data = $this->generateIncomeStatementData($request->start_date, $request->end_date);

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download Income Statement
     */
    public function downloadIncomeStatement(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'format' => 'required|in:pdf,csv',
        ]);

        $data = $this->generateIncomeStatementData($request->start_date, $request->end_date);
        $dateLabel = Carbon::parse($request->start_date)->format('M j, Y') . ' - ' . Carbon::parse($request->end_date)->format('M j, Y');

        if ($request->format === 'csv') {
            return $this->downloadIncomeStatementCsv($data, $dateLabel);
        }

        return $this->downloadIncomeStatementPdf($data, $dateLabel);
    }

    /**
     * Generate Income Statement (Profit & Loss) Data
     *
     * Filters accounts where category is 'revenue', 'expense', or 'cogs'
     * Computes: Net Income = Total Revenue - (Total Expenses + Total COGS)
     *
     * @param string $startDate Start of reporting period
     * @param string $endDate End of reporting period
     * @return array Grouped account data with subtotals and final Net Income
     */
    private function generateIncomeStatementData(string $startDate, string $endDate): array
    {
        // Use the base aggregation engine as single source of truth
        $allAccounts = $this->getAggregatedBalances($startDate, $endDate);

        // Filter to only Revenue, Expense, and COGS accounts for P&L
        $revenue = [];
        $cogs = [];
        $operatingExpenses = [];
        $otherExpenses = [];
        $nonOperatingIncome = [];

        $totalRevenue = 0.0;
        $totalCOGS = 0.0;
        $totalOperatingExpenses = 0.0;
        $totalOtherExpenses = 0.0;
        $totalNonOperatingIncome = 0.0;

        foreach ($allAccounts as $code => $account) {
            if ($account['balance'] == 0) continue;

            // Only process Revenue, Expense, and COGS categories
            switch ($account['category']) {
                case 'revenue':
                    if ($account['subcategory'] === 'non_operating') {
                        $nonOperatingIncome[] = $account;
                        $totalNonOperatingIncome += $account['balance'];
                    } else {
                        $revenue[] = $account;
                        $totalRevenue += $account['balance'];
                    }
                    break;

                case 'cogs':
                    $cogs[] = $account;
                    $totalCOGS += $account['balance'];
                    break;

                case 'expense':
                    if ($account['subcategory'] === 'operating' || $account['subcategory'] === 'non_cash') {
                        $operatingExpenses[] = $account;
                        $totalOperatingExpenses += $account['balance'];
                    } else {
                        $otherExpenses[] = $account;
                        $totalOtherExpenses += $account['balance'];
                    }
                    break;
            }
        }

        // Sort each section by account code for consistent display
        usort($revenue, fn($a, $b) => $a['code'] <=> $b['code']);
        usort($cogs, fn($a, $b) => $a['code'] <=> $b['code']);
        usort($operatingExpenses, fn($a, $b) => $a['code'] <=> $b['code']);
        usort($otherExpenses, fn($a, $b) => $a['code'] <=> $b['code']);
        usort($nonOperatingIncome, fn($a, $b) => $a['code'] <=> $b['code']);

        // Calculate Income Statement formulas
        // Gross Profit = Revenue - COGS
        $grossProfit = $totalRevenue - $totalCOGS;

        // Operating Income = Gross Profit - Operating Expenses
        $operatingIncome = $grossProfit - $totalOperatingExpenses;

        // Income Before Tax = Operating Income + Other Income - Other Expenses
        $incomeBeforeTax = $operatingIncome + $totalNonOperatingIncome - $totalOtherExpenses;

        // Net Income = Income Before Tax (taxes can be added here if needed)
        $netIncome = $incomeBeforeTax;

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'generated_at' => now()->toISOString(),
            ],
            'revenue' => [
                'items' => $revenue,
                'total' => round($totalRevenue, 2),
            ],
            'cost_of_goods_sold' => [
                'items' => $cogs,
                'total' => round($totalCOGS, 2),
            ],
            'gross_profit' => round($grossProfit, 2),
            'operating_expenses' => [
                'items' => $operatingExpenses,
                'total' => round($totalOperatingExpenses, 2),
            ],
            'operating_income' => round($operatingIncome, 2),
            'non_operating_income' => [
                'items' => $nonOperatingIncome,
                'total' => round($totalNonOperatingIncome, 2),
            ],
            'other_expenses' => [
                'items' => $otherExpenses,
                'total' => round($totalOtherExpenses, 2),
            ],
            'income_before_tax' => round($incomeBeforeTax, 2),
            'net_income' => round($netIncome, 2),
        ];
    }

    /**
     * Calculate Net Income for a given period
     * Public method used internally by Balance Sheet for retained earnings
     *
     * @param string $startDate Start of period
     * @param string $endDate End of period
     * @return float Net Income (positive) or Net Loss (negative)
     */
    public function calculateNetIncome(string $startDate, string $endDate): float
    {
        $incomeStatement = $this->generateIncomeStatementData($startDate, $endDate);
        return $incomeStatement['net_income'];
    }

    // ==================== BALANCE SHEET ====================

    /**
     * Preview Balance Sheet
     */
    public function previewBalanceSheet(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'as_of_date' => 'required|date',
            ]);

            $data = $this->generateBalanceSheetData($request->as_of_date);

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download Balance Sheet
     */
    public function downloadBalanceSheet(Request $request)
    {
        $request->validate([
            'as_of_date' => 'required|date',
            'format' => 'required|in:pdf,csv',
        ]);

        $data = $this->generateBalanceSheetData($request->as_of_date);
        $dateLabel = 'As of ' . Carbon::parse($request->as_of_date)->format('M j, Y');

        if ($request->format === 'csv') {
            return $this->downloadBalanceSheetCsv($data, $dateLabel);
        }

        return $this->downloadBalanceSheetPdf($data, $dateLabel);
    }

    /**
     * Generate Balance Sheet Data
     *
     * Captures cumulative lifetime balances (from 1970-01-01 to as_of_date)
     * for Assets, Liabilities, and Equity accounts.
     *
     * DYNAMIC RETAINED EARNINGS CALCULATION:
     * - Calls calculateNetIncome() internally to determine net income/loss
     *   from the beginning of records up to the as_of_date.
     * - Injects this calculated value into account code '3020' (Retained Earnings)
     *   in the equity section.
     *
     * VERIFICATION: Ensures Total Assets = Total Liabilities + Total Equity
     *
     * @param string $asOfDate The snapshot date for the balance sheet
     * @return array Structured balance sheet data with verification flag
     */
    private function generateBalanceSheetData(string $asOfDate): array
    {
        // Step 1: Get cumulative balances from beginning of time to as_of_date
        // Using '1970-01-01' as epoch start to capture all historical transactions
        $accounts = $this->getAggregatedBalances('1970-01-01', $asOfDate);

        // Step 2: Calculate dynamic retained earnings (net income up to this point)
        // This bridges the Income Statement to the Balance Sheet
        $retainedEarnings = $this->calculateNetIncome('1970-01-01', $asOfDate);

        // Containers for categorized accounts
        $currentAssets = [];
        $fixedAssets = [];
        $intangibleAssets = [];
        $contraAssets = [];
        $currentLiabilities = [];
        $longTermLiabilities = [];
        $equity = [];

        // Running totals
        $totalCurrentAssets = 0.0;
        $totalFixedAssets = 0.0;
        $totalIntangibleAssets = 0.0;
        $totalContraAssets = 0.0;
        $totalCurrentLiabilities = 0.0;
        $totalLongTermLiabilities = 0.0;
        $totalEquity = 0.0;

        // Step 3: Categorize accounts by type and subcategory
        foreach ($accounts as $code => $account) {
            // Skip accounts with zero balance
            if ($account['balance'] == 0 && $code !== '3020') continue;

            switch ($account['category']) {
                case 'asset':
                    switch ($account['subcategory']) {
                        case 'current':
                            $currentAssets[] = $account;
                            $totalCurrentAssets += $account['balance'];
                            break;
                        case 'fixed':
                            $fixedAssets[] = $account;
                            $totalFixedAssets += $account['balance'];
                            break;
                        case 'intangible':
                            $intangibleAssets[] = $account;
                            $totalIntangibleAssets += $account['balance'];
                            break;
                        case 'contra':
                            $contraAssets[] = $account;
                            $totalContraAssets += $account['balance'];
                            break;
                    }
                    break;

                case 'liability':
                    switch ($account['subcategory']) {
                        case 'current':
                            $currentLiabilities[] = $account;
                            $totalCurrentLiabilities += $account['balance'];
                            break;
                        case 'long_term':
                            $longTermLiabilities[] = $account;
                            $totalLongTermLiabilities += $account['balance'];
                            break;
                    }
                    break;

                case 'equity':
                    // Handle Retained Earnings (3020) specially
                    if ($code === '3020') {
                        // Use the dynamically calculated retained earnings value
                        $retainedEarningsAccount = $account;
                        $retainedEarningsAccount['balance'] = $retainedEarnings;
                        $retainedEarningsAccount['name'] .= ' (Calculated)';
                        $equity[] = $retainedEarningsAccount;
                        $totalEquity += $retainedEarnings;
                    } else {
                        $equity[] = $account;
                        $totalEquity += $account['balance'];
                    }
                    break;
            }
        }

        // If no retained earnings entry exists in the data, add it
        $hasRetainedEarnings = false;
        foreach ($equity as $item) {
            if ($item['code'] === '3020') {
                $hasRetainedEarnings = true;
                break;
            }
        }

        if (!$hasRetainedEarnings && $retainedEarnings != 0) {
            $chart = $this->chartOfAccounts();
            $equity[] = [
                'code' => '3020',
                'name' => $chart['3020']['name'] . ' (Calculated)',
                'category' => 'equity',
                'subcategory' => 'retained',
                'debit' => 0,
                'credit' => $retainedEarnings,
                'balance' => $retainedEarnings,
            ];
            $totalEquity += $retainedEarnings;
        }

        // Step 4: Sort each section by account code for consistent display
        usort($currentAssets, fn($a, $b) => $a['code'] <=> $b['code']);
        usort($fixedAssets, fn($a, $b) => $a['code'] <=> $b['code']);
        usort($currentLiabilities, fn($a, $b) => $a['code'] <=> $b['code']);
        usort($longTermLiabilities, fn($a, $b) => $a['code'] <=> $b['code']);
        usort($equity, fn($a, $b) => $a['code'] <=> $b['code']);

        // Step 5: Calculate totals
        // Assets = Current + Fixed + Intangible - Accumulated Depreciation (contra)
        $totalAssets = $totalCurrentAssets + $totalFixedAssets + $totalIntangibleAssets - $totalContraAssets;

        // Liabilities = Current + Long-term
        $totalLiabilities = $totalCurrentLiabilities + $totalLongTermLiabilities;

        // Liabilities + Equity
        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquity;

        // Step 6: Verification - Assets must equal Liabilities + Equity
        $isBalanced = abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01;

        return [
            'as_of_date' => $asOfDate,
            'generated_at' => now()->toISOString(),
            'retained_arnings_calculated' => round($retainedEarnings, 2),
            'assets' => [
                'current' => ['items' => $currentAssets, 'total' => round($totalCurrentAssets, 2)],
                'fixed' => ['items' => $fixedAssets, 'total' => round($totalFixedAssets, 2)],
                'intangible' => ['items' => $intangibleAssets, 'total' => round($totalIntangibleAssets, 2)],
                'contra' => ['items' => $contraAssets, 'total' => round($totalContraAssets, 2)],
                'total' => round($totalAssets, 2),
            ],
            'liabilities' => [
                'current' => ['items' => $currentLiabilities, 'total' => round($totalCurrentLiabilities, 2)],
                'long_term' => ['items' => $longTermLiabilities, 'total' => round($totalLongTermLiabilities, 2)],
                'total' => round($totalLiabilities, 2),
            ],
            'equity' => [
                'items' => $equity,
                'total' => round($totalEquity, 2),
            ],
            'total_liabilities_and_equity' => round($totalLiabilitiesAndEquity, 2),
            'balanced' => abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01,
        ];
    }

    // ==================== EXPORT HELPERS ====================

    private function downloadTrialBalanceCsv(array $data, string $dateLabel)
    {
        $filename = 'Trial_Balance_' . now()->format('Y-m-d_His') . '.csv';

        $callback = function() use ($data, $dateLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['TRIAL BALANCE']);
            fputcsv($out, ['Period:', $dateLabel]);
            fputcsv($out, ['Generated:', now()->format('Y-m-d H:i:s')]);
            fputcsv($out, []);

            fputcsv($out, ['Account Code', 'Account Name', 'Category', 'Debit', 'Credit', 'Balance']);

            foreach ($data['accounts'] as $account) {
                fputcsv($out, [
                    $account['code'],
                    $account['account_name'],
                    $account['category'],
                    $account['debit'] ? number_format($account['debit'], 2) : '',
                    $account['credit'] ? number_format($account['credit'], 2) : '',
                    number_format($account['balance'], 2),
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['', 'TOTAL', '', number_format($data['summary']['total_debit'], 2), number_format($data['summary']['total_credit'], 2), '']);
            fputcsv($out, []);
            fputcsv($out, ['Status:', $data['summary']['balanced'] ? 'BALANCED' : 'UNBALANCED']);

            fclose($out);
        };

        return response()->streamDownload($callback, $filename, ['Content-Type' => 'text/csv']);
    }

    private function downloadTrialBalancePdf(array $data, string $dateLabel)
    {
        $html = view('finance.reports.trial-balance-pdf', [
            'data' => $data,
            'dateLabel' => $dateLabel,
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('A4', 'portrait');
        $filename = 'Trial_Balance_' . now()->format('Y-m-d_His') . '.pdf';

        return $pdf->download($filename);
    }

    private function downloadIncomeStatementCsv(array $data, string $dateLabel)
    {
        $filename = 'Income_Statement_' . now()->format('Y-m-d_His') . '.csv';

        $callback = function() use ($data, $dateLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['INCOME STATEMENT']);
            fputcsv($out, ['Period:', $dateLabel]);
            fputcsv($out, ['Generated:', now()->format('Y-m-d H:i:s')]);
            fputcsv($out, []);

            fputcsv($out, ['REVENUE']);
            fputcsv($out, ['Account Code', 'Account Name', 'Amount']);
            foreach ($data['revenue']['items'] as $item) {
                fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
            }
            fputcsv($out, ['', 'Total Revenue', number_format($data['revenue']['total'], 2)]);
            fputcsv($out, []);

            fputcsv($out, ['COST OF GOODS SOLD']);
            foreach ($data['cost_of_goods_sold']['items'] as $item) {
                fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
            }
            fputcsv($out, ['', 'Total COGS', number_format($data['cost_of_goods_sold']['total'], 2)]);
            fputcsv($out, []);

            fputcsv($out, ['', 'GROSS PROFIT', number_format($data['gross_profit'], 2)]);
            fputcsv($out, []);

            fputcsv($out, ['OPERATING EXPENSES']);
            foreach ($data['operating_expenses']['items'] as $item) {
                fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
            }
            fputcsv($out, ['', 'Total Operating Expenses', number_format($data['operating_expenses']['total'], 2)]);
            fputcsv($out, []);

            fputcsv($out, ['', 'OPERATING INCOME', number_format($data['operating_income'], 2)]);
            fputcsv($out, []);

            if ($data['non_operating_income']['total'] > 0 || count($data['non_operating_income']['items']) > 0) {
                fputcsv($out, ['NON-OPERATING INCOME']);
                foreach ($data['non_operating_income']['items'] as $item) {
                    fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
                }
                fputcsv($out, ['', 'Total Non-Operating Income', number_format($data['non_operating_income']['total'], 2)]);
                fputcsv($out, []);
            }

            if ($data['other_expenses']['total'] > 0 || count($data['other_expenses']['items']) > 0) {
                fputcsv($out, ['OTHER EXPENSES']);
                foreach ($data['other_expenses']['items'] as $item) {
                    fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
                }
                fputcsv($out, ['', 'Total Other Expenses', number_format($data['other_expenses']['total'], 2)]);
                fputcsv($out, []);
            }

            fputcsv($out, ['', 'NET INCOME', number_format($data['net_income'], 2)]);

            fclose($out);
        };

        return response()->streamDownload($callback, $filename, ['Content-Type' => 'text/csv']);
    }

    private function downloadIncomeStatementPdf(array $data, string $dateLabel)
    {
        $html = view('finance.reports.income-statement-pdf', [
            'data' => $data,
            'dateLabel' => $dateLabel,
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('A4', 'portrait');
        $filename = 'Income_Statement_' . now()->format('Y-m-d_His') . '.pdf';

        return $pdf->download($filename);
    }

    private function downloadBalanceSheetCsv(array $data, string $dateLabel)
    {
        $filename = 'Balance_Sheet_' . now()->format('Y-m-d_His') . '.csv';

        $callback = function() use ($data, $dateLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['BALANCE SHEET']);
            fputcsv($out, [$dateLabel]);
            fputcsv($out, ['Generated:', now()->format('Y-m-d H:i:s')]);
            fputcsv($out, []);

            fputcsv($out, ['ASSETS']);
            fputcsv($out, ['Account Code', 'Account Name', 'Amount']);

            fputcsv($out, ['Current Assets']);
            foreach ($data['assets']['current']['items'] as $item) {
                fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
            }
            fputcsv($out, ['', 'Total Current Assets', number_format($data['assets']['current']['total'], 2)]);
            fputcsv($out, []);

            if (count($data['assets']['fixed']['items']) > 0) {
                fputcsv($out, ['Fixed Assets']);
                foreach ($data['assets']['fixed']['items'] as $item) {
                    fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
                }
                fputcsv($out, ['', 'Total Fixed Assets', number_format($data['assets']['fixed']['total'], 2)]);
                fputcsv($out, []);
            }

            if (count($data['assets']['contra']['items']) > 0) {
                fputcsv($out, ['Less: Accumulated Depreciation']);
                foreach ($data['assets']['contra']['items'] as $item) {
                    fputcsv($out, [$item['code'], $item['name'], '(' . number_format(abs($item['balance']), 2) . ')']);
                }
                fputcsv($out, ['', 'Total Accumulated Depreciation', '(' . number_format(abs($data['assets']['contra']['total']), 2) . ')']);
                fputcsv($out, []);
            }

            fputcsv($out, ['', 'TOTAL ASSETS', number_format($data['assets']['total'], 2)]);
            fputcsv($out, []);

            fputcsv($out, ['LIABILITIES']);
            fputcsv($out, ['Current Liabilities']);
            foreach ($data['liabilities']['current']['items'] as $item) {
                fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
            }
            fputcsv($out, ['', 'Total Current Liabilities', number_format($data['liabilities']['current']['total'], 2)]);
            fputcsv($out, []);

            if (count($data['liabilities']['long_term']['items']) > 0) {
                fputcsv($out, ['Long-term Liabilities']);
                foreach ($data['liabilities']['long_term']['items'] as $item) {
                    fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
                }
                fputcsv($out, ['', 'Total Long-term Liabilities', number_format($data['liabilities']['long_term']['total'], 2)]);
                fputcsv($out, []);
            }

            fputcsv($out, ['', 'TOTAL LIABILITIES', number_format($data['liabilities']['total'], 2)]);
            fputcsv($out, []);

            fputcsv($out, ['EQUITY']);
            foreach ($data['equity']['items'] as $item) {
                fputcsv($out, [$item['code'], $item['name'], number_format($item['balance'], 2)]);
            }
            fputcsv($out, ['', 'TOTAL EQUITY', number_format($data['equity']['total'], 2)]);
            fputcsv($out, []);

            fputcsv($out, ['', 'TOTAL LIABILITIES & EQUITY', number_format($data['total_liabilities_and_equity'], 2)]);
            fputcsv($out, []);
            fputcsv($out, ['Status:', $data['balanced'] ? 'BALANCED' : 'UNBALANCED']);

            fclose($out);
        };

        return response()->streamDownload($callback, $filename, ['Content-Type' => 'text/csv']);
    }

    private function downloadBalanceSheetPdf(array $data, string $dateLabel)
    {
        $html = view('finance.reports.balance-sheet-pdf', [
            'data' => $data,
            'dateLabel' => $dateLabel,
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('A4', 'portrait');
        $filename = 'Balance_Sheet_' . now()->format('Y-m-d_His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Display financial reports index
     */
    public function index()
    {
        return view('finance.financial-statements.index');
    }
}
