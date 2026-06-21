<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = Tenant::id();

        $filters = $request->only([
            'q',
            'user_id',
            'action',
            'auditable_type',
            'auditable_id',
            'ip',
            'from',
            'to',
        ]);

        $users = $tenantId
            ? User::query()
                ->where('tenant_id', $tenantId)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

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

        $logs = AuditLog::query()
            ->with('user')
            ->when($request->filled('user_id'), function ($query) use ($request) {
                $query->where('user_id', (int) $request->input('user_id'));
            })
            ->when($request->filled('action'), function ($query) use ($request) {
                $query->where('action', (string) $request->input('action'));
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
            ->paginate(50)
            ->withQueryString();

        return view('admin.audits.index', compact('logs', 'filters', 'users', 'actions'));
    }

    public function show(Request $request, int $auditLog)
    {
        $log = AuditLog::findOrFail($auditLog);
        $log->load('user');

        return view('admin.audits.show', ['log' => $log]);
    }
}
