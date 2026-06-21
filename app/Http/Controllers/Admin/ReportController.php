<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Services\AuditService;
use App\Services\CacheService;
use App\Support\Tenant;
use App\Http\Requests\Admin\ReportFilterRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(ReportFilterRequest $request)
    {
        $filters = $request->validated();

        $this->audit->record([
            'user_id' => request()->user()?->id,
            'action' => 'report.viewed',
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        if ($request->filled('from') || $request->filled('to') || $request->filled('payment_status') || $request->filled('channel') || $request->filled('customer_id') || $request->filled('bill_status')) {
            $this->audit->record([
                'user_id' => request()->user()?->id,
                'action' => 'report.filtered',
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'meta' => $filters,
            ]);
        }

        $from = $request->filled('from') ? Carbon::parse((string) $request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? Carbon::parse((string) $request->input('to'))->endOfDay() : null;

                $paymentsQuery = Payment::query()
            ->with('customer');
        $paymentsQuery->when($from, fn ($q) => $q->where('paid_at', '>=', $from));
        $paymentsQuery->when($to, fn ($q) => $q->where('paid_at', '<=', $to));
        $paymentsQuery->when($request->filled('payment_status'), fn ($q) => $q->where('status', (string) $request->input('payment_status')));
        $paymentsQuery->when($request->filled('channel'), fn ($q) => $q->where('channel', (string) $request->input('channel')));
        $paymentsQuery->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', (int) $request->input('customer_id')));

        $collectionsQuery = (clone $paymentsQuery)->whereNotNull('paid_at');

        $collectionsQuery->when(! $request->filled('payment_status'), fn ($q) => $q->where('status', 'success'));

        $collections = (float) $collectionsQuery->sum('amount_paid');

        $collectionsDaily = (clone $collectionsQuery)
            ->selectRaw('DATE(paid_at) as day, SUM(amount_paid) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $collectionsMonthly = (clone $collectionsQuery)
            ->selectRaw("TO_CHAR(paid_at, 'YYYY-MM') as month, SUM(amount_paid) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $billsQuery = Bill::query()
            ->with('customer');
        if ($from) {
            $billsQuery->whereDate('billing_month', '>=', $from->copy()->startOfMonth()->toDateString());
        }
        if ($to) {
            $billsQuery->whereDate('billing_month', '<=', $to->copy()->startOfMonth()->toDateString());
        }
        if ($request->filled('customer_id')) {
            $billsQuery->where('customer_id', (int) $request->input('customer_id'));
        }

        $billsQuery->when($request->filled('bill_status'), fn ($q) => $q->where('status', (string) $request->input('bill_status')));

        $today = now()->startOfDay();
        $agingBase = (clone $billsQuery)
            ->whereIn('status', ['pending', 'overdue'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $today); // Only overdue or due today

        $todayStr = $today->toDateString();
        $aging = [
            'current' => (clone $agingBase)->whereRaw('?::date - due_date = 0', [$todayStr])->count(), // Due today
            '1_15' => (clone $agingBase)->whereRaw('?::date - due_date BETWEEN 1 AND 15', [$todayStr])->count(), // 1-15 days overdue
            '16_30' => (clone $agingBase)->whereRaw('?::date - due_date BETWEEN 16 AND 30', [$todayStr])->count(), // 16-30 days overdue
            'over_30' => (clone $agingBase)->whereRaw('?::date - due_date > 30', [$todayStr])->count(), // Over 30 days overdue
        ];

        // Calculate all financial stats
        $stats = $this->calculateFinancialStats($billsQuery, $collectionsQuery, null);

        // Period comparisons
        $periodComparisons = $this->calculatePeriodComparisons(null);

        // Channel breakdown with amounts
        $channelBreakdown = $this->getChannelBreakdown($collectionsQuery);

        // Bill status distribution with amounts
        $statusDistribution = $this->getStatusDistribution($billsQuery);

        // Customer analytics
        $topCustomers = $this->getTopCustomers($from, $to, null);
        $customerPaymentPatterns = $this->getCustomerPaymentPatterns(null);

        // Revenue chart data
        $revenueChartData = $this->getRevenueChartData(12); // Last 12 months

        $payments = $paymentsQuery->latest()->paginate(20)->withQueryString();

        $ledgerQuery = LedgerEntry::query();
        if ($from) {
            $ledgerQuery->where('occurred_at', '>=', $from);
        }
        if ($to) {
            $ledgerQuery->where('occurred_at', '<=', $to);
        }

        if ($request->filled('customer_id')) {
            $ledgerQuery->where('customer_id', (int) $request->input('customer_id'));
        }

        $ledgerSummary = $ledgerQuery
            ->selectRaw('account, SUM(debit) as debit_total, SUM(credit) as credit_total, SUM(debit) - SUM(credit) as net')
            ->groupBy('account')
            ->orderBy('account')
            ->get();

        $customerOptions = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.reports.index', compact(
            'stats',
            'payments',
            'filters',
            'customerOptions',
            'collectionsDaily',
            'collectionsMonthly',
            'aging',
            'ledgerSummary',
            'periodComparisons',
            'channelBreakdown',
            'statusDistribution',
            'topCustomers',
            'customerPaymentPatterns',
            'revenueChartData'
        ));
    }

    /**
     * Calculate comprehensive financial statistics
     */
    private function calculateFinancialStats($billsQuery, $collectionsQuery, ?int $tenantId): array
    {
        // Total collections
        $collections = (float) $collectionsQuery->sum('amount_paid');
        
        // Total bills issued
        $totalBillsCount = (clone $billsQuery)->count();
        $totalBillsAmount = (clone $billsQuery)->sum('total_amount');
        
        // Pending bills (outstanding receivables)
        $pendingBills = (clone $billsQuery)->where('status', 'pending');
        $pendingCount = $pendingBills->count();
        $pendingAmount = $pendingBills->sum('total_amount');
        
        // Overdue bills
        $overdueBills = (clone $billsQuery)->where('status', 'overdue');
        $overdueCount = $overdueBills->count();
        $overdueAmount = $overdueBills->sum('total_amount');
        
        // Paid bills
        $paidCount = (clone $billsQuery)->where('status', 'paid')->count();
        $paidAmount = (clone $billsQuery)->where('status', 'paid')->sum('total_amount');
        
        // Cancelled bills
        $cancelledCount = (clone $billsQuery)->where('status', 'cancelled')->count();
        
        // Collection rate %
        $collectionRate = $totalBillsAmount > 0 ? round(($collections / $totalBillsAmount) * 100, 2) : 0;
        
        // Penalties collected (from bills, not payments)
        $penaltiesCollected = (clone $billsQuery)->sum('penalty_amount');
        
        // Outstanding receivables
        $outstandingReceivables = $pendingAmount + $overdueAmount;
        
        return [
            'collections' => $collections,
            'total_bills_count' => $totalBillsCount,
            'total_bills_amount' => $totalBillsAmount,
            'bills_pending' => $pendingCount,
            'pending_amount' => $pendingAmount,
            'bills_paid' => $paidCount,
            'paid_amount' => $paidAmount,
            'bills_overdue' => $overdueCount,
            'overdue_amount' => $overdueAmount,
            'bills_cancelled' => $cancelledCount,
            'collection_rate' => $collectionRate,
            'penalties_collected' => $penaltiesCollected,
            'outstanding_receivables' => $outstandingReceivables,
        ];
    }

    /**
     * Calculate period comparisons (vs last month, vs last year)
     */
    private function calculatePeriodComparisons(?int $tenantId): array
    {
        $now = now();
        
        // Current month
        $currentMonthStart = $now->copy()->startOfMonth();
        $currentMonthEnd = $now->copy()->endOfMonth();
        
        // Last month
        $lastMonthStart = $now->copy()->subMonth()->startOfMonth();
        $lastMonthEnd = $now->copy()->subMonth()->endOfMonth();
        
        // Same month last year
        $lastYearMonthStart = $now->copy()->subYear()->startOfMonth();
        $lastYearMonthEnd = $now->copy()->subYear()->endOfMonth();
        
        // Collections queries
        $baseQuery = Payment::query()
            ->where('status', 'success');
        
        $currentMonthCollections = (clone $baseQuery)
            ->whereBetween('paid_at', [$currentMonthStart, $currentMonthEnd])
            ->sum('amount_paid');
            
        $lastMonthCollections = (clone $baseQuery)
            ->whereBetween('paid_at', [$lastMonthStart, $lastMonthEnd])
            ->sum('amount_paid');
            
        $lastYearMonthCollections = (clone $baseQuery)
            ->whereBetween('paid_at', [$lastYearMonthStart, $lastYearMonthEnd])
            ->sum('amount_paid');
        
        // Calculate changes
        $vsLastMonth = $lastMonthCollections > 0 
            ? round((($currentMonthCollections - $lastMonthCollections) / $lastMonthCollections) * 100, 2)
            : 0;
            
        $vsLastYear = $lastYearMonthCollections > 0
            ? round((($currentMonthCollections - $lastYearMonthCollections) / $lastYearMonthCollections) * 100, 2)
            : 0;
        
        return [
            'current_month_collections' => $currentMonthCollections,
            'last_month_collections' => $lastMonthCollections,
            'last_year_month_collections' => $lastYearMonthCollections,
            'vs_last_month_percent' => $vsLastMonth,
            'vs_last_year_percent' => $vsLastYear,
        ];
    }

    /**
     * Get payment channel breakdown with amounts and counts
     */
    private function getChannelBreakdown($collectionsQuery): array
    {
        $channels = ['telebirr', 'ussd'];
        $breakdown = [];
        
        foreach ($channels as $channel) {
            $channelQuery = clone $collectionsQuery;
            $channelQuery->where('channel', $channel);
            
            $breakdown[$channel] = [
                'count' => $channelQuery->count(),
                'amount' => $channelQuery->sum('amount_paid'),
            ];
        }
        
        return $breakdown;
    }

    /**
     * Get bill status distribution with amounts
     */
    private function getStatusDistribution($billsQuery): array
    {
        $statuses = ['pending', 'paid', 'overdue', 'cancelled'];
        $distribution = [];
        
        foreach ($statuses as $status) {
            $statusQuery = clone $billsQuery;
            $statusQuery->where('status', $status);
            
            $distribution[$status] = [
                'count' => $statusQuery->count(),
                'amount' => $statusQuery->sum('total_amount'),
            ];
        }
        
        return $distribution;
    }

    /**
     * Get top paying customers
     */
    private function getTopCustomers($from, $to, ?int $tenantId): array
    {
        $query = Payment::query()
            ->where('status', 'success')
            ->selectRaw('customer_id, COUNT(*) as payment_count, SUM(amount_paid) as total_paid')
            ->groupBy('customer_id')
            ->orderByDesc('total_paid')
            ->limit(10)
            ->with('customer:id,name,reference_code');
            
        if ($from && $to) {
            $query->whereBetween('paid_at', [$from, $to]);
        }
        
        return $query->get()->toArray();
    }

    /**
     * Get customer payment patterns
     */
    private function getCustomerPaymentPatterns(?int $tenantId): array
    {
        $baseQuery = Payment::query()
            ->where('status', 'success');
        
        // Average payment amount
        $avgPayment = $baseQuery->avg('amount_paid');
        
        // Payment frequency by day of week
        $paymentsByDay = (clone $baseQuery)
            ->selectRaw("TO_CHAR(paid_at, 'Day') as day, COUNT(*) as count")
            ->groupByRaw("TO_CHAR(paid_at, 'Day')")
            ->orderByRaw("CASE TO_CHAR(paid_at, 'Day') WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 END")
            ->pluck('count', 'day')
            ->toArray();
        
        // Peak payment hours
        $paymentsByHour = (clone $baseQuery)
            ->selectRaw('EXTRACT(HOUR FROM paid_at) as hour, COUNT(*) as count')
            ->groupBy('hour')
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', 'hour')
            ->toArray();
        
        return [
            'average_payment' => round($avgPayment, 2),
            'payments_by_day' => $paymentsByDay,
            'peak_hours' => $paymentsByHour,
        ];
    }

    /**
     * Get revenue chart data for last N months (cached)
     */
    private function getRevenueChartData(?int $tenantId, int $months = 12): array
    {
        return CacheService::getRevenueChartData($months, function () use ($tenantId, $months) {
            return $this->calculateRevenueChartData($tenantId, $months);
        });
    }

    /**
     * Calculate revenue chart data
     */
    private function calculateRevenueChartData(?int $tenantId, int $months): array
    {
        $labels = [];
        $collections = [];
        $outstanding = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = now()->subMonths($i)->endOfMonth();
            $monthLabel = $monthStart->format('M Y');

            // Collections for this month
            $monthCollections = Payment::query()
                ->where('status', 'success')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('amount_paid');

            // Bills issued this month (outstanding at end of month)
            $monthBills = Bill::query()
                ->whereYear('billing_month', $monthStart->year)
                ->whereMonth('billing_month', $monthStart->month)
                ->sum('total_amount');

            $labels[] = $monthLabel;
            $collections[] = round($monthCollections, 2);
            $outstanding[] = round($monthBills - $monthCollections, 2);
        }

        return [
            'labels' => $labels,
            'collections' => $collections,
            'outstanding' => $outstanding,
        ];
    }

    /**
     * AJAX endpoint for trend chart data (cached)
     */
    public function trendData(Request $request): array
    {
        $days = (int) $request->input('days', 365);

        return CacheService::getTrendData($days, function () use ($days) {
            return $this->calculateTrendData($days);
        });
    }

    /**
     * Calculate trend data for charts
     */
    private function calculateTrendData(int $days): array
    {
                $labels = [];
        $collections = [];
        $outstanding = [];

        $now = now();

        if ($days <= 30) {
            // Daily data for short periods
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = $now->copy()->subDays($i);
                $labels[] = $date->format('M d');

                $dayCollections = Payment::query()
                    ->where('status', 'success')
                    ->whereDate('paid_at', $date)
                    ->sum('amount_paid');

                $dayBills = Bill::query()
                    ->whereDate('billing_month', '<=', $date)
                    ->sum('total_amount');

                $collections[] = round($dayCollections, 2);
                $outstanding[] = round($dayBills - $dayCollections, 2);
            }
        } else {
            // Monthly data for longer periods
            $months = ceil($days / 30);
            for ($i = $months - 1; $i >= 0; $i--) {
                $monthStart = $now->copy()->subMonths($i)->startOfMonth();
                $monthEnd = $now->copy()->subMonths($i)->endOfMonth();
                $labels[] = $monthStart->format('M Y');

                $monthCollections = Payment::query()
                    ->where('status', 'success')
                    ->whereBetween('paid_at', [$monthStart, $monthEnd])
                    ->sum('amount_paid');

                $monthBills = Bill::query()
                    ->whereYear('billing_month', $monthStart->year)
                    ->whereMonth('billing_month', $monthStart->month)
                    ->sum('total_amount');

                $collections[] = round($monthCollections, 2);
                $outstanding[] = round($monthBills - $monthCollections, 2);
            }
        }

        return [
            'labels' => $labels,
            'collections' => $collections,
            'outstanding' => $outstanding,
        ];
    }

    public function exportCsv(ReportFilterRequest $request): StreamedResponse
    {
        $filters = $request->validated();

        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'report.exported',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'type' => 'csv',
                'filters' => $filters,
            ],
        ]);

        $from = $request->filled('from') ? Carbon::parse((string) $request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? Carbon::parse((string) $request->input('to'))->endOfDay() : null;

                $q = Payment::query()
            ->with('customer');
        $q->when($from, fn ($x) => $x->where('paid_at', '>=', $from));
        $q->when($to, fn ($x) => $x->where('paid_at', '<=', $to));
        $q->when($request->filled('payment_status'), fn ($x) => $x->where('status', (string) $request->input('payment_status')));
        $q->when($request->filled('channel'), fn ($x) => $x->where('channel', (string) $request->input('channel')));
        $q->when($request->filled('customer_id'), fn ($x) => $x->where('customer_id', (int) $request->input('customer_id')));

        $fileName = 'payments-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'payment_id',
                'customer_id',
                'customer_name',
                'amount_paid',
                'status',
                'channel',
                'paid_at',
                'telebirr_txn_id',
                'receipt_number',
            ]);

            $q->orderByDesc('id')->chunkById(500, function ($rows) use ($out) {
                foreach ($rows as $p) {
                    fputcsv($out, [
                        $p->id,
                        $p->customer_id,
                        $p->customer?->name,
                        $p->amount_paid,
                        $p->status?->value ?? (string) $p->status,
                        $p->channel?->value ?? (string) $p->channel,
                        optional($p->paid_at)->format('Y-m-d H:i:s'),
                        $p->telebirr_txn_id,
                        $p->receipt_number,
                    ]);
                }
            });

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportBillsCsv(ReportFilterRequest $request): StreamedResponse
    {
        $filters = $request->validated();

        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'report.exported',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'type' => 'bills_csv',
                'filters' => $filters,
            ],
        ]);

        $from = $request->filled('from') ? Carbon::parse((string) $request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? Carbon::parse((string) $request->input('to'))->endOfDay() : null;

                $q = Bill::query()
            ->with('customer');
        if ($from) {
            $q->whereDate('billing_month', '>=', $from->copy()->startOfMonth()->toDateString());
        }
        if ($to) {
            $q->whereDate('billing_month', '<=', $to->copy()->startOfMonth()->toDateString());
        }
        $q->when($request->filled('customer_id'), fn ($x) => $x->where('customer_id', (int) $request->input('customer_id')));
        $q->when($request->filled('bill_status'), fn ($x) => $x->where('status', (string) $request->input('bill_status')));

        $fileName = 'bills-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'bill_id',
                'customer_id',
                'customer_name',
                'billing_month',
                'amount',
                'penalty_amount',
                'total_amount',
                'status',
                'due_date',
            ]);

            $q->orderByDesc('id')->chunkById(500, function ($rows) use ($out) {
                foreach ($rows as $b) {
                    fputcsv($out, [
                        $b->id,
                        $b->customer_id,
                        $b->customer?->name,
                        optional($b->billing_month)->format('Y-m-d'),
                        $b->amount,
                        $b->penalty_amount,
                        $b->total_amount,
                        $b->status?->value ?? (string) $b->status,
                        optional($b->due_date)->format('Y-m-d'),
                    ]);
                }
            });

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(ReportFilterRequest $request)
    {
        $filters = $request->validated();

        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'report.exported',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'type' => 'pdf',
                'filters' => $filters,
            ],
        ]);

        $from = $request->filled('from') ? Carbon::parse((string) $request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? Carbon::parse((string) $request->input('to'))->endOfDay() : null;

                $paymentsQuery = Payment::query()
            ->with('customer');
        $paymentsQuery->when($from, fn ($q) => $q->where('paid_at', '>=', $from));
        $paymentsQuery->when($to, fn ($q) => $q->where('paid_at', '<=', $to));
        $paymentsQuery->when($request->filled('payment_status'), fn ($q) => $q->where('status', (string) $request->input('payment_status')));
        $paymentsQuery->when($request->filled('channel'), fn ($q) => $q->where('channel', (string) $request->input('channel')));
        $paymentsQuery->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', (int) $request->input('customer_id')));

        $collectionsQuery = (clone $paymentsQuery)->whereNotNull('paid_at');
        $collectionsQuery->when(! $request->filled('payment_status'), fn ($q) => $q->where('status', 'success'));

        $collections = (float) $collectionsQuery->sum('amount_paid');

        $collectionsDaily = (clone $collectionsQuery)
            ->selectRaw('DATE(paid_at) as day, SUM(amount_paid) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $collectionsMonthly = (clone $collectionsQuery)
            ->selectRaw("TO_CHAR(paid_at, 'YYYY-MM') as month, SUM(amount_paid) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $billsQuery = Bill::query()
            ->with('customer');
        if ($from) {
            $billsQuery->whereDate('billing_month', '>=', $from->copy()->startOfMonth()->toDateString());
        }
        if ($to) {
            $billsQuery->whereDate('billing_month', '<=', $to->copy()->startOfMonth()->toDateString());
        }
        $billsQuery->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', (int) $request->input('customer_id')));
        $billsQuery->when($request->filled('bill_status'), fn ($q) => $q->where('status', (string) $request->input('bill_status')));

        $today = now()->startOfDay();
        $agingBase = (clone $billsQuery)
            ->whereIn('status', ['pending', 'overdue'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $today); // Only overdue or due today

        $todayStr = $today->toDateString();
        $aging = [
            'current' => (clone $agingBase)->whereRaw('?::date - due_date = 0', [$todayStr])->count(),
            '1_15' => (clone $agingBase)->whereRaw('?::date - due_date BETWEEN 1 AND 15', [$todayStr])->count(),
            '16_30' => (clone $agingBase)->whereRaw('?::date - due_date BETWEEN 16 AND 30', [$todayStr])->count(),
            'over_30' => (clone $agingBase)->whereRaw('?::date - due_date > 30', [$todayStr])->count(),
        ];

        $stats = [
            'collections' => $collections,
            'bills_pending' => (clone $billsQuery)->where('status', 'pending')->count(),
            'bills_paid' => (clone $billsQuery)->where('status', 'paid')->count(),
        ];

        $payments = $paymentsQuery->latest()->limit(200)->get();
        $bills = $billsQuery->latest()->limit(200)->get();

        $ledgerQuery = LedgerEntry::query();
        if ($from) {
            $ledgerQuery->where('occurred_at', '>=', $from);
        }
        if ($to) {
            $ledgerQuery->where('occurred_at', '<=', $to);
        }
        if ($request->filled('customer_id')) {
            $ledgerQuery->where('customer_id', (int) $request->input('customer_id'));
        }

        $ledgerSummary = $ledgerQuery
            ->selectRaw('account, SUM(debit) as debit_total, SUM(credit) as credit_total, SUM(debit) - SUM(credit) as net')
            ->groupBy('account')
            ->orderBy('account')
            ->get();

        $html = view('admin.reports.pdf', compact('stats', 'payments', 'bills', 'filters', 'collectionsDaily', 'collectionsMonthly', 'aging', 'ledgerSummary'))->render();

        $pdf = new Mpdf;
        $pdf->WriteHTML($html);

        return response($pdf->Output('', \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="report.pdf"',
        ]);
    }
}
