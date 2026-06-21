<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Biller;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        // Core statistics
        $billersTotal = Biller::query()->count();
        $billersActive = Biller::query()->where('active', true)->count();
        $usersTotal = User::query()->count();
        $usersActive = User::query()->where('status', 'active')->count();

        // Activity trends (last 7 days)
        $activityTrend = AuditLog::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->pluck('count', 'date')
            ->toArray();

        // User role distribution (using raw attributes to avoid enum casting issues)
        $usersByRole = User::query()
            ->selectRaw('role, COUNT(*) as count')
            ->groupBy('role')
            ->get()
            ->mapWithKeys(function ($item) {
                // Access the raw attribute value to avoid enum casting
                return [$item->getAttributes()['role'] => $item->count];
            })
            ->toArray();

        // Recent activity with enhanced data
        $recentActivity = AuditLog::query()
            ->with(['user'])
            ->latest()
            ->take(15)
            ->get();

        // System health metrics
        // Note: Bills and Payments are tenant-scoped, so we cannot count them directly
        // from the super-admin context. These metrics are disabled for now.
        $totalBills = 0;
        $totalPayments = 0;
        $recentLogins = AuditLog::query()
            ->where('action', 'logged_in')
            ->where('created_at', '>=', now()->subDay())
            ->count();

        // Biller activity (top 5 most active)
        // Note: Cannot use withCount for users since users table uses tenant_id, not biller_id
        // and the relationship is deprecated. Showing billers by creation date instead.
        $topBillers = Biller::query()
            ->latest()
            ->take(5)
            ->get();

        // Activity by action type (last 30 days)
        $actionStats = AuditLog::query()
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('action, COUNT(*) as count')
            ->groupBy('action')
            ->orderByDesc('count')
            ->take(10)
            ->get();

        return view('super.dashboard', [
            'mfaEnabled' => (bool) ($user?->mfa_enabled),
            'mfaConfirmedAt' => $user?->mfa_confirmed_at,
            'billersTotal' => $billersTotal,
            'billersActive' => $billersActive,
            'usersTotal' => $usersTotal,
            'usersActive' => $usersActive,
            'totalBills' => $totalBills,
            'totalPayments' => $totalPayments,
            'recentLogins' => $recentLogins,
            'recentActivity' => $recentActivity,
            'activityTrend' => $activityTrend,
            'usersByRole' => $usersByRole,
            'topBillers' => $topBillers,
            'actionStats' => $actionStats,
        ]);
    }
}
