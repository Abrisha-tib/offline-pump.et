@extends('layouts.app')

@section('title', 'Audit Log')
@section('page-title', 'Audit Log')

@section('content')
<style>
    .al-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; margin-bottom:1.25rem; }
    .al-topbar { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:0.5rem; }
    .al-body { padding:1.25rem 1.5rem; }
    .al-field-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; margin-bottom:0.2rem; }
    .al-field-value { font-size:0.875rem; color:#1e293b; font-weight:500; }
    .al-field-sub { font-size:0.78rem; color:#94a3b8; margin-top:0.1rem; }
    .al-divider { border:none; border-top:1px solid #f1f5f9; margin:1.25rem 0; }
    .al-section-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#64748b; border-bottom:2px solid #e2e8f0; padding-bottom:0.4rem; margin-bottom:1rem; }
    .al-meta-table { width:100%; border-collapse:collapse; }
    .al-meta-table td { padding:0.5rem 0.75rem; border-bottom:1px solid #f1f5f9; font-size:0.85rem; vertical-align:top; }
    .al-meta-table tr:last-child td { border-bottom:none; }
    .al-meta-table td:first-child { width:200px; font-size:0.75rem; font-weight:600; text-transform:capitalize; color:#94a3b8; white-space:nowrap; }
    .al-meta-table tr:hover td { background:#fafbff; }
    .al-table { width:100%; border-collapse:collapse; }
    .al-table th { padding:0.55rem 0.75rem; font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; background:#f8fafc; border-bottom:1px solid #e2e8f0; white-space:nowrap; }
    .al-table td { padding:0.65rem 0.75rem; border-bottom:1px solid #f1f5f9; font-size:0.875rem; color:#374151; vertical-align:middle; }
    .al-table tr:last-child td { border-bottom:none; }
    .al-table tr:hover td { background:#fafbff; }
    .al-view-btn { display:inline-flex;align-items:center;gap:0.3rem;padding:0.25rem 0.7rem;border:1px solid #e2e8f0;border-radius:6px;font-size:0.78rem;font-weight:600;color:#64748b;background:#f8fafc;text-decoration:none;transition:all 0.15s; }
    .al-view-btn:hover { border-color:#0f4c81;color:#0f4c81;background:#eff6ff; }
    .al-info-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; }
    .al-info-item { background:#f8fafc; border:1px solid #f1f5f9; border-radius:8px; padding:0.75rem 1rem; }
    .sev-critical { display:inline-flex;align-items:center;padding:0.25rem 0.75rem;border-radius:20px;font-size:0.78rem;font-weight:700;background:#fee2e2;color:#dc2626; }
    .sev-high     { display:inline-flex;align-items:center;padding:0.25rem 0.75rem;border-radius:20px;font-size:0.78rem;font-weight:700;background:#fef3c7;color:#d97706; }
    .sev-medium   { display:inline-flex;align-items:center;padding:0.25rem 0.75rem;border-radius:20px;font-size:0.78rem;font-weight:700;background:#dbeafe;color:#2563eb; }
    .sev-low      { display:inline-flex;align-items:center;padding:0.25rem 0.75rem;border-radius:20px;font-size:0.78rem;font-weight:700;background:#f1f5f9;color:#64748b; }
    .al-device-pill { display:inline-flex;align-items:center;gap:0.25rem;padding:0.15rem 0.55rem;border-radius:5px;font-size:0.75rem;font-weight:600;background:#f1f5f9;color:#374151; }
    .al-link { color:#0f4c81;text-decoration:none;font-weight:500; }
    .al-link:hover { text-decoration:underline; }
    @media (max-width:767px) {
        .al-info-grid { grid-template-columns:repeat(2,1fr); }
        .al-body { padding:1rem; }
        .al-topbar { padding:0.85rem 1rem; }
    }
</style>

<!-- Main detail card -->
<div class="al-card">
    <div class="al-topbar">
        <div>
            @php $sev = $log->severity ?? 'low'; @endphp
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fw-bold" style="font-size:1.05rem;color:#1e293b;">{{ $log->action_label }}</span>
                <span class="sev-{{ $sev }}">{{ ucfirst($sev) }}</span>
            </div>
            <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;">
                @if($log->created_at)
                    {{ $log->created_at->format('M j, Y \a\t H:i:s') }} &middot; {{ $log->created_at->diffForHumans() }}
                @else
                    Unknown time
                @endif
            </div>
        </div>
        <a href="{{ route('super.audits.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to List
        </a>
    </div>

    <div class="al-body">

        <!-- Info grid -->
        <div class="al-info-grid mb-4">
            <div class="al-info-item">
                <div class="al-field-label">Time</div>
                @if($log->created_at)
                    <div class="al-field-value">{{ $log->created_at->format('H:i:s') }}</div>
                    <div class="al-field-sub">{{ $log->created_at->format('M j, Y') }}</div>
                @else
                    <div class="al-field-value" style="color:#cbd5e1;">—</div>
                    <div class="al-field-sub" style="color:#cbd5e1;">Unknown</div>
                @endif
            </div>
            <div class="al-info-item">
                <div class="al-field-label">User</div>
                <div class="al-field-value">{{ $log->user->name ?? 'system' }}</div>
                @if($log->user)<div class="al-field-sub">{{ $log->user->email }}</div>@endif
            </div>
            <div class="al-info-item">
                <div class="al-field-label">Session ID</div>
                @if($log->session_id)
                    <div class="al-field-value">
                        <a href="{{ route('super.audits.index', ['session_id' => $log->session_id]) }}" class="al-link" style="font-size:0.8rem;">
                            {{ substr($log->session_id, 0, 14) }}…
                        </a>
                    </div>
                @else
                    <div class="al-field-value" style="color:#cbd5e1;">—</div>
                @endif
            </div>
        </div>

        <!-- Network & device row -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="al-field-label">IP Address</div>
                @if($log->ip)
                    <a href="{{ route('super.audits.index', ['ip' => $log->ip]) }}" class="al-link">{{ $log->ip }}</a>
                @else
                    <span style="color:#cbd5e1;">—</span>
                @endif
            </div>
            <div class="col-md-8">
                <div class="al-field-label">User Agent</div>
                <div style="font-size:0.8rem;color:#64748b;word-break:break-all;">{{ $log->user_agent ?? '—' }}</div>
            </div>

            @if($log->device_info)
            <div class="col-md-6">
                <div class="al-field-label">Device</div>
                <div class="d-flex gap-1 flex-wrap mt-1">
                    <span class="al-device-pill"><i class="bi bi-browser-chrome me-1"></i>{{ $log->device_info['browser'] ?? 'Unknown' }} {{ $log->device_info['browser_version'] ?? '' }}</span>
                    <span class="al-device-pill"><i class="bi bi-cpu me-1"></i>{{ $log->device_info['platform'] ?? 'Unknown' }}</span>
                    @if($log->device_info['is_mobile'] ?? false)
                        <span class="al-device-pill" style="background:#dbeafe;color:#2563eb;"><i class="bi bi-phone me-1"></i>Mobile</span>
                    @elseif($log->device_info['is_tablet'] ?? false)
                        <span class="al-device-pill" style="background:#dbeafe;color:#2563eb;"><i class="bi bi-tablet me-1"></i>Tablet</span>
                    @else
                        <span class="al-device-pill"><i class="bi bi-monitor me-1"></i>Desktop</span>
                    @endif
                </div>
            </div>
            @endif

            @if($log->geolocation && isset($log->geolocation['ip']))
            <div class="col-md-6">
                <div class="al-field-label">Geolocation</div>
                <div class="al-field-value" style="font-size:0.85rem;">
                    @if(isset($log->geolocation['country']))
                        <i class="bi bi-geo-alt me-1" style="color:#94a3b8;"></i>{{ $log->geolocation['city'] ?? '' }} {{ $log->geolocation['country'] ?? '' }}
                    @else
                        <span style="color:#94a3b8;font-size:0.8rem;">Location not available</span>
                    @endif
                </div>
            </div>
            @endif

            <div class="col-md-6">
                <div class="al-field-label">Resource</div>
                @if($log->auditable_type)
                    <div class="d-flex gap-1 align-items-center mt-1">
                        <span class="al-device-pill" style="background:#eff6ff;color:#0f4c81;">{{ class_basename($log->auditable_type) }}</span>
                        @if($log->auditable_id)
                            <span class="al-device-pill">#{{ $log->auditable_id }}</span>
                        @endif
                    </div>
                @else
                    <span style="color:#cbd5e1;">—</span>
                @endif
            </div>

            @if($log->checksum)
            <div class="col-12">
                <div class="al-field-label">Integrity Checksum</div>
                <div class="d-flex align-items-center gap-2 mt-1">
                    <code style="font-size:0.78rem;background:#f8fafc;border:1px solid #e2e8f0;padding:0.2rem 0.5rem;border-radius:5px;">{{ $log->checksum }}</code>
                    @if($log->verifyIntegrity())
                        <span class="al-device-pill" style="background:#dcfce7;color:#16a34a;"><i class="bi bi-shield-check me-1"></i>Verified</span>
                    @else
                        <span class="al-device-pill" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-shield-x me-1"></i>Integrity Failed</span>
                    @endif
                </div>
            </div>
            @endif
        </div>

        <hr class="al-divider">

        <!-- Metadata -->
        <div class="al-section-label">Metadata Details</div>
        @php $meta = is_array($log->meta) ? $log->meta : []; @endphp
        @if(count($meta))
            <div class="table-responsive">
                <table class="al-meta-table">
                    <tbody>
                        @foreach($meta as $key => $value)
                            <tr>
                                <td>{{ str_replace('_', ' ', (string) $key) }}</td>
                                <td>
                                    @if(is_array($value) || is_object($value))
                                        <pre style="margin:0;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:0.5rem 0.75rem;font-size:0.78rem;white-space:pre-wrap;color:#374151;">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @else
                                        {{ is_bool($value) ? ($value ? 'true' : 'false') : (string) $value }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="color:#94a3b8;font-size:0.85rem;padding:1rem 0;">No additional metadata</div>
        @endif
    </div>
</div>

<!-- Related Logs -->
@if(isset($relatedLogs) && $relatedLogs->isNotEmpty())
<div class="al-card">
    <div class="al-topbar">
        <div>
            <div class="fw-bold" style="font-size:0.95rem;color:#1e293b;">Related Activity</div>
            <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;">Same session or same resource</div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Severity</th>
                    <th>Action</th>
                    <th>User</th>
                    <th style="text-align:right;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($relatedLogs as $related)
                @php $rsev = $related->severity ?? 'low'; @endphp
                <tr>
                    <td>
                        @if($related->created_at)
                            <span style="font-size:0.82rem;color:#1e293b;font-weight:500;">{{ $related->created_at->format('M j, Y') }}</span><br>
                            <span style="font-size:0.75rem;color:#94a3b8;">{{ $related->created_at->format('H:i:s') }}</span>
                        @else
                            <span style="font-size:0.82rem;color:#94a3b8;">Unknown time</span>
                        @endif
                    </td>
                    <td><span class="sev-{{ $rsev }}">{{ ucfirst($rsev) }}</span></td>
                    <td><span style="font-size:0.85rem;">{{ $related->action_label }}</span></td>
                    <td><span style="font-size:0.85rem;">{{ $related->user->name ?? 'system' }}</span></td>
                    <td style="text-align:right;">
                        <a href="{{ route('super.audits.show', $related) }}" class="al-view-btn">
                            <i class="bi bi-eye"></i> View
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- View History -->
@if($log->views->isNotEmpty())
<div class="al-card">
    <div class="al-topbar">
        <div>
            <div class="fw-bold" style="font-size:0.95rem;color:#1e293b;">View History</div>
            <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;">Who has accessed this audit record</div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Viewer</th>
                    <th>Time</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @foreach($log->views as $view)
                <tr>
                    <td style="font-size:0.85rem;color:#1e293b;font-weight:500;">{{ $view->viewer->name }}</td>
                    <td>
                        @if($view->created_at)
                            <span style="font-size:0.82rem;color:#1e293b;">{{ $view->created_at->format('M j, Y') }}</span>
                            <span style="font-size:0.75rem;color:#94a3b8;"> {{ $view->created_at->format('H:i:s') }}</span>
                        @else
                            <span style="font-size:0.82rem;color:#94a3b8;">Unknown time</span>
                        @endif
                    </td>
                    <td style="font-size:0.8rem;color:#64748b;">{{ $view->ip ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
