@extends('layouts.app')

@section('title', __('reports.title'))
@section('page-title', __('reports.title'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('reports.title') }}</span>
</div>
@endsection

@section('content')
<style>
    .kpi-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 1rem;
    }
    .kpi-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #111827;
    }
    .kpi-label {
        font-size: 0.875rem;
        color: #6b7280;
    }
    .trend-badge {
        font-size: 0.75rem;
        padding: 0.125rem 0.5rem;
        border-radius: 9999px;
    }
    .trend-up { background: #dcfce7; color: #166534; }
    .trend-down { background: #fee2e2; color: #991b1b; }
    .report-nav {
        background: #fff;
        border-bottom: 2px solid #e5e7eb;
        padding: 0 1rem;
    }
    .report-nav .nav-link {
        color: #6b7280;
        font-weight: 500;
        padding: 1rem 1.25rem;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
    }
    .report-nav .nav-link:hover {
        color: #374151;
        border-bottom-color: #d1d5db;
    }
    .report-nav .nav-link.active {
        color: #0f4c81;
        border-bottom-color: #0f4c81;
    }
    .report-section {
        display: none;
    }
    .report-section.active {
        display: block;
    }
    .table-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        overflow: hidden;
    }
    @media (max-width: 768px) {
        .col-md-2 {
            width: 100% !important;
            flex: 0 0 100%;
            max-width: 100%;
        }
        .col-md-3 {
            width: 50% !important;
            flex: 0 0 50%;
            max-width: 50%;
        }
        .kpi-value {
            font-size: 1.25rem;
        }
        .table-responsive {
            font-size: 0.9rem;
        }
        .table th, .table td {
            padding: 0.75rem 0.5rem;
            white-space: normal;
        }
        .report-nav .nav {
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
        }
        .report-nav .nav-item {
            flex-shrink: 0;
        }
        .report-nav .nav-link {
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        #channelChart {
            max-height: 150px;
        }
        .d-flex.justify-content-between.mb-3 {
            flex-direction: column;
            gap: 1rem;
        }
        .d-flex.justify-content-between.mb-3 > div {
            border-right: none !important;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 1rem;
        }
        .d-flex.justify-content-between.mb-3 > div:last-child {
            border-bottom: none;
        }
        .table-card .table-responsive table {
            font-size: 0.85rem;
        }
    }
    @media (max-width: 576px) {
        .col-md-3 {
            width: 100% !important;
            flex: 0 0 100%;
            max-width: 100%;
        }
        .kpi-value {
            font-size: 1.1rem;
        }
        .kpi-label {
            font-size: 0.75rem;
        }
        .table-responsive table th:nth-child(3),
        .table-responsive table td:nth-child(3) {
            display: none;
        }
        .table th, .table td {
            padding: 0.5rem 0.25rem;
            font-size: 0.8rem;
        }
    }
</style>

{{-- Quick Filters --}}
<div class="card shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">{{ __('reports.from') }}</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">{{ __('reports.to') }}</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">{{ __('reports.payment_status') }}</label>
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">{{ __('reports.all') }}</option>
                    <option value="success" @selected(($filters['payment_status'] ?? '') === 'success')>{{ __('reports.success') }}</option>
                    <option value="failed" @selected(($filters['payment_status'] ?? '') === 'failed')>{{ __('reports.failed') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">{{ __('reports.channel') }}</label>
                <select name="channel" class="form-select form-select-sm">
                    <option value="">{{ __('reports.all') }}</option>
                    <option value="telebirr" @selected(($filters['channel'] ?? '') === 'telebirr')>{{ __('payments.channels.telebirr') }}</option>
                    <option value="ussd" @selected(($filters['channel'] ?? '') === 'ussd')>{{ __('payments.channels.ussd') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">{{ __('reports.apply') }}</button>
            </div>
            <div class="col-md-2">
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                        {{ __('reports.export') }}
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="{{ route('reports.export.csv', request()->query()) }}">{{ __('reports.export_payments_csv') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('reports.export.bills.csv', request()->query()) }}">{{ __('reports.export_bills_csv') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('reports.export.pdf', request()->query()) }}" target="_blank">{{ __('reports.export_pdf') }}</a></li>
                    </ul>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Summary Stats (Always Visible) --}}
<div class="row g-2 mb-3">
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="kpi-value">{{ number_format($stats['collections'], 2) }}</div>
                    <div class="kpi-label">{{ __('reports.total_collections') }}</div>
                </div>
                @if($periodComparisons['vs_last_month_percent'] != 0)
                    <span class="trend-badge {{ $periodComparisons['vs_last_month_percent'] > 0 ? 'trend-up' : 'trend-down' }}">
                        {{ $periodComparisons['vs_last_month_percent'] > 0 ? '+' : '' }}{{ $periodComparisons['vs_last_month_percent'] }}%
                    </span>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="kpi-value">{{ $payments->total() }}</div>
            <div class="kpi-label">{{ __('reports.total_payments') }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="kpi-value">{{ number_format($stats['outstanding_receivables'], 2) }}</div>
                    <div class="kpi-label">{{ __('reports.outstanding') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="kpi-value">{{ $stats['collection_rate'] }}%</div>
            <div class="kpi-label">{{ __('reports.collection_rate') }}</div>
        </div>
    </div>
</div>

{{-- Tab Navigation --}}
<div class="report-nav mb-3">
    <ul class="nav">
        <li class="nav-item">
            <a class="nav-link active" href="#" onclick="showTab('payments', this); return false;">
                <i class="bi bi-credit-card me-2"></i>{{ __('reports.tabs.payments') }}
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#" onclick="showTab('bills', this); return false;">
                <i class="bi bi-receipt me-2"></i>{{ __('reports.tabs.bills') }}
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#" onclick="showTab('trends', this); return false;">
                <i class="bi bi-graph-up me-2"></i>{{ __('reports.tabs.trends') }}
            </a>
        </li>
    </ul>
</div>

{{-- Tab Content --}}
<div class="tab-content">
    
    {{-- PAYMENTS TAB --}}
    <div id="payments-tab" class="report-section active">
        <div class="row g-3">
            {{-- Payment List --}}
            <div class="col-lg-8">
                <div class="table-card">
                    <div class="p-3 border-bottom bg-light">
                        <h6 class="mb-0">{{ __('reports.payment_list') }}</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('payments.table.customer') }}</th>
                                    <th>{{ __('app.common.amount') }}</th>
                                    <th>{{ __('payments.table.channel') }}</th>
                                    <th>{{ __('payments.table.paid_at') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $payment)
                                    <tr>
                                        <td>{{ $payment->customer->name ?? 'N/A' }}</td>
                                        <td class="fw-semibold">{{ number_format($payment->amount_paid, 2) }}</td>
                                        <td><span class="badge bg-secondary">{{ $payment->channel?->value ?? (string) $payment->channel }}</span></td>
                                        <td>{{ optional($payment->paid_at)->format('Y-m-d H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">{{ __('reports.no_data') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="mt-2">
                    {{ $payments->links() }}
                </div>
            </div>
            
            {{-- Channel Breakdown --}}
            <div class="col-lg-4">
                <div class="table-card">
                    <div class="p-3 border-bottom bg-light">
                        <h6 class="mb-0">{{ __('reports.channels') }}</h6>
                    </div>
                    <div class="p-3">
                        <div style="height: 200px; position: relative;">
                            <canvas id="channelChart"></canvas>
                        </div>
                        <div class="mt-3">
                            @foreach($channelBreakdown as $channel => $data)
                                <div class="d-flex justify-content-between py-2 border-bottom">
                                    <span class="text-capitalize">{{ $channel }}</span>
                                    <span class="fw-semibold">{{ number_format($data['amount'], 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    {{-- BILLS TAB --}}
    <div id="bills-tab" class="report-section">
        <div class="row g-3">
            {{-- Bill Status Summary --}}
            <div class="col-md-6">
                <div class="table-card">
                    <div class="p-3 border-bottom bg-light">
                        <h6 class="mb-0">{{ __('reports.bill_status') }}</h6>
                    </div>
                    <div class="p-3">
                        <div class="row text-center g-3">
                            <div class="col-6">
                                <div class="h4 text-success mb-1">{{ $stats['bills_paid'] }}</div>
                                <div class="small text-muted">{{ __('reports.paid') }}</div>
                                <div class="small">{{ number_format($stats['paid_amount'], 2) }}</div>
                            </div>
                            <div class="col-6">
                                <div class="h4 text-warning mb-1">{{ $stats['bills_pending'] }}</div>
                                <div class="small text-muted">{{ __('reports.pending') }}</div>
                                <div class="small">{{ number_format($stats['pending_amount'], 2) }}</div>
                            </div>
                            <div class="col-6">
                                <div class="h4 text-danger mb-1">{{ $stats['bills_overdue'] }}</div>
                                <div class="small text-muted">{{ __('reports.overdue') }}</div>
                                <div class="small">{{ number_format($stats['overdue_amount'], 2) }}</div>
                            </div>
                            <div class="col-6">
                                <div class="h4 text-secondary mb-1">{{ $stats['bills_cancelled'] }}</div>
                                <div class="small text-muted">{{ __('reports.cancelled') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Aging Analysis --}}
            <div class="col-md-6">
                <div class="table-card">
                    <div class="p-3 border-bottom bg-light">
                        <h6 class="mb-0">{{ __('reports.aging') }}</h6>
                    </div>
                    <div class="p-3">
                        @php
                            $totalAging = $aging['current'] + $aging['1_15'] + $aging['16_30'] + $aging['over_30'];
                        @endphp
                        <div class="d-flex mb-3" style="height: 30px;">
                            @if($totalAging > 0)
                                <div class="bg-success" style="width: {{ ($aging['current']/$totalAging)*100 }}%"></div>
                                <div class="bg-info" style="width: {{ ($aging['1_15']/$totalAging)*100 }}%"></div>
                                <div class="bg-warning" style="width: {{ ($aging['16_30']/$totalAging)*100 }}%"></div>
                                <div class="bg-danger" style="width: {{ ($aging['over_30']/$totalAging)*100 }}%"></div>
                            @endif
                        </div>
                        <div class="row g-2 small">
                            <div class="col-3 text-center">
                                <div class="rounded bg-success text-white py-2">{{ $aging['current'] }}<br>{{ __('reports.current') }}</div>
                            </div>
                            <div class="col-3 text-center">
                                <div class="rounded bg-info text-white py-2">{{ $aging['1_15'] }}<br>1-15d</div>
                            </div>
                            <div class="col-3 text-center">
                                <div class="rounded bg-warning text-dark py-2">{{ $aging['16_30'] }}<br>16-30d</div>
                            </div>
                            <div class="col-3 text-center">
                                <div class="rounded bg-danger text-white py-2">{{ $aging['over_30'] }}<br>30d+</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Ledger Summary --}}
            <div class="col-12">
                <div class="table-card">
                    <div class="p-3 border-bottom bg-light">
                        <h6 class="mb-0">{{ __('reports.ledger') }}</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('reports.account') }}</th>
                                    <th class="text-end">{{ __('reports.debit') }}</th>
                                    <th class="text-end">{{ __('reports.credit') }}</th>
                                    <th class="text-end">{{ __('reports.net') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ledgerSummary as $row)
                                    <tr>
                                        <td>{{ $row->account }}</td>
                                        <td class="text-end">{{ number_format($row->debit_total, 2) }}</td>
                                        <td class="text-end">{{ number_format($row->credit_total, 2) }}</td>
                                        <td class="text-end {{ $row->net >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($row->net, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">{{ __('reports.no_data') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    {{-- TRENDS TAB --}}
    <div id="trends-tab" class="report-section">
        <div class="row g-3">
            {{-- Revenue Chart --}}
            <div class="col-12">
                <div class="table-card">
                    <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">{{ __('reports.revenue_trend') }}</h6>
                        <select id="trendPeriod" class="form-select form-select-sm" style="width: auto;">
                            <option value="7">{{ __('reports.last_7_days') }}</option>
                            <option value="30">{{ __('reports.last_1_month') }}</option>
                            <option value="90">{{ __('reports.last_3_months') }}</option>
                            <option value="180">{{ __('reports.last_6_months') }}</option>
                            <option value="365" selected>{{ __('reports.last_1_year') }}</option>
                        </select>
                    </div>
                    <div class="p-3">
                        <div style="height: 250px; position: relative;">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Monthly Comparison --}}
            <div class="col-md-6">
                <div class="table-card">
                    <div class="p-3 border-bottom bg-light">
                        <h6 class="mb-0">{{ __('reports.period_comparison') }}</h6>
                    </div>
                    <div class="p-3">
                        <div class="d-flex justify-content-between mb-3">
                            <div class="text-center flex-fill border-end">
                                <div class="small text-muted">{{ __('reports.current_month') }}</div>
                                <div class="h5">{{ number_format($periodComparisons['current_month_collections'], 2) }}</div>
                            </div>
                            <div class="text-center flex-fill border-end">
                                <div class="small text-muted">{{ __('reports.last_month') }}</div>
                                <div class="h5">{{ number_format($periodComparisons['last_month_collections'], 2) }}</div>
                                <div class="small {{ $periodComparisons['vs_last_month_percent'] > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $periodComparisons['vs_last_month_percent'] }}%
                                </div>
                            </div>
                            <div class="text-center flex-fill">
                                <div class="small text-muted">{{ __('reports.last_year') }}</div>
                                <div class="h5">{{ number_format($periodComparisons['last_year_month_collections'], 2) }}</div>
                                <div class="small {{ $periodComparisons['vs_last_year_percent'] > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $periodComparisons['vs_last_year_percent'] }}%
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Top Customers --}}
            <div class="col-md-6">
                <div class="table-card">
                    <div class="p-3 border-bottom bg-light">
                        <h6 class="mb-0">{{ __('reports.top_customers') }}</h6>
                    </div>
                    <div class="p-0">
                        @forelse($topCustomers as $index => $customer)
                            <div class="d-flex align-items-center gap-3 p-3 border-bottom">
                                <div class="badge bg-{{ $index < 3 ? 'primary' : 'secondary' }}">{{ $index + 1 }}</div>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">{{ $customer['customer']['name'] ?? 'N/A' }}</div>
                                    <div class="small text-muted">{{ __('reports.payments_count', ['count' => $customer['payment_count']]) }}</div>
                                </div>
                                <div class="fw-semibold">{{ number_format($customer['total_paid'], 2) }}</div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted">{{ __('reports.no_data') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    let revenueChartInitialized = false;
    let channelChartInitialized = false;
    let revenueChartInstance = null;
    let channelChartInstance = null;
    
    function showTab(tabId, link) {
        // Hide all sections
        document.querySelectorAll('.report-section').forEach(s => s.classList.remove('active'));
        // Show selected
        document.getElementById(tabId + '-tab').classList.add('active');
        // Update nav
        document.querySelectorAll('.report-nav .nav-link').forEach(l => l.classList.remove('active'));
        link.classList.add('active');
        
        // Initialize charts when their tabs are shown
        if (tabId === 'trends' && !revenueChartInitialized) {
            initRevenueChart({
                labels: {!! json_encode($revenueChartData['labels']) !!},
                collections: {!! json_encode($revenueChartData['collections']) !!},
                outstanding: {!! json_encode($revenueChartData['outstanding']) !!}
            });
            revenueChartInitialized = true;
        }
        
        if (tabId === 'payments' && !channelChartInitialized) {
            initChannelChart();
            channelChartInitialized = true;
        }
    }
    
    // Initialize Channel Chart immediately if Payments is default (it's the default tab)
    if (document.getElementById('payments-tab').classList.contains('active')) {
        initChannelChart();
        channelChartInitialized = true;
    }
    
    // Channel Chart function
    function initChannelChart() {
        if (channelChartInstance) return;
        const channelCtx = document.getElementById('channelChart').getContext('2d');
        channelChartInstance = new Chart(channelCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode(array_keys($channelBreakdown)) !!},
                datasets: [{
                    data: {!! json_encode(array_map(fn($d) => $d['amount'], $channelBreakdown)) !!},
                    backgroundColor: ['#0f4c81', '#059669']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
    
    // Trend Period Dropdown Handler
    function initRevenueChart(data) {
        if (revenueChartInstance) {
            revenueChartInstance.destroy();
        }
        const ctx = document.getElementById('revenueChart').getContext('2d');
        revenueChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: '{{ __('reports.total_collections') }}',
                        data: data.collections,
                        backgroundColor: '#0f4c81',
                    },
                    {
                        label: '{{ __('reports.outstanding') }}',
                        data: data.outstanding,
                        backgroundColor: '#d97706',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y: { ticks: { callback: v => 'ETB ' + v.toLocaleString() } }
                }
            }
        });
    }
    
    document.getElementById('trendPeriod').addEventListener('change', function() {
        const days = this.value;
        fetch(`{{ route('reports.trend-data') }}?days=${days}`)
            .then(response => response.json())
            .then(data => {
                initRevenueChart(data);
            })
            .catch(error => console.error('Error fetching trend data:', error));
    });
</script>
@endsection
