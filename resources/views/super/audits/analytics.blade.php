@extends('layouts.app')

@section('title', 'Audit Analytics')
@section('page-title', 'Audit Analytics')



@section('content')
<style>
    .al-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; margin-bottom:1.25rem; }
    .al-topbar { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:0.5rem; }
    .al-filter-bar { display:flex; align-items:flex-end; gap:0.75rem; padding:0.85rem 1.5rem; background:#f8fafc; flex-wrap:wrap; }
    .al-filter-group { display:flex; flex-direction:column; gap:0.2rem; }
    .al-filter-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .al-filter-group .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.85rem; padding:0.35rem 0.65rem; background:#fff; min-width:160px; }
    .al-filter-group .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); }
    .al-stats { display:grid; grid-template-columns:repeat(6,1fr); gap:0.75rem; margin-bottom:1.25rem; }
    .al-stat { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:1rem 1.25rem; display:flex; align-items:center; gap:0.85rem; }
    .al-stat-icon { width:40px; height:40px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; }
    .al-stat-val { font-size:1.35rem; font-weight:700; color:#1e293b; line-height:1; }
    .al-stat-label { font-size:0.72rem; color:#94a3b8; margin-top:0.2rem; }
    .al-chart-title { font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; border-bottom:2px solid #e2e8f0; padding-bottom:0.5rem; margin-bottom:1rem; }
    .al-anomaly { background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:1rem 1.25rem; margin-bottom:1.25rem; }
    .al-anomaly-title { font-size:0.85rem; font-weight:700; color:#d97706; margin-bottom:0.5rem; display:flex; align-items:center; gap:0.4rem; }
    .al-anomaly ul { margin:0.25rem 0 0 1rem; padding:0; font-size:0.8rem; color:#92400e; }
    @media (max-width:991px) { .al-stats { grid-template-columns:repeat(3,1fr); } }
    @media (max-width:575px) { .al-stats { grid-template-columns:repeat(2,1fr); } .al-filter-bar { padding:0.75rem 1rem; } .al-filter-group { width:100%; } .al-filter-group .form-select { min-width:100%; } }
</style>

<!-- Filter card -->
<div class="al-card">
    <div class="al-topbar">
        <div>
            <div class="fw-bold" style="font-size:1.05rem;color:#1e293b;">Audit Analytics</div>
            <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;margin-top:1px;">Security and activity insights</div>
        </div>
        <a href="{{ route('super.audits.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-list-ul me-1"></i>Audit Log
        </a>
    </div>
    <form method="GET">
        <div class="al-filter-bar">
            <div class="al-filter-group">
                <span class="al-filter-label">Time Period</span>
                <select name="days" class="form-select" onchange="this.form.submit()">
                    <option value="7" @selected($days == 7)>Last 7 Days</option>
                    <option value="30" @selected($days == 30)>Last 30 Days</option>
                    <option value="90" @selected($days == 90)>Last 90 Days</option>
                </select>
            </div>
        </div>
    </form>
</div>

<!-- Stat cards -->
<div class="al-stats">
    <div class="al-stat">
        <div class="al-stat-icon" style="background:#eff6ff;color:#2563eb;"><i class="bi bi-activity"></i></div>
        <div>
            <div class="al-stat-val">{{ number_format($summary['total_events']) }}</div>
            <div class="al-stat-label">Total Events</div>
        </div>
    </div>
    <div class="al-stat">
        <div class="al-stat-icon" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-exclamation-octagon"></i></div>
        <div>
            <div class="al-stat-val" style="color:#dc2626;">{{ number_format($summary['critical_events']) }}</div>
            <div class="al-stat-label">Critical</div>
        </div>
    </div>
    <div class="al-stat">
        <div class="al-stat-icon" style="background:#fef3c7;color:#d97706;"><i class="bi bi-exclamation-triangle"></i></div>
        <div>
            <div class="al-stat-val" style="color:#d97706;">{{ number_format($summary['high_severity_events']) }}</div>
            <div class="al-stat-label">High Severity</div>
        </div>
    </div>
    <div class="al-stat">
        <div class="al-stat-icon" style="background:#f0fdf4;color:#16a34a;"><i class="bi bi-people"></i></div>
        <div>
            <div class="al-stat-val">{{ number_format($summary['unique_users']) }}</div>
            <div class="al-stat-label">Unique Users</div>
        </div>
    </div>
    <div class="al-stat">
        <div class="al-stat-icon" style="background:#fdf2f8;color:#9333ea;"><i class="bi bi-shield-x"></i></div>
        <div>
            <div class="al-stat-val">{{ number_format($summary['failed_logins']) }}</div>
            <div class="al-stat-label">Failed Logins</div>
        </div>
    </div>
    <div class="al-stat">
        <div class="al-stat-icon" style="background:#f8fafc;color:#64748b;"><i class="bi bi-graph-up"></i></div>
        <div>
            <div class="al-stat-val">{{ $summary['avg_per_day'] }}</div>
            <div class="al-stat-label">Avg / Day</div>
        </div>
    </div>
</div>

<!-- Anomalies -->
@if(count($anomalies) > 0)
<div class="al-anomaly">
    <div class="al-anomaly-title"><i class="bi bi-exclamation-triangle-fill"></i> Anomalies Detected</div>
    @foreach($anomalies as $anomaly)
        <div style="margin-bottom:0.5rem;">
            <span style="font-size:0.82rem;font-weight:600;color:#92400e;">{{ $anomaly['message'] }}</span>
            <ul>
                @foreach($anomaly['data'] as $item)
                    <li>{{ json_encode($item) }}</li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
@endif

<!-- Charts row 1 -->
<div class="row g-3 mb-3">
    <div class="col-md-8">
        <div class="al-card" style="margin-bottom:0;">
            <div style="padding:1rem 1.5rem;">
                <div class="al-chart-title">Activity Timeline</div>
                <canvas id="timelineChart" height="80"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="al-card" style="margin-bottom:0;">
            <div style="padding:1rem 1.5rem;">
                <div class="al-chart-title">Severity Distribution</div>
                <canvas id="severityChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Charts row 2 -->
<div class="row g-3">
    <div class="col-md-6">
        <div class="al-card" style="margin-bottom:0;">
            <div style="padding:1rem 1.5rem;">
                <div class="al-chart-title">Top Actions</div>
                <canvas id="actionsChart" height="120"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="al-card" style="margin-bottom:0;">
            <div style="padding:1rem 1.5rem;">
                <div class="al-chart-title">Most Active Users</div>
                <canvas id="usersChart" height="120"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const gridColor = 'rgba(226,232,240,0.6)';
const fontColor = '#94a3b8';
const baseFont = { family: 'inherit', size: 11 };

Chart.defaults.color = fontColor;
Chart.defaults.font = baseFont;

// Activity Timeline
new Chart(document.getElementById('timelineChart'), {
    type: 'line',
    data: {
        labels: @json($timeline['labels']),
        datasets: [{
            label: 'Events',
            data: @json($timeline['data']),
            borderColor: '#0f4c81',
            backgroundColor: 'rgba(15,76,129,0.08)',
            borderWidth: 2,
            pointRadius: 3,
            pointBackgroundColor: '#0f4c81',
            tension: 0.3,
            fill: true
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridColor }, ticks: { font: baseFont } },
            y: { grid: { color: gridColor }, ticks: { font: baseFont }, beginAtZero: true }
        }
    }
});

// Severity Distribution
new Chart(document.getElementById('severityChart'), {
    type: 'doughnut',
    data: {
        labels: @json($severityDist['labels']),
        datasets: [{
            data: @json($severityDist['data']),
            backgroundColor: @json($severityDist['colors']),
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'bottom', labels: { padding: 12, font: baseFont } }
        }
    }
});

// Top Actions
new Chart(document.getElementById('actionsChart'), {
    type: 'bar',
    data: {
        labels: @json($actionStats['labels']),
        datasets: [{
            label: 'Count',
            data: @json($actionStats['data']),
            backgroundColor: 'rgba(15,76,129,0.15)',
            borderColor: '#0f4c81',
            borderWidth: 1,
            borderRadius: 4
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridColor }, ticks: { font: baseFont }, beginAtZero: true },
            y: { grid: { display: false }, ticks: { font: baseFont } }
        }
    }
});

// Most Active Users
new Chart(document.getElementById('usersChart'), {
    type: 'bar',
    data: {
        labels: @json($topUsers['labels']),
        datasets: [{
            label: 'Activities',
            data: @json($topUsers['data']),
            backgroundColor: 'rgba(99,102,241,0.15)',
            borderColor: 'rgb(99,102,241)',
            borderWidth: 1,
            borderRadius: 4
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridColor }, ticks: { font: baseFont }, beginAtZero: true },
            y: { grid: { display: false }, ticks: { font: baseFont } }
        }
    }
});
</script>
@endsection
