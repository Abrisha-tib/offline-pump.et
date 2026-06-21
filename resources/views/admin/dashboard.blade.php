@extends('layouts.app')

@section('title', __('dashboard.title'))
@section('page-title', __('dashboard.welcome', ['name' => auth()->user()->name ?? '']))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
</div>
@endsection

@section('content')
@php
    $currentDateTime = now()->format('F j, Y · g:i A');
@endphp

<div class="db-datetime-subtle text-muted small mb-1">{{ $currentDateTime }}</div>
<style>
    /* Dashboard - Journal Entry Design System */
    .db-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .db-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.1rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fafbfc;
        border-radius: 10px 10px 0 0;
    }
    .db-card-title {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .db-card-body { padding: 1.25rem 1.5rem; }
    .db-card-body.p-0 { padding: 0; }

    /* Subtle datetime display */
    .db-datetime-subtle {
        font-size: 0.75rem;
        color: #94a3b8;
        font-weight: 500;
        letter-spacing: 0.02em;
        opacity: 0.8;
        text-align: left;
        margin-top: -0.5rem;
    }

    /* Stats Grid */
    .db-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1px;
        margin-bottom: 1.5rem;
        background: #e2e8f0;
        border: 1px solid #e2e8f0;
    }
    .db-stat {
        background: #fff;
        padding: 1.1rem 1.4rem;
        border-left: 3px solid transparent;
        position: relative;
    }
    .db-stat-icon {
        font-size: 1rem;
        margin-bottom: 0.5rem;
    }
    .db-stat-content { }
    .db-stat-label {
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #94a3b8;
        margin-top: 0.35rem;
    }
    .db-stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1;
        letter-spacing: -0.01em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .db-stat-meta {
        font-size: 0.7rem;
        padding: 0.1rem 0.4rem;
        font-weight: 700;
        margin-top: 0.35rem;
        display: inline-block;
    }
    .trend-up { background: #dcfce7; color: #15803d; }
    .trend-down { background: #fee2e2; color: #b91c1c; }

    /* Table */
    .db-table { width: 100%; border-collapse: collapse; }
    .db-table th {
        padding: 0.6rem 1rem;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .db-table td {
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #374151;
        vertical-align: middle;
    }
    .db-table tr:last-child td { border-bottom: none; }
    .db-table tr:hover td { background: #fafbff; }

    /* Quick Actions */
    .db-actions-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
    .db-action {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 1.25rem 0.75rem;
        border-radius: 8px;
        text-decoration: none;
        color: #374151;
        border: 1px solid #e2e8f0;
        background: #fff;
        transition: all 0.15s;
        text-align: center;
        min-height: 100px;
    }
    .db-action:hover { border-color: #0f4c81; color: #0f4c81; background: #f8fafc; }
    .db-action i { font-size: 1.5rem; color: #64748b; }
    .db-action:hover i { color: #0f4c81; }
    .db-action span { font-size: 0.8rem; font-weight: 500; }

    /* Metrics / Progress Bars */
    .db-metric { display: flex; align-items: center; gap: 1rem; padding: 0.75rem 0; border-bottom: 1px solid #f1f5f9; }
    .db-metric:last-child { border-bottom: none; }
    .db-metric-label { flex: 1; font-size: 0.875rem; color: #4b5563; }
    .db-metric-track { flex: 2; height: 6px; background: #e2e8f0; border-radius: 3px; overflow: hidden; }
    .db-metric-fill { height: 100%; border-radius: 3px; }
    .db-metric-value { font-weight: 600; color: #0f172a; min-width: 50px; text-align: right; font-size: 0.875rem; }

    /* Chart */
    .db-chart-wrap { height: 220px; position: relative; }

    /* Status badges */
    .db-badge { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
    .db-badge-success { background: #dcfce7; color: #166534; }
    .db-badge-pending { background: #fef3c7; color: #b45309; }
    .db-badge-secondary { background: #f1f5f9; color: #64748b; }

    /* Select in header */
    .db-header-select {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.8rem;
        padding: 0.3rem 0.65rem;
        background: #fff;
        color: #64748b;
    }
    .db-header-select:focus { border-color: #0f4c81; box-shadow: 0 0 0 3px rgba(15,76,129,0.08); outline: none; }

    .db-view-all {
        font-size: 0.8rem;
        font-weight: 500;
        color: #0f4c81;
        text-decoration: none;
        padding: 0.3rem 0.75rem;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        background: #fff;
        transition: all 0.15s;
    }
    .db-view-all:hover { border-color: #0f4c81; background: #f8fafc; }

    .db-btn {
        padding: 0.45rem 1rem;
        font-size: 0.875rem;
        font-weight: 500;
        border-radius: 6px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        cursor: pointer;
        transition: all 0.15s;
        border: none;
    }
    .db-btn-primary { background: #0f4c81; color: #fff; }
    .db-btn-primary:hover { background: #0d3d6b; }
    .db-btn-secondary { background: #fff; color: #64748b; border: 1px solid #e2e8f0; }
    .db-btn-secondary:hover { border-color: #0f4c81; color: #0f4c81; }

    @media (max-width: 768px) {
        .db-stats-grid { grid-template-columns: repeat(2, 1fr); }
        .db-stat-value { font-size: 1.1rem; }
        .db-card-body { padding: 1rem; }
        .db-actions-grid { gap: 0.5rem; }
        .db-action { padding: 1rem 0.5rem; min-height: 80px; }
        .db-action i { font-size: 1.25rem; }
        .db-action span { font-size: 0.75rem; }
        .db-metric { flex-direction: column; align-items: flex-start; gap: 0.5rem; }
        .db-metric-track { width: 100%; }
        .db-metric-value { text-align: left; min-width: auto; }
        .db-table th, .db-table td { padding: 0.5rem; font-size: 0.8rem; }
        .db-card-header { flex-direction: column; align-items: flex-start !important; gap: 0.25rem; text-align: left; padding: 0.5rem 1rem; }
        .db-card-header .db-card-title { font-size: 0.65rem; opacity: 0.7; }
        .db-header-select { width: 100%; }
        /* Quick Actions - Hide top bar on mobile */
        .db-card.quick-actions-top {
            display: none;
        }
    }
    @media (max-width: 576px) {
        .db-stats-grid { grid-template-columns: repeat(2, 1fr); }
        .db-stat-value { font-size: 1.1rem; }
    }
</style>

{{-- Quick Actions Bar - Dynamic, Permission-Based --}}
<div class="db-card mb-3 quick-actions-top">
    <div class="db-card-header">
        <div class="db-card-title"><i class="bi bi-lightning"></i>{{ __('dashboard.quick_actions.title') }}</div>
    </div>
    <div class="db-card-body">
        <div class="d-flex gap-2 flex-wrap">
            @forelse($quickActions as $action)
                @can($action['perm'])
                <a href="{{ route($action['route']) }}" class="db-btn db-btn-{{ $action['style'] }}">
                    <i class="bi {{ $action['icon'] }}"></i><span>{{ $action['label'] }}</span>
                </a>
                @endcan
            @empty
                <span class="text-muted">{{ __('dashboard.no_actions_available') }}</span>
            @endforelse
        </div>
    </div>
</div>

{{-- Stats Overview - Dynamic, Permission-Based --}}
<div class="db-stats-grid">
    @forelse($statsCards as $card)
        @can($card['perm'])
        <div class="db-stat" style="border-left-color:{{ $card['color'] }};">
            <div class="db-stat-icon" style="color:{{ $card['color'] }};"><i class="bi {{ $card['icon'] }}"></i></div>
            <div class="db-stat-value">{{ $card['value'] }}</div>
            <div class="db-stat-label">{{ $card['label'] }}</div>
            @if(isset($card['meta']) && $card['meta'])
                <span class="db-stat-meta">{{ $card['meta'] }}</span>
            @endif
        </div>
        @endcan
    @empty
        <div class="col-12 text-muted py-4">{{ __('dashboard.no_stats_available') }}</div>
    @endforelse
</div>

<div class="row g-3">
    {{-- Main Content --}}
    <div class="col-lg-8">
        @can('view_meter_readings')
        {{-- Recent Meter Readings --}}
        <div class="db-card mb-3">
            <div class="db-card-header">
                <div class="db-card-title"><i class="bi bi-speedometer"></i>{{ __('dashboard.worker.recent_readings') }}</div>
                <a href="{{ route('meter-readings.index') }}" class="db-view-all">{{ __('dashboard.recent.view_all') }}</a>
            </div>
            <div class="db-card-body p-0 table-responsive">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard.table.customer') }}</th>
                            <th>{{ __('dashboard.worker.reading') }}</th>
                            <th>{{ __('dashboard.table.date') }}</th>
                            <th>{{ __('dashboard.table.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($workerRecentReadings ?? []) as $reading)
                            <tr>
                                <td>{{ $reading->customer->name ?? '-' }}</td>
                                <td>{{ $reading->reading_value ?? '-' }}</td>
                                <td class="small text-muted">{{ optional($reading->reading_date)->format('M d, Y') }}</td>
                                <td>
                                    @if($reading->bill_id)
                                        <span class="db-badge db-badge-success"><span class="status-dot" style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;opacity:0.6;"></span>{{ __('dashboard.worker.billed') }}</span>
                                    @else
                                        <span class="db-badge db-badge-pending"><span class="status-dot" style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;opacity:0.6;"></span>{{ __('dashboard.worker.pending') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">{{ __('dashboard.worker.no_readings') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endcan

        @can('view_bills')
        {{-- Recent Bills --}}
        <div class="db-card {{ auth()->user()->can('view_meter_readings') ? 'mb-3' : '' }}">
            <div class="db-card-header">
                <div class="db-card-title"><i class="bi bi-receipt"></i>{{ __('dashboard.worker.recent_bills') }}</div>
                <a href="{{ route('bills.index') }}" class="db-view-all">{{ __('dashboard.recent.view_all') }}</a>
            </div>
            <div class="db-card-body p-0 table-responsive">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard.table.customer') }}</th>
                            <th>{{ __('dashboard.table.amount') }}</th>
                            <th>{{ __('dashboard.table.status') }}</th>
                            <th>{{ __('dashboard.table.due_date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($workerRecentBills ?? []) as $bill)
                            <tr>
                                <td>{{ $bill->customer->name ?? '-' }}</td>
                                <td>@formatCurrency($bill->total_amount)</td>
                                <td>
                                    @php $status = $bill->status->value; @endphp
                                    <span class="db-badge {{ $status === 'paid' ? 'db-badge-success' : ($status === 'overdue' ? 'db-badge-pending' : 'db-badge-secondary') }}">
                                        <span class="status-dot" style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;opacity:0.6;"></span>
                                        {{ ucfirst($status) }}
                                    </span>
                                </td>
                                <td class="small text-muted">{{ optional($bill->due_date)->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">{{ __('dashboard.worker.no_bills') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endcan

        @can('view_payments')
        {{-- Revenue Chart --}}
        <div class="db-card mb-3">
            <div class="db-card-header">
                <div class="db-card-title"><i class="bi bi-bar-chart-line"></i>{{ __('dashboard.charts.revenue_trend') }}</div>
                <select class="db-header-select" id="revenuePeriod">
                    <option value="7">{{ __('dashboard.periods.last_7_days') }}</option>
                    <option value="30">{{ __('dashboard.periods.last_30_days') }}</option>
                    <option value="90">{{ __('dashboard.periods.last_90_days') }}</option>
                </select>
            </div>
            <div class="db-card-body">
                <div class="db-chart-wrap">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Recent Payments --}}
        <div class="db-card">
            <div class="db-card-header">
                <div class="db-card-title"><i class="bi bi-credit-card"></i>{{ __('dashboard.recent.payments') }}</div>
                <a href="{{ route('payments.index') }}" class="db-view-all">{{ __('dashboard.recent.view_all') }}</a>
            </div>
            <div class="db-card-body p-0 table-responsive">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th class="d-none d-md-table-cell">{{ __('dashboard.table.receipt_number') }}</th>
                            <th>{{ __('dashboard.table.customer') }}</th>
                            <th>{{ __('dashboard.table.amount') }}</th>
                            <th>{{ __('dashboard.table.status') }}</th>
                            <th class="d-none d-md-table-cell">{{ __('dashboard.table.time') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($payments ?? []) as $payment)
                            <tr>
                                <td class="d-none d-md-table-cell font-monospace small">{{ $payment->receipt_number ?? '—' }}</td>
                                <td>{{ $payment->customer->name ?? '' }}</td>
                                <td>@formatCurrency($payment->amount_paid)</td>
                                <td>
                                    @php $payStatus = $payment->status->value; @endphp
                                    <span class="db-badge {{ $payStatus === 'success' ? 'db-badge-success' : 'db-badge-secondary' }}">
                                        <span class="status-dot" style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;opacity:0.6;"></span>
                                        {{ ucfirst($payStatus) }}
                                    </span>
                                </td>
                                <td class="d-none d-md-table-cell small text-muted">{{ optional($payment->paid_at)->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">{{ __('dashboard.recent.no_payments') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endcan
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-4">
        {{-- Quick Actions --}}
        <div class="db-card mb-3">
            <div class="db-card-header">
                <div class="db-card-title"><i class="bi bi-lightning"></i>{{ __('dashboard.quick_actions.title') }}</div>
            </div>
            <div class="db-card-body">
                <div class="db-actions-grid">
                    @forelse($quickActions as $action)
                        @can($action['perm'])
                        <a href="{{ route($action['route']) }}" class="db-action">
                            <i class="bi {{ $action['icon'] }}"></i>
                            <span>{{ $action['label'] }}</span>
                        </a>
                        @endcan
                    @empty
                        <span class="text-muted">{{ __('dashboard.no_actions_available') }}</span>
                    @endforelse
                </div>
            </div>
        </div>

        @can('view_bills')
        {{-- Aging Analysis --}}
        <div class="db-card mb-3">
            <div class="db-card-header">
                <div class="db-card-title"><i class="bi bi-clock-history"></i>{{ __('dashboard.aging.title') }}</div>
            </div>
            <div class="db-card-body">
                <div class="db-metric">
                    <span class="db-metric-label">{{ __('dashboard.aging.current') }}</span>
                    <div class="db-metric-track"><div class="db-metric-fill" style="width: 75%; background: #22c55e;"></div></div>
                    <span class="db-metric-value">{{ $due7 ?? 0 }}</span>
                </div>
                <div class="db-metric">
                    <span class="db-metric-label">{{ __('dashboard.aging.days_1_15') }}</span>
                    <div class="db-metric-track"><div class="db-metric-fill" style="width: 45%; background: #4a90d9;"></div></div>
                    <span class="db-metric-value">{{ $due15 ?? 0 }}</span>
                </div>
                <div class="db-metric">
                    <span class="db-metric-label">{{ __('dashboard.aging.days_16_30') }}</span>
                    <div class="db-metric-track"><div class="db-metric-fill" style="width: 30%; background: #f59e0b;"></div></div>
                    <span class="db-metric-value">{{ $due30 ?? 0 }}</span>
                </div>
                <div class="db-metric">
                    <span class="db-metric-label">{{ __('dashboard.aging.over_30_days') }}</span>
                    <div class="db-metric-track"><div class="db-metric-fill" style="width: 15%; background: #ef4444;"></div></div>
                    <span class="db-metric-value">{{ $overdue ?? 0 }}</span>
                </div>
            </div>
        </div>
        @endcan

        @can('view_payments')
        {{-- Channel Performance --}}
        <div class="db-card">
            <div class="db-card-header">
                <div class="db-card-title"><i class="bi bi-diagram-3"></i>{{ __('dashboard.payment_channels.title') }}</div>
            </div>
            <div class="db-card-body">
                @forelse(($channelMix ?? []) as $channel => $count)
                    <div class="db-metric">
                        <span class="db-metric-label text-capitalize">{{ $channel }}</span>
                        <div class="db-metric-track">
                            @php
                                $total = is_array($channelMix) ? array_sum($channelMix) : $channelMix->sum();
                                $percentage = $total > 0 ? ($count / $total) * 100 : 0;
                            @endphp
                            <div class="db-metric-fill" style="width: {{ $percentage }}%; background: #0f4c81;"></div>
                        </div>
                        <span class="db-metric-value">{{ $count }}</span>
                    </div>
                @empty
                    <div class="text-center text-muted py-3">{{ __('dashboard.payment_channels.no_payments_today') }}</div>
                @endforelse
            </div>
        </div>
        @endcan
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    let revenueChartInstance = null;

    function initRevenueChart(labels, data) {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;

        if (revenueChartInstance) {
            revenueChartInstance.destroy();
        }

        revenueChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Revenue',
                    data: data,
                    backgroundColor: 'rgba(15, 76, 129, 0.8)',
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                // Format currency according to settings and locale
                                const formatted = value.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 0});
                                @php
                                    $locale = app()->getLocale();
                                    $display = $currency_display ?? 'code';
                                @endphp
                                @if($locale === 'am')
                                    @if($display === 'name')
                                        return formatted + ' ብር';
                                    @else
                                        return 'ኢትብ ' + formatted;
                                    @endif
                                @else
                                    @if($display === 'name')
                                        return formatted + ' Birr';
                                    @else
                                        return 'ETB ' + formatted;
                                    @endif
                                @endif
                            }
                        },
                        grid: { color: '#f1f5f9' }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // Initialize chart with default data
    initRevenueChart(
        {!! json_encode($revenueLabels ?? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']) !!},
        {!! json_encode($revenueData ?? [0, 0, 0, 0, 0, 0, 0]) !!}
    );

    // Handle period dropdown change
    const revenuePeriodSelect = document.getElementById('revenuePeriod');
    if (revenuePeriodSelect) {
        revenuePeriodSelect.addEventListener('change', function() {
            const days = this.value;
            fetch(`{{ route('reports.trend-data') }}?days=${days}`)
                .then(response => response.json())
                .then(data => {
                    initRevenueChart(data.labels, data.collections);
                })
                .catch(error => console.error('Error fetching trend data:', error));
        });
    }
</script>
@endsection