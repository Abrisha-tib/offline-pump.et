<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AuditLogView;
use App\Models\Biller;
use App\Models\User;
use App\Models\SavedAuditFilter;
use App\Services\AuditExportService;
use App\Services\AuditAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class AuditController extends Controller
{
    public function __construct(
        private readonly AuditExportService $exportService,
        private readonly AuditAnalyticsService $analyticsService
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only([
            'q',
            'user_id',
            'action',
            'severity',
            'auditable_type',
            'auditable_id',
            'ip',
            'from',
            'to',
            'session_id',
        ]);

        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->mapWithKeys(function (string $action) {
                $log = new AuditLog;
                $log->action = $action;

                return [$action => $log->action_label];
            });

        $severities = [
            'low' => 'Low',
            'medium' => 'Medium',
            'high' => 'High',
            'critical' => 'Critical',
        ];

        // Get saved filters for current user
        $savedFilters = SavedAuditFilter::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();

        $logs = AuditLog::query()
            ->with(['user', 'biller'])
            ->when($request->filled('user_id'), function ($query) use ($request) {
                $query->where('user_id', (int) $request->input('user_id'));
            })
            ->when($request->filled('action'), function ($query) use ($request) {
                $query->where('action', (string) $request->input('action'));
            })
            ->when($request->filled('severity'), function ($query) use ($request) {
                $query->where('severity', (string) $request->input('severity'));
            })
            ->when($request->filled('auditable_type'), function ($query) use ($request) {
                $query->where('auditable_type', (string) $request->input('auditable_type'));
            })
            ->when($request->filled('auditable_id'), function ($query) use ($request) {
                $query->where('auditable_id', (int) $request->input('auditable_id'));
            })
            ->when($request->filled('ip'), function ($query) use ($request) {
                $query->where('ip', 'like', '%'.trim((string) $request->input('ip')).'%');
            })
            ->when($request->filled('session_id'), function ($query) use ($request) {
                $query->where('session_id', (string) $request->input('session_id'));
            })
            ->when($request->filled('from'), function ($query) use ($request) {
                $query->whereDate('created_at', '>=', (string) $request->input('from'));
            })
            ->when($request->filled('to'), function ($query) use ($request) {
                $query->whereDate('created_at', '<=', (string) $request->input('to'));
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = trim((string) $request->input('q'));

                $query->where(function ($q) use ($term) {
                    $q->where('action', 'like', "%{$term}%")
                        ->orWhere('ip', 'like', "%{$term}%")
                        ->orWhere('auditable_type', 'like', "%{$term}%")
                        ->orWhere('auditable_id', 'like', "%{$term}%")
                        ->orWhereHas('user', function ($uq) use ($term) {
                            $uq->where('name', 'like', "%{$term}%")
                                ->orWhere('email', 'like', "%{$term}%");
                        });
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 50))
            ->withQueryString();

        return view('super.audits.index', compact(
            'logs',
            'filters',
            'users',
            'actions',
            'severities',
            'savedFilters'
        ));
    }

    public function show(Request $request, AuditLog $auditLog)
    {
        $auditLog->load(['user', 'views.viewer']);

        // Track who viewed this audit log
        AuditLogView::create([
            'audit_log_id' => $auditLog->id,
            'viewer_id' => $request->user()->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Get related logs (same session or same resource)
        $relatedLogs = AuditLog::query()
            ->where('id', '!=', $auditLog->id)
            ->where(function ($query) use ($auditLog) {
                $query->where('session_id', $auditLog->session_id)
                    ->orWhere(function ($q) use ($auditLog) {
                        $q->where('auditable_type', $auditLog->auditable_type)
                            ->where('auditable_id', $auditLog->auditable_id);
                    });
            })
            ->with(['user'])
            ->latest()
            ->limit(10)
            ->get();

        return view('super.audits.show', [
            'log' => $auditLog,
            'relatedLogs' => $relatedLogs,
        ]);
    }

    public function analytics(Request $request)
    {
        $days = $request->input('days', 30);

        $timeline = $this->analyticsService->getActivityTimeline($days);
        $actionStats = $this->analyticsService->getActionStatistics($days);
        $severityDist = $this->analyticsService->getSeverityDistribution($days);
        $topUsers = $this->analyticsService->getTopUsers($days);
        $summary = $this->analyticsService->getSummaryStats($days);
        $anomalies = $this->analyticsService->getAnomalies(7);

        return view('super.audits.analytics', compact(
            'timeline',
            'actionStats',
            'severityDist',
            'topUsers',
            'summary',
            'anomalies',
            'days'
        ));
    }

    public function export(Request $request)
    {
        $request->validate([
            'format' => 'required|in:csv,pdf,json,excel',
        ]);

        $query = $this->buildExportQuery($request);
        
        $format = $request->input('format');
        
        return match ($format) {
            'csv' => $this->downloadCsv($query),
            'pdf' => $this->downloadPdf($query, $request),
            'json' => $this->downloadJson($query),
            'excel' => $this->downloadCsv($query), // Fallback to CSV
        };
    }
    
    protected function downloadCsv($query)
    {
        $path = $this->exportService->exportToCsv($query);
        $fullPath = storage_path('app/' . $path);
        
        return response()->download($fullPath)->deleteFileAfterSend(true);
    }
    
    protected function downloadPdf($query, $request)
    {
        $path = $this->exportService->exportToPdf($query, [
            'title' => 'Audit Log Report',
            'filters' => $request->only(['from', 'to', 'action']),
        ]);
        $fullPath = storage_path('app/' . $path);
        
        return response()->download($fullPath)->deleteFileAfterSend(true);
    }
    
    protected function downloadJson($query)
    {
        $path = $this->exportService->exportToJson($query);
        $fullPath = storage_path('app/' . $path);
        
        return response()->download($fullPath)->deleteFileAfterSend(true);
    }

    public function saveFilter(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'filters' => 'required|array',
            'is_default' => 'boolean',
        ]);

        // If setting as default, unset other defaults
        if ($request->boolean('is_default')) {
            SavedAuditFilter::query()
                ->where('user_id', $request->user()->id)
                ->update(['is_default' => false]);
        }

        $filter = SavedAuditFilter::create([
            'user_id' => $request->user()->id,
            'name' => $request->input('name'),
            'filters' => $request->input('filters'),
            'is_default' => $request->boolean('is_default'),
        ]);

        return response()->json([
            'success' => true,
            'filter' => $filter,
        ]);
    }

    public function deleteFilter(SavedAuditFilter $filter)
    {
        // Ensure user owns this filter
        if ($filter->user_id !== auth()->id()) {
            abort(403);
        }

        $filter->delete();

        return response()->json(['success' => true]);
    }

    protected function buildExportQuery(Request $request)
    {
        return AuditLog::query()
            ->with(['user'])
            ->when($request->filled('user_id'), fn($q) => $q->where('user_id', $request->input('user_id')))
            ->when($request->filled('action'), fn($q) => $q->where('action', $request->input('action')))
            ->when($request->filled('severity'), fn($q) => $q->where('severity', $request->input('severity')))
            ->when($request->filled('from'), fn($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn($q) => $q->whereDate('created_at', '<=', $request->input('to')))
            ->latest();
    }
}
