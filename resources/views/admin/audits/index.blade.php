@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page-title', 'Audit Logs')

@section('content')
<style>
    .al-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; margin-bottom:1.25rem; }
    .al-topbar { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:0.5rem; }
    .al-filter-bar { display:flex; align-items:flex-end; gap:0.75rem; padding:0.85rem 1.5rem; background:#f8fafc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; }
    .al-filter-group { display:flex; flex-direction:column; gap:0.2rem; }
    .al-filter-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .al-filter-group .form-control,
    .al-filter-group .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.85rem; padding:0.4rem 0.7rem; background:#fff; color:#374151; min-width:130px; transition:border-color 0.15s, box-shadow 0.15s; }
    .al-filter-group .form-control:focus,
    .al-filter-group .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none !important; }
    .al-filter-group .form-control::placeholder { color:#cbd5e1; }
    .al-filter-group .form-control:active,
    .al-filter-group .form-select:active { outline:none !important; box-shadow:none !important; border-color:#cbd5e1; }
    .al-quick-filters { display:flex; flex-wrap:wrap; gap:0.4rem; padding:0.75rem 1.5rem; border-bottom:1px solid #f1f5f9; background:#fff; }
    .al-pill { display:inline-flex; align-items:center; padding:0.25rem 0.75rem; border-radius:20px; font-size:0.78rem; font-weight:600; border:1px solid #e2e8f0; color:#64748b; background:#f8fafc; text-decoration:none; transition:all 0.15s; cursor:pointer; }
    .al-pill:hover { border-color:#0f4c81; color:#0f4c81; background:#eff6ff; }
    .al-pill.active { border-color:#0f4c81; color:#0f4c81; background:#eff6ff; }
    .al-pill.danger { border-color:#fee2e2; color:#dc2626; background:#fff5f5; }
    .al-pill.danger:hover, .al-pill.danger.active { border-color:#dc2626; background:#fee2e2; }
    .al-table { width:100%; border-collapse:collapse; }
    .al-table th { padding:0.55rem 0.75rem; font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; background:#f8fafc; border-bottom:1px solid #e2e8f0; white-space:nowrap; }
    .al-table td { padding:0.65rem 0.75rem; border-bottom:1px solid #f1f5f9; font-size:0.875rem; color:#374151; vertical-align:middle; }
    .al-table tr:last-child td { border-bottom:none; }
    .al-table tr:hover td { background:#fafbff; }
    .al-view-btn { display:inline-flex; align-items:center; gap:0.3rem; padding:0.25rem 0.7rem; border:1px solid #e2e8f0; border-radius:6px; font-size:0.78rem; font-weight:600; color:#64748b; background:#f8fafc; text-decoration:none; transition:all 0.15s; }
    .al-view-btn:hover { border-color:#0f4c81; color:#0f4c81; background:#eff6ff; }
    .action-pill { display:inline-block; padding:0.15rem 0.55rem; border-radius:5px; font-size:0.75rem; font-weight:600; background:#f1f5f9; color:#374151; }
    @media (max-width:767px) {
        .al-topbar { padding:0.85rem 1rem; }
        .al-filter-bar { padding:0.75rem 1rem; }
        .al-filter-group { width:100%; }
        .al-filter-group .form-control, .al-filter-group .form-select { min-width:100%; }
        .al-quick-filters { padding:0.6rem 1rem; }
        .al-table th:nth-child(4), .al-table td:nth-child(4),
        .al-table th:nth-child(5), .al-table td:nth-child(5) { display:none; }
    }
</style>

<div class="al-card">

    <!-- Top bar -->
    <div class="al-topbar">
        <div>
            <div class="fw-bold" style="font-size:1.05rem;color:#1e293b;">Audit Logs</div>
            <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;margin-top:1px;">Activity and security event trail for this account</div>
        </div>
    </div>

    <!-- Quick filter pills -->
    <div class="al-quick-filters">
        <a href="{{ route('audits.index', ['from' => now()->toDateString()]) }}"
           class="al-pill {{ ($filters['from'] ?? '') === now()->toDateString() ? 'active' : '' }}">
            <i class="bi bi-calendar-day me-1"></i>Today
        </a>
        <a href="{{ route('audits.index', ['from' => now()->subDays(7)->toDateString()]) }}"
           class="al-pill {{ ($filters['from'] ?? '') === now()->subDays(7)->toDateString() ? 'active' : '' }}">
            <i class="bi bi-calendar-week me-1"></i>Last 7 Days
        </a>
        <a href="{{ route('audits.index', ['from' => now()->subDays(30)->toDateString()]) }}"
           class="al-pill {{ ($filters['from'] ?? '') === now()->subDays(30)->toDateString() ? 'active' : '' }}">
            <i class="bi bi-calendar-month me-1"></i>Last 30 Days
        </a>
        <a href="{{ route('audits.index', ['action' => 'auth.login_failed']) }}"
           class="al-pill danger {{ ($filters['action'] ?? '') === 'auth.login_failed' ? 'active' : '' }}">
            <i class="bi bi-shield-x me-1"></i>Failed Logins
        </a>
        <button type="button" class="al-pill" onclick="document.getElementById('advFilters').classList.toggle('d-none')" style="border:1px solid #e2e8f0;">
            <i class="bi bi-sliders me-1"></i>Filters
        </button>
        @if(array_filter($filters))
        <a href="{{ route('audits.index') }}" class="al-pill danger"><i class="bi bi-x me-1"></i>Clear</a>
        @endif
    </div>

    <!-- Advanced filters (collapsed) -->
    <div id="advFilters" class="d-none">
        <form method="GET" action="{{ route('audits.index') }}">
            <div class="al-filter-bar">
                <div class="al-filter-group">
                    <span class="al-filter-label">Search</span>
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="action, user, ip...">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">User</span>
                    <select name="user_id" class="form-select">
                        <option value="">All</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected((string)($filters['user_id'] ?? '') === (string)$u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">Action</span>
                    <select name="action" class="form-select">
                        <option value="">All</option>
                        @foreach($actions as $key => $label)
                            <option value="{{ $key }}" @selected((string)($filters['action'] ?? '') === (string)$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">IP</span>
                    <input type="text" name="ip" value="{{ $filters['ip'] ?? '' }}" class="form-control" placeholder="127.0.0.1">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">From</span>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">To</span>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">Resource Type</span>
                    <input type="text" name="auditable_type" value="{{ $filters['auditable_type'] ?? '' }}" class="form-control" placeholder="Bill, Customer...">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">Resource ID</span>
                    <input type="number" name="auditable_id" value="{{ $filters['auditable_id'] ?? '' }}" class="form-control" placeholder="123">
                </div>
                <div class="d-flex gap-2 align-items-end" style="padding-bottom:1px;">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Apply</button>
                    <a href="{{ route('audits.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="table-responsive">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Resource</th>
                    <th>IP</th>
                    <th style="text-align:right;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>
                            <span style="font-size:0.82rem;color:#1e293b;font-weight:500;">{{ $log->created_at->format('M j, Y') }}</span><br>
                            <span style="font-size:0.75rem;color:#94a3b8;">{{ $log->created_at->format('H:i:s') }}</span>
                        </td>
                        <td style="font-size:0.85rem;color:#1e293b;">{{ $log->user->name ?? 'system' }}</td>
                        <td><span class="action-pill">{{ $log->action_label }}</span></td>
                        <td>
                            @if($log->auditable_type)
                                <span style="font-size:0.82rem;color:#374151;">{{ class_basename($log->auditable_type) }}</span>
                                @if($log->auditable_id)
                                    <span style="font-size:0.75rem;color:#94a3b8;"> #{{ $log->auditable_id }}</span>
                                @endif
                            @else
                                <span style="color:#cbd5e1;">—</span>
                            @endif
                        </td>
                        <td style="font-size:0.8rem;color:#64748b;">{{ $log->ip ?? '—' }}</td>
                        <td style="text-align:right;">
                            <a href="{{ route('audits.show', $log) }}" class="al-view-btn">
                                <i class="bi bi-eye"></i> View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:3rem 1rem;color:#94a3b8;">
                            <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:0.5rem;"></i>
                            No audit logs found
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div style="padding:0.75rem 1.5rem;border-top:1px solid #f1f5f9;">
        {{ $logs->links('vendor.pagination.bootstrap-5-custom', ['perPage' => 50]) }}
    </div>

</div>
@endsection
