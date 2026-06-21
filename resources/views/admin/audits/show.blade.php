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
    .al-info-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:1rem; }
    .al-info-item { background:#f8fafc; border:1px solid #f1f5f9; border-radius:8px; padding:0.75rem 1rem; }
    .al-device-pill { display:inline-flex;align-items:center;gap:0.25rem;padding:0.15rem 0.55rem;border-radius:5px;font-size:0.75rem;font-weight:600;background:#f1f5f9;color:#374151; }
    .al-link { color:#0f4c81; text-decoration:none; font-weight:500; }
    .al-link:hover { text-decoration:underline; }
    .al-meta-table { width:100%; border-collapse:collapse; }
    .al-meta-table td { padding:0.5rem 0.75rem; border-bottom:1px solid #f1f5f9; font-size:0.85rem; vertical-align:top; }
    .al-meta-table tr:last-child td { border-bottom:none; }
    .al-meta-table td:first-child { width:200px; font-size:0.75rem; font-weight:600; text-transform:capitalize; color:#94a3b8; white-space:nowrap; }
    .al-meta-table tr:hover td { background:#fafbff; }
    @media (max-width:767px) {
        .al-info-grid { grid-template-columns:repeat(2,1fr); }
        .al-body { padding:1rem; }
        .al-topbar { padding:0.85rem 1rem; }
    }
</style>

<div class="al-card">
    <div class="al-topbar">
        <div>
            <div class="fw-bold" style="font-size:1.05rem;color:#1e293b;">{{ $log->action_label }}</div>
            <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;margin-top:1px;">
                @if($log->created_at)
                    {{ $log->created_at->format('M j, Y \a\t H:i:s') }} &middot; {{ $log->created_at->diffForHumans() }}
                @else
                    Unknown time
                @endif
            </div>
        </div>
        <a href="{{ route('audits.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>{{ __('app.actions.back') }}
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
                <div class="al-field-label">IP Address</div>
                @if($log->ip)
                    <div class="al-field-value">
                        <a href="{{ route('audits.index', ['ip' => $log->ip]) }}" class="al-link">{{ $log->ip }}</a>
                    </div>
                @else
                    <div class="al-field-value" style="color:#cbd5e1;">—</div>
                @endif
            </div>
        </div>

        <!-- Secondary fields -->
        <div class="row g-3 mb-4">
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
            <div class="col-md-6">
                <div class="al-field-label">User Agent</div>
                @if($log->device_info)
                    <div class="d-flex gap-1 flex-wrap mt-1">
                        <span class="al-device-pill"><i class="bi bi-browser-chrome me-1"></i>{{ $log->device_info['browser'] ?? 'Unknown' }}{{ isset($log->device_info['browser_version']) && $log->device_info['browser_version'] ? ' ' . $log->device_info['browser_version'] : '' }}</span>
                        <span class="al-device-pill"><i class="bi bi-cpu me-1"></i>{{ $log->device_info['platform'] ?? 'Unknown' }}{{ isset($log->device_info['platform_version']) && $log->device_info['platform_version'] ? ' ' . $log->device_info['platform_version'] : '' }}</span>
                        @if($log->device_info['is_mobile'] ?? false)
                            <span class="al-device-pill" style="background:#dbeafe;color:#2563eb;"><i class="bi bi-phone me-1"></i>Mobile</span>
                        @elseif($log->device_info['is_tablet'] ?? false)
                            <span class="al-device-pill" style="background:#dbeafe;color:#2563eb;"><i class="bi bi-tablet me-1"></i>Tablet</span>
                        @else
                            <span class="al-device-pill"><i class="bi bi-monitor me-1"></i>Desktop</span>
                        @endif
                    </div>
                    <div style="font-size:0.72rem;color:#cbd5e1;margin-top:0.35rem;word-break:break-all;">{{ $log->user_agent ?? '' }}</div>
                @else
                    <div style="font-size:0.8rem;color:#64748b;word-break:break-all;margin-top:0.15rem;">{{ $log->user_agent ?? '—' }}</div>
                @endif
            </div>
        </div>

        <hr class="al-divider">

        <!-- Metadata -->
        <div class="al-section-label">Details</div>
        @php($meta = is_array($log->meta) ? $log->meta : [])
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
            <div style="color:#94a3b8;font-size:0.85rem;padding:1rem 0;">No additional details</div>
        @endif
    </div>
</div>
@endsection
