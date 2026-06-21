<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Helpers\LocaleHelper;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\User;
use App\Services\CacheService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $data = [];
        $statsCards = [];

        // Get currency display setting
        $currencyDisplay = 'code';
        if ($user->biller) {
            // Query BillerSetting directly to ensure it uses the tenant schema
            $billerSetting = \App\Models\BillerSetting::where('tenant_id', $user->biller->id)->first();
            if ($billerSetting) {
                $currencyDisplay = $billerSetting->currency_display ?? 'code';
            }
        }

        // Only compute data the user has permission to see
        if ($user->can('view_worker_stats')) {
            $data = array_merge($data, $this->calculateWorkerDashboardData());
            $ws = $data['workerStats'] ?? [];
            $statsCards[] = ['perm' => 'view_worker_stats', 'label' => __('dashboard.worker.readings_today'), 'value' => $ws['readings_today'] ?? 0, 'meta' => __('dashboard.worker.readings_recorded'), 'icon' => 'bi-speedometer', 'bg' => '#dcfce7', 'color' => '#166534'];
            $statsCards[] = ['perm' => 'view_worker_stats', 'label' => __('dashboard.worker.readings_month'), 'value' => $ws['readings_this_month'] ?? 0, 'meta' => __('dashboard.worker.this_month'), 'icon' => 'bi-calendar-month', 'bg' => '#dbeafe', 'color' => '#1d4ed8'];
            $statsCards[] = ['perm' => 'view_worker_stats', 'label' => __('dashboard.worker.bills_generated'), 'value' => $ws['bills_generated'] ?? 0, 'meta' => __('dashboard.worker.from_readings'), 'icon' => 'bi-receipt', 'bg' => '#fef3c7', 'color' => '#b45309'];
            $statsCards[] = ['perm' => 'view_worker_stats', 'label' => __('dashboard.worker.customers_served'), 'value' => $ws['customers_served'] ?? 0, 'meta' => __('dashboard.worker.unique_customers'), 'icon' => 'bi-people', 'bg' => '#f3e8ff', 'color' => '#7c3aed'];
        }

        if ($user->can('view_customers')) {
            if (empty($data)) {
                $data = array_merge($data, $this->calculateRegistrarDashboardData());
            }
            $reg = $data['registrarStats'] ?? [];
            $totalCustomers = $reg['total_customers'] ?? Customer::count();
            $statsCards[] = ['perm' => 'view_customers', 'label' => __('dashboard.stats.total_customers'), 'value' => number_format($totalCustomers), 'meta' => __('dashboard.stats.active_accounts'), 'icon' => 'bi-people-fill', 'bg' => '#f1f5f9', 'color' => '#64748b'];
        }

        if ($user->can('view_payments') || $user->can('view_bills')) {
            if (!isset($data['stats'])) {
                $adminData = $this->calculateAdminDashboardData();
                $data = array_merge($data, $adminData);
            }
            $st = $data['stats'] ?? [];

            if ($user->can('view_payments')) {
                $amount = $st['collections_mtd'] ?? 0;
                $value = LocaleHelper::formatCurrency($amount);
                $statsCards[] = ['perm' => 'view_payments', 'label' => __('dashboard.stats.collections_mtd'), 'value' => $value, 'meta' => __('dashboard.stats.this_month'), 'icon' => 'bi-cash-stack', 'bg' => '#e0f2fe', 'color' => '#0284c7'];
            }

            if ($user->can('view_bills')) {
                $statsCards[] = ['perm' => 'view_bills', 'label' => __('dashboard.stats.pending_bills'), 'value' => $st['bills_pending'] ?? 0, 'meta' => __('dashboard.stats.awaiting_payment'), 'icon' => 'bi-hourglass-split', 'bg' => '#fef9c3', 'color' => '#a16207'];
                $statsCards[] = ['perm' => 'view_bills', 'label' => __('dashboard.stats.collection_rate'), 'value' => ($st['collection_rate'] ?? 0) . '%', 'meta' => __('dashboard.stats.target') . ': 95%', 'icon' => 'bi-graph-up-arrow', 'bg' => '#dcfce7', 'color' => '#166534'];
            }
        }

        $quickActions = [];
        if ($user->can('dashboard_quick_customer')) {
            $quickActions[] = ['perm' => 'dashboard_quick_customer', 'label' => __('dashboard.quick_actions.add_customer'), 'route' => 'customers.create', 'icon' => 'bi-person-plus', 'style' => 'primary'];
        }
        if ($user->can('dashboard_quick_bill')) {
            $quickActions[] = ['perm' => 'dashboard_quick_bill', 'label' => __('dashboard.quick_actions.assign_bill'), 'route' => 'bills.index', 'icon' => 'bi-receipt', 'style' => 'primary'];
        }
        if ($user->can('dashboard_quick_reading')) {
            $quickActions[] = ['perm' => 'dashboard_quick_reading', 'label' => __('dashboard.quick_actions.add_reading'), 'route' => 'meter-readings.create', 'icon' => 'bi-speedometer', 'style' => 'primary'];
        }
        if ($user->can('dashboard_quick_lookup')) {
            $quickActions[] = ['perm' => 'dashboard_quick_lookup', 'label' => __('dashboard.quick_actions.customer_lookup'), 'route' => 'customers.index', 'icon' => 'bi-people', 'style' => 'secondary'];
        }
        if ($user->can('dashboard_quick_payments')) {
            $quickActions[] = ['perm' => 'dashboard_quick_payments', 'label' => __('dashboard.quick_actions.view_payments'), 'route' => 'payments.index', 'icon' => 'bi-credit-card', 'style' => 'secondary'];
        }
        if ($user->can('dashboard_quick_reports')) {
            $quickActions[] = ['perm' => 'dashboard_quick_reports', 'label' => __('dashboard.quick_actions.generate_report'), 'route' => 'reports.index', 'icon' => 'bi-graph-up', 'style' => 'secondary'];
        }

        $data['statsCards'] = $statsCards;
        $data['quickActions'] = $quickActions;
        $data['currency_display'] = $currencyDisplay;

        return view('admin.dashboard', $data);
    }

    /**
     * Admin dashboard data
     */
    private function calculateAdminDashboardData(): array
    {
        $dashboardData = CacheService::getDashboardStats(function () {
            return $this->calculateCachedAdminStats();
        });

        $payments = Payment::with('customer')->latest()->take(10)->get();
        $pendingBills = Bill::with('customer')->where('status', BillStatus::PENDING)->latest()->take(10)->get();

        return array_merge($dashboardData, compact('payments', 'pendingBills'));
    }

    /**
     * Worker dashboard data
     */
    private function calculateWorkerDashboardData(): array
    {
        $userId = auth()->id();

        $workerStats = [
            'readings_today' => MeterReading::where('read_by', $userId)
                ->whereDate('created_at', today())
                ->count(),
            'readings_this_month' => MeterReading::where('read_by', $userId)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'bills_generated' => MeterReading::where('read_by', $userId)
                ->whereNotNull('bill_id')
                ->count(),
            'customers_served' => MeterReading::where('read_by', $userId)
                ->distinct('customer_id')
                ->count('customer_id'),
        ];

        $workerTasks = [
            'overdue_accounts' => Bill::where('status', BillStatus::PENDING)
                ->where('due_date', '<', now())
                ->where(function ($q) use ($userId) {
                    $q->where('issued_by', $userId)
                      ->orWhereHas('meterReading', fn ($mq) => $mq->where('read_by', $userId));
                })
                ->distinct('customer_id')
                ->count('customer_id'),
            'pending_bills' => Bill::where('status', BillStatus::PENDING)
                ->where('due_date', '>=', now())
                ->where(function ($q) use ($userId) {
                    $q->where('issued_by', $userId)
                      ->orWhereHas('meterReading', fn ($mq) => $mq->where('read_by', $userId));
                })
                ->count(),
            'incomplete_records' => Customer::whereHas('meterReadings', fn ($mq) => $mq->where('read_by', $userId))
                ->where(function ($query) {
                    $query->whereNull('phone')
                        ->orWhereNull('meter_no')
                        ->orWhereNull('address');
                })
                ->count(),
            'readings_recorded' => MeterReading::where('read_by', $userId)
                ->whereDate('created_at', today())
                ->exists(),
        ];

        $workerRecentReadings = MeterReading::with(['customer', 'bill'])
            ->where('read_by', $userId)
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        $workerRecentBills = Bill::with('customer')
            ->latest()
            ->take(10)
            ->get();

        return compact('workerStats', 'workerTasks', 'workerRecentReadings', 'workerRecentBills');
    }

    /**
     * Finance dashboard data
     */
    private function calculateFinanceDashboardData(): array
    {
        $today = today();
        $currentMonth = now()->month;
        $currentYear = now()->year;

        // Tenant isolation is provided by PostgreSQL search_path — no biller_id filter needed.
        $totalCustomers = Customer::count();
        $totalBills = Bill::count();
        $pendingBillsCount = Bill::whereIn('status', [BillStatus::PENDING, BillStatus::OVERDUE])->count();
        $overdueBillsCount = Bill::where('status', BillStatus::OVERDUE)->count();
        $totalPayments = Payment::where('status', PaymentStatus::SUCCESS)->count();

        $todayCollections = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereDate('paid_at', $today)
            ->sum('amount_paid');

        $monthCollections = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereMonth('paid_at', $currentMonth)
            ->whereYear('paid_at', $currentYear)
            ->sum('amount_paid');

        $totalBilledThisMonth = Bill::whereMonth('billing_month', $currentMonth)
            ->whereYear('billing_month', $currentYear)
            ->sum('total_amount');

        $outstandingAmount = Bill::whereIn('status', [BillStatus::PENDING, BillStatus::OVERDUE])
            ->sum('total_amount');

        $overdueAmount = Bill::where('status', BillStatus::OVERDUE)->sum('total_amount');

        $collectionRate = $totalBilledThisMonth > 0
            ? round(($monthCollections / $totalBilledThisMonth) * 100, 1)
            : 0;

        $weekStart = $today->copy()->startOfWeek();
        $weekEnd = $today->copy()->endOfWeek();
        $thisWeekCollections = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereBetween('paid_at', [$weekStart, $weekEnd])
            ->sum('amount_paid');

        $lastWeekStart = $today->copy()->subWeek()->startOfWeek();
        $lastWeekEnd = $today->copy()->subWeek()->endOfWeek();
        $lastWeekCollections = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereBetween('paid_at', [$lastWeekStart, $lastWeekEnd])
            ->sum('amount_paid');

        $weeklyChange = $lastWeekCollections > 0
            ? round((($thisWeekCollections - $lastWeekCollections) / $lastWeekCollections) * 100, 1)
            : 0;

        $financeStats = [
            'total_customers' => $totalCustomers,
            'total_bills' => $totalBills,
            'pending_bills' => $pendingBillsCount,
            'overdue_bills' => $overdueBillsCount,
            'total_payments' => $totalPayments,
            'today_collections' => $todayCollections,
            'month_collections' => $monthCollections,
            'total_billed_this_month' => $totalBilledThisMonth,
            'outstanding_amount' => $outstandingAmount,
            'overdue_amount' => $overdueAmount,
            'collection_rate' => $collectionRate,
            'this_week_collections' => $thisWeekCollections,
            'weekly_change' => $weeklyChange,
        ];

        $financeMonthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->copy()->subMonths($i);
            $monthName = $date->format('M');
            $billed = Bill::whereMonth('billing_month', $date->month)
                ->whereYear('billing_month', $date->year)
                ->sum('total_amount');
            $collected = Payment::where('status', PaymentStatus::SUCCESS)
                ->whereMonth('paid_at', $date->month)
                ->whereYear('paid_at', $date->year)
                ->sum('amount_paid');
            $financeMonthlyData[] = [
                'month' => $monthName,
                'billed' => (float) $billed,
                'collected' => (float) $collected,
            ];
        }

        $financeRecentPayments = Payment::with('customer')
            ->where('status', PaymentStatus::SUCCESS)
            ->latest('paid_at')
            ->take(5)
            ->get();

        $financeRecentBills = Bill::with('customer')->latest()->take(5)->get();

        $financeTopCustomers = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereMonth('paid_at', $currentMonth)
            ->whereYear('paid_at', $currentYear)
            ->selectRaw('customer_id, SUM(amount_paid) as total')
            ->groupBy('customer_id')
            ->orderByDesc('total')
            ->take(5)
            ->with('customer')
            ->get();

        return compact('financeStats', 'financeRecentPayments', 'financeRecentBills', 'financeMonthlyData', 'financeTopCustomers');
    }

    /**
     * Gov dashboard data
     */
    private function calculateGovDashboardData(): array
    {
        $collectionsMtd = Payment::whereMonth('paid_at', now())->sum('amount_paid');
        $paidBills = Bill::where('status', 'paid')->count();
        $penaltiesCollected = Bill::where('penalty_amount', '>', 0)->sum('penalty_amount');
        $pendingReview = Bill::where('status', 'pending')->count();

        $billedMtd = Bill::whereMonth('billing_month', now())->sum('total_amount');
        $collectionRate = $billedMtd > 0 ? round(($collectionsMtd / $billedMtd) * 100, 1) : 0;

        $totalPaidBills = Bill::where('status', 'paid')->count();
        $onTimeBills = Bill::where('status', 'paid')
            ->whereColumn('updated_at', '<=', 'due_date')
            ->count();
        $ontimeRate = $totalPaidBills > 0 ? round(($onTimeBills / $totalPaidBills) * 100, 1) : 0;

        $lowPerformingBillers = User::where('role', 'biller')
            ->get()
            ->filter(function ($biller) {
                $billed = Bill::where('issued_by', $biller->id)
                    ->whereMonth('billing_month', now()->month)
                    ->sum('total_amount');
                $collected = Bill::where('issued_by', $biller->id)
                    ->where('status', 'paid')
                    ->whereMonth('billing_month', now()->month)
                    ->sum('total_amount');
                return $billed > 0 && ($collected / $billed) < 0.90;
            })->count();

        $totalRevenue = Payment::sum('amount_paid');
        $activeCustomers = Customer::whereHas('bills', function ($q) {
            $q->where('billing_month', '>=', now()->subMonths(3));
        })->count();

        $avgBill = Bill::avg('total_amount') ?? 0;
        $totalBills = Bill::count();
        $incompleteBills = Bill::whereNull('customer_id')->orWhereNull('total_amount')->count();
        $dataQuality = $totalBills > 0 ? round((($totalBills - $incompleteBills) / $totalBills) * 100, 1) : 100;

        $currentQuarter = ceil(now()->month / 3);
        $quarterEndMonth = $currentQuarter * 3;
        $quarterEndDate = now()->year . '-' . str_pad($quarterEndMonth, 2, '0', STR_PAD_LEFT) . '-15';

        $govStats = [
            'collections_mtd' => $collectionsMtd,
            'paid_bills' => $paidBills,
            'penalties_collected' => $penaltiesCollected,
            'customers' => Customer::count(),
            'pending_review' => $pendingReview,
            'collection_rate' => $collectionRate,
            'ontime_rate' => $ontimeRate,
            'total_revenue' => $totalRevenue,
            'active_customers' => $activeCustomers,
            'avg_bill' => $avgBill,
            'data_quality' => $dataQuality,
            'audit_score' => $collectionRate >= 95 ? 'A' : ($collectionRate >= 90 ? 'A-' : ($collectionRate >= 85 ? 'B+' : 'B')),
            'low_performing_billers' => $lowPerformingBillers,
            'quarter_end_date' => $quarterEndDate,
        ];

        $govRecentPayments = Payment::with('customer')->latest()->take(10)->get();
        $govRecentBills = Bill::with('customer')->latest()->take(10)->get();

        return compact('govStats', 'govRecentPayments', 'govRecentBills');
    }

    /**
     * Registrar dashboard data
     */
    private function calculateRegistrarDashboardData(): array
    {
        // Tenant isolation is provided by PostgreSQL search_path — no biller_id filter needed.
        $totalCustomers = Customer::count();
        $activeCustomers = Customer::where('status', 'active')->count();
        $inactiveCustomers = Customer::where('status', 'inactive')->count();
        $personnelCustomers = Customer::where('customer_type', 'personnel')->count();
        $companyCustomers = Customer::where('customer_type', 'company')->count();

        $newToday = Customer::whereDate('created_at', now()->toDateString())->count();
        $newYesterday = Customer::whereDate('created_at', now()->subDay()->toDateString())->count();
        $newThisWeek = Customer::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
        $lastWeek = Customer::whereBetween('created_at', [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()])->count();
        $newThisMonth = Customer::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $monthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = Customer::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();
            $monthlyData[] = [
                'month' => $date->format('M Y'),
                'count' => $count,
            ];
        }

        $registrarStats = [
            'total_customers' => $totalCustomers,
            'active_customers' => $activeCustomers,
            'inactive_customers' => $inactiveCustomers,
            'personnel_customers' => $personnelCustomers,
            'company_customers' => $companyCustomers,
            'new_today' => $newToday,
            'yesterday' => $newYesterday,
            'new_this_week' => $newThisWeek,
            'last_week' => $lastWeek,
            'new_customers_this_month' => $newThisMonth,
        ];

        $registrarRecentCustomers = Customer::latest()->take(10)->get();

        $registrarMonthlyData = $monthlyData;

        return compact('registrarStats', 'registrarRecentCustomers', 'registrarMonthlyData');
    }

    /**
     * Cached admin stats - wrapped for caching
     */
    private function calculateCachedAdminStats(): array
    {
        // Current period stats
        $stats = [
            'customers' => Customer::count(),
            'bills_pending' => Bill::where('status', BillStatus::PENDING)->count(),
            'payments_today' => Payment::whereDate('paid_at', today())->count(),
            'penalties_mtd' => Bill::whereMonth('billing_month', now())->sum('penalty_amount'),
            'collections_mtd' => Payment::whereMonth('paid_at', now())->sum('amount_paid'),
            'billed_mtd' => Bill::whereMonth('billing_month', now())->sum('total_amount'),
        ];

        $stats['collection_rate'] = $stats['billed_mtd'] > 0
            ? round(($stats['collections_mtd'] / $stats['billed_mtd']) * 100, 1)
            : 0;

        // Calculate trends (compare to last 30 days vs previous 30 days)
        $currentPeriodCustomers = Customer::where('created_at', '>=', now()->subDays(30))->count();
        $previousPeriodCustomers = Customer::whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])->count();
        $customerTrend = $previousPeriodCustomers > 0
            ? round((($currentPeriodCustomers - $previousPeriodCustomers) / $previousPeriodCustomers) * 100, 1)
            : 0;

        $currentCollections = Payment::where('paid_at', '>=', now()->subDays(30))->sum('amount_paid');
        $previousCollections = Payment::whereBetween('paid_at', [now()->subDays(60), now()->subDays(30)])->sum('amount_paid');
        $collectionTrend = $previousCollections > 0
            ? round((($currentCollections - $previousCollections) / $previousCollections) * 100, 1)
            : 0;

        $currentPending = Bill::where('status', BillStatus::PENDING)
            ->where('created_at', '>=', now()->subDays(30))
            ->count();
        $previousPending = Bill::where('status', BillStatus::PENDING)
            ->whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])
            ->count();
        $pendingTrend = $previousPending > 0
            ? round((($currentPending - $previousPending) / $previousPending) * 100, 1)
            : 0;

        $currentRate = $stats['collection_rate'];
        $previousBilled = Bill::whereBetween('billing_month', [now()->subMonths(2), now()->subMonth()])->sum('total_amount');
        $previousCollected = Payment::whereBetween('paid_at', [now()->subMonths(2), now()->subMonth()])->sum('amount_paid');
        $previousRate = $previousBilled > 0 ? round(($previousCollected / $previousBilled) * 100, 1) : 0;
        $rateTrend = $previousRate > 0
            ? round((($currentRate - $previousRate) / $previousRate) * 100, 1)
            : 0;

        // Revenue chart data (last 7 days)
        $revenueLabels = [];
        $revenueData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $revenueLabels[] = $date->format('D');
            $revenueData[] = Payment::whereDate('paid_at', $date)->sum('amount_paid') ?? 0;
        }

        $due7 = Bill::where('status', '!=', BillStatus::PAID)
            ->whereBetween('due_date', [now(), now()->addDays(7)])
            ->count();

        $due15 = Bill::where('status', '!=', BillStatus::PAID)
            ->whereBetween('due_date', [now(), now()->addDays(15)])
            ->count();

        $due30 = Bill::where('status', '!=', BillStatus::PAID)
            ->whereBetween('due_date', [now(), now()->addDays(30)])
            ->count();

        $overdue = Bill::where('status', '!=', BillStatus::PAID)
            ->where('due_date', '<', now())
            ->count();

        $penaltyAssessed = Bill::sum('penalty_amount');
        $penaltyCollected = Bill::where('status', BillStatus::PAID)->sum('penalty_amount');
        $penaltyRecoveryRate = $penaltyAssessed > 0
            ? round(($penaltyCollected / $penaltyAssessed) * 100, 1)
            : 0;

        $failedPayments24h = Payment::where('status', 'failed')
            ->where('created_at', '>=', now()->subDay())
            ->count();

        $channelMix = Payment::selectRaw('channel, count(*) as total')
            ->whereDate('created_at', today())
            ->groupBy('channel')
            ->pluck('total', 'channel');

        return compact(
            'stats',
            'due7',
            'due15',
            'due30',
            'overdue',
            'penaltyAssessed',
            'penaltyCollected',
            'penaltyRecoveryRate',
            'failedPayments24h',
            'channelMix',
            'customerTrend',
            'collectionTrend',
            'pendingTrend',
            'rateTrend',
            'revenueLabels',
            'revenueData'
        );
    }
}
