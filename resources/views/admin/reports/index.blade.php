@extends('layouts.app')

@section('title', __('reports.title'))
@section('page-title', __('reports.title'))

@section('content')
<style>
    /* ── Core card ── */
    .al-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; margin-bottom:1.25rem; }
    .al-card-header { display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1.25rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:0.5rem; }
    .al-card-title { font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; }
    /* ── Filter bar ── */
    .al-filter-bar { display:flex; align-items:flex-end; gap:0.75rem; padding:0.85rem 1.25rem; background:#f8fafc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; }
    .al-filter-group { display:flex; flex-direction:column; gap:0.2rem; }
    .al-filter-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .al-filter-group .form-control,
    .al-filter-group .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.85rem; padding:0.4rem 0.7rem; background:#fff; color:#374151; transition:border-color 0.15s, box-shadow 0.15s; }
    .al-filter-group .form-control:focus,
    .al-filter-group .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none !important; }
    .al-filter-group .form-control::placeholder { color:#cbd5e1; }
    .al-filter-group .form-control:active,
    .al-filter-group .form-select:active { outline:none !important; box-shadow:none !important; border-color:#cbd5e1; }
    .al-filter-group input[type="date"]::-webkit-calendar-picker-indicator { filter:invert(0.5); cursor:pointer; }
    .al-apply-btn { background:#0f4c81; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; cursor:pointer; transition:background 0.15s; white-space:nowrap; }
    .al-apply-btn:hover { background:#0d3d6b; }
    /* ── KPI stats ── */
    .al-kpi-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:1px; margin-bottom:1.5rem; background:#e2e8f0; border:1px solid #e2e8f0; }
    .al-kpi { background:#fff; padding:1.1rem 1.4rem; border-left:3px solid transparent; position:relative; }
    .al-kpi-icon { font-size:1rem; margin-bottom:0.5rem; }
    .al-kpi-val { font-size:1.5rem; font-weight:700; color:#0f172a; line-height:1; letter-spacing:-0.01em; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .al-kpi-label { font-size:0.7rem; font-weight:600; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-top:0.35rem; }
    .trend-badge { font-size:0.7rem; padding:0.1rem 0.4rem; font-weight:700; margin-top:0.35rem; display:inline-block; }
    .trend-up { background:#dcfce7; color:#15803d; }
    .trend-down { background:#fee2e2; color:#b91c1c; }
    /* ── Tab nav ── */
    .al-tabs { display:flex; flex-wrap:nowrap; overflow-x:auto; overflow-y:hidden; -webkit-overflow-scrolling:touch; background:#fff; border-bottom:1px solid #e2e8f0; position:relative; align-items:center; height:42px; }
    .al-tab-btn { all:unset; display:inline-block; padding:0.5rem 1.2rem; font-size:0.82rem; font-weight:600; color:#94a3b8; white-space:nowrap; cursor:pointer; position:relative; transition:color 0.15s; line-height:1; }
    .al-tab-btn::after { content:''; position:absolute; bottom:-1px; left:0; right:0; height:2px; background:transparent; transition:background 0.15s; }
    .al-tab-btn:hover { color:#0f4c81; }
    .al-tab-btn.active { color:#0f4c81; }
    .al-tab-btn.active::after { background:#0f4c81; }
    /* ── Report section ── */
    .report-section { display:none; }
    .report-section.active { display:block; }
    /* ── Table ── */
    .al-table { width:100%; border-collapse:collapse; }
    .al-table thead tr { background:#f8fafc; }
    .al-table thead th { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; padding:0.65rem 1rem; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
    .al-table tbody td { padding:0.65rem 1rem; font-size:0.875rem; border-bottom:1px solid #f1f5f9; color:#374151; }
    .al-table tbody tr:last-child td { border-bottom:none; }
    .al-table tbody tr:hover td { background:#fafbff; }
    /* ── Financial statement links ── */
    .al-fs-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:1.5rem; display:flex; flex-direction:column; align-items:center; text-align:center; gap:0.75rem; }
    .al-fs-icon { width:48px; height:48px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
    .al-fs-title { font-size:0.95rem; font-weight:700; color:#1e293b; }
    .al-fs-desc { font-size:0.8rem; color:#94a3b8; }
    @media (max-width:768px) {
        .al-kpi-grid { grid-template-columns:repeat(2,1fr); }
        .al-filter-bar { gap:0.5rem; }
        .al-filter-group { width:calc(50% - 0.25rem); }
        .al-filter-group .form-control,
        .al-filter-group .form-select { width:100%; }
        #channelChart { max-height:150px; }
    }
    @media (max-width:576px) {
        .al-kpi-grid { grid-template-columns:repeat(2,1fr); }
        .al-filter-group { width:100%; }
        .al-kpi-val { font-size:1.1rem; }
        .al-table thead th:nth-child(3), .al-table tbody td:nth-child(3) { display:none; }
    }
</style>

{{-- Filter card --}}
<div class="al-card">
    <div class="al-card-header">
        <span class="al-card-title"><i class="bi bi-funnel me-1"></i>{{ __('reports.title') }}</span>
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i>{{ __('reports.export.title') }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('reports.export', array_merge(request()->query(), ['type' => 'csv'])) }}">{{ __('reports.export.csv') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('reports.export', array_merge(request()->query(), ['type' => 'bills-csv'])) }}">{{ __('reports.export.bills_csv') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('reports.export', array_merge(request()->query(), ['type' => 'pdf'])) }}" target="_blank">{{ __('reports.export.pdf') }}</a></li>
            </ul>
        </div>
    </div>
    <form method="GET" action="{{ route('reports.index') }}">
        <div class="al-filter-bar">
            <div class="al-filter-group">
                <span class="al-filter-label">{{ __('reports.filters.from') }}</span>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
            </div>
            <div class="al-filter-group">
                <span class="al-filter-label">{{ __('reports.filters.to') }}</span>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
            </div>
            <div class="al-filter-group">
                <span class="al-filter-label">{{ __('reports.filters.payment_status') }}</span>
                <select name="payment_status" class="form-select">
                    <option value="">{{ __('reports.filters.all') }}</option>
                    <option value="success" @selected(($filters['payment_status'] ?? '') === 'success')>Success</option>
                    <option value="failed" @selected(($filters['payment_status'] ?? '') === 'failed')>Failed</option>
                </select>
            </div>
            <div class="al-filter-group">
                <span class="al-filter-label">{{ __('reports.filters.channel') }}</span>
                <select name="channel" class="form-select">
                    <option value="">{{ __('reports.filters.all') }}</option>
                    @foreach(['telebirr', 'ussd'] as $channel)
                        <option value="{{ $channel }}" @selected(($filters['channel'] ?? '') === $channel)>{{ __('reports.channels.' . $channel) }}</option>
                    @endforeach
                </select>
            </div>
            <div style="padding-top:1.1rem;">
                <button type="submit" class="al-apply-btn">{{ __('reports.filters.apply') }}</button>
            </div>
        </div>
    </form>
</div>

{{-- KPI Stats --}}
<div class="al-kpi-grid">
    <div class="al-kpi" style="border-left-color:#2563eb;">
        <div class="al-kpi-icon" style="color:#2563eb;"><i class="bi bi-cash-stack"></i></div>
        <div class="al-kpi-val">@formatCurrency($stats['collections'])</div>
        <div class="al-kpi-label">{{ __('reports.kpi.total_collections') }}</div>
        @if($periodComparisons['vs_last_month_percent'] != 0)
            <span class="trend-badge {{ $periodComparisons['vs_last_month_percent'] > 0 ? 'trend-up' : 'trend-down' }}">
                {{ $periodComparisons['vs_last_month_percent'] > 0 ? '+' : '' }}{{ $periodComparisons['vs_last_month_percent'] }}%
            </span>
        @endif
    </div>
    <div class="al-kpi" style="border-left-color:#16a34a;">
        <div class="al-kpi-icon" style="color:#16a34a;"><i class="bi bi-credit-card"></i></div>
        <div class="al-kpi-val">{{ number_format($payments->total()) }}</div>
        <div class="al-kpi-label">{{ __('reports.kpi.total_payments') }}</div>
    </div>
    <div class="al-kpi" style="border-left-color:#d97706;">
        <div class="al-kpi-icon" style="color:#d97706;"><i class="bi bi-hourglass-split"></i></div>
        <div class="al-kpi-val">@formatCurrency($stats['outstanding_receivables'])</div>
        <div class="al-kpi-label">{{ __('reports.kpi.outstanding') }}</div>
    </div>
    <div class="al-kpi" style="border-left-color:#7c3aed;">
        <div class="al-kpi-icon" style="color:#7c3aed;"><i class="bi bi-pie-chart"></i></div>
        <div class="al-kpi-val">{{ $stats['collection_rate'] }}%</div>
        <div class="al-kpi-label">{{ __('reports.kpi.collection_rate') }}</div>
    </div>
</div>

{{-- Tab Navigation --}}
<div class="al-card" style="margin-bottom:1rem;">
    <div class="al-tabs">
        <span class="al-tab-btn active" onclick="showTab('payments', this)"><i class="bi bi-credit-card me-1"></i>{{ __('reports.tabs.payments') }}</span>
        <span class="al-tab-btn" onclick="showTab('bills', this)"><i class="bi bi-receipt me-1"></i>{{ __('reports.tabs.bills') }}</span>
        <span class="al-tab-btn" onclick="showTab('trends', this)"><i class="bi bi-graph-up me-1"></i>{{ __('reports.tabs.trends') }}</span>
        <span class="al-tab-btn" onclick="showTab('financial', this)"><i class="bi bi-file-bar-graph me-1"></i>{{ __('Financial Statements') }}</span>
    </div>
</div>

{{-- Tab Content --}}
<div class="tab-content">

    {{-- PAYMENTS TAB --}}
    <div id="payments-tab" class="report-section active">
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="al-card">
                    <div class="al-card-header">
                        <span class="al-card-title">{{ __('reports.sections.payment_list') }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="al-table">
                            <thead>
                                <tr>
                                    <th>{{ __('reports.table.customer') }}</th>
                                    <th>{{ __('reports.table.amount') }}</th>
                                    <th>{{ __('reports.table.channel') }}</th>
                                    <th>{{ __('reports.table.paid_at') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $payment)
                                    <tr>
                                        <td>{{ $payment->customer->name ?? 'N/A' }}</td>
                                        <td style="font-weight:600;">@formatCurrency($payment->amount_paid)</td>
                                        <td><span class="badge bg-secondary">{{ $payment->channel?->value ?? (string) $payment->channel }}</span></td>
                                        <td style="color:#94a3b8;font-size:0.82rem;">{{ optional($payment->paid_at)->format('Y-m-d H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" style="text-align:center;padding:2rem;color:#94a3b8;">{{ __('reports.no_data') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($payments->hasPages())
                        <div style="padding:0.75rem 1rem;border-top:1px solid #f1f5f9;">{{ $payments->links() }}</div>
                    @endif
                </div>
            </div>
            <div class="col-lg-4">
                <div class="al-card">
                    <div class="al-card-header">
                        <span class="al-card-title">{{ __('reports.sections.channels') }}</span>
                    </div>
                    <div style="padding:1rem 1.25rem;">
                        <div style="height:200px;position:relative;">
                            <canvas id="channelChart"></canvas>
                        </div>
                        <div style="margin-top:1rem;">
                            @foreach($channelBreakdown as $channel => $data)
                                <div style="display:flex;justify-content:space-between;padding:0.5rem 0;border-bottom:1px solid #f1f5f9;font-size:0.85rem;">
                                    <span style="text-transform:capitalize;color:#374151;">{{ __('reports.channels.' . $channel) }}</span>
                                    <span style="font-weight:600;">@formatCurrency($data['amount'])</span>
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
            <div class="col-md-6">
                <div class="al-card">
                    <div class="al-card-header"><span class="al-card-title">{{ __('reports.sections.bill_status') }}</span></div>
                    <div style="padding:1.25rem;">
                        <div class="row text-center g-3">
                            <div class="col-6">
                                <div class="h4 mb-1" style="color:#16a34a;">{{ $stats['bills_paid'] }}</div>
                                <div class="small text-muted">{{ __('bills.status.paid') }}</div>
                                <div class="small" style="color:#64748b;">@formatCurrency($stats['paid_amount'])</div>
                            </div>
                            <div class="col-6">
                                <div class="h4 mb-1" style="color:#d97706;">{{ $stats['bills_pending'] }}</div>
                                <div class="small text-muted">{{ __('bills.status.pending') }}</div>
                                <div class="small" style="color:#64748b;">@formatCurrency($stats['pending_amount'])</div>
                            </div>
                            <div class="col-6">
                                <div class="h4 mb-1" style="color:#dc2626;">{{ $stats['bills_overdue'] }}</div>
                                <div class="small text-muted">{{ __('bills.status.overdue') }}</div>
                                <div class="small" style="color:#64748b;">@formatCurrency($stats['overdue_amount'])</div>
                            </div>
                            <div class="col-6">
                                <div class="h4 mb-1" style="color:#94a3b8;">{{ $stats['bills_cancelled'] }}</div>
                                <div class="small text-muted">{{ __('bills.status.cancelled') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="al-card">
                    <div class="al-card-header"><span class="al-card-title">{{ __('reports.sections.aging') }}</span></div>
                    <div style="padding:1.25rem;">
                        @php $totalAging = $aging['current'] + $aging['1_15'] + $aging['16_30'] + $aging['over_30']; @endphp
                        <div style="display:flex;height:8px;border-radius:4px;overflow:hidden;margin-bottom:1rem;background:#f1f5f9;">
                            @if($totalAging > 0)
                                <div style="background:#16a34a;width:{{ ($aging['current']/$totalAging)*100 }}%"></div>
                                <div style="background:#4a90d9;width:{{ ($aging['1_15']/$totalAging)*100 }}%"></div>
                                <div style="background:#d97706;width:{{ ($aging['16_30']/$totalAging)*100 }}%"></div>
                                <div style="background:#dc2626;width:{{ ($aging['over_30']/$totalAging)*100 }}%"></div>
                            @endif
                        </div>
                        <div class="row g-2" style="font-size:0.8rem;">
                            <div class="col-3 text-center">
                                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:0.5rem;">
                                    <div style="font-weight:700;color:#16a34a;font-size:1rem;">{{ $aging['current'] }}</div>
                                    <div style="color:#64748b;">Current</div>
                                </div>
                            </div>
                            <div class="col-3 text-center">
                                <div style="background:#dbeafe;border:1px solid #93c5fd;border-radius:6px;padding:0.5rem;">
                                    <div style="font-weight:700;color:#1a63a3;font-size:1rem;">{{ $aging['1_15'] }}</div>
                                    <div style="color:#64748b;">1–15d</div>
                                </div>
                            </div>
                            <div class="col-3 text-center">
                                <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:0.5rem;">
                                    <div style="font-weight:700;color:#d97706;font-size:1rem;">{{ $aging['16_30'] }}</div>
                                    <div style="color:#64748b;">16–30d</div>
                                </div>
                            </div>
                            <div class="col-3 text-center">
                                <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:0.5rem;">
                                    <div style="font-weight:700;color:#dc2626;font-size:1rem;">{{ $aging['over_30'] }}</div>
                                    <div style="color:#64748b;">30d+</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="al-card">
                    <div class="al-card-header"><span class="al-card-title">{{ __('reports.sections.ledger') }}</span></div>
                    <div class="table-responsive">
                        <table class="al-table">
                            <thead>
                                <tr>
                                    <th>{{ __('reports.ledger.account') }}</th>
                                    <th style="text-align:right;">{{ __('reports.ledger.debit') }}</th>
                                    <th style="text-align:right;">{{ __('reports.ledger.credit') }}</th>
                                    <th style="text-align:right;">{{ __('reports.ledger.net') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ledgerSummary as $row)
                                    <tr>
                                        <td>{{ $row->account }}</td>
                                        <td style="text-align:right;">@formatCurrency($row->debit_total)</td>
                                        <td style="text-align:right;">@formatCurrency($row->credit_total)</td>
                                        <td style="text-align:right;font-weight:600;color:{{ $row->net >= 0 ? '#16a34a' : '#dc2626' }};">@formatCurrency($row->net)</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" style="text-align:center;padding:2rem;color:#94a3b8;">{{ __('reports.no_data') }}</td></tr>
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
            <div class="col-12">
                <div class="al-card">
                    <div class="al-card-header">
                        <span class="al-card-title">{{ __('reports.sections.revenue_trend') }}</span>
                        <select id="trendPeriod" class="form-select form-select-sm" style="width:auto;font-size:0.82rem;border:1px solid #e2e8f0;border-radius:6px;">
                            <option value="7">{{ __('reports.trend_period.7_days') }}</option>
                            <option value="30">{{ __('reports.trend_period.1_month') }}</option>
                            <option value="90">{{ __('reports.trend_period.3_months') }}</option>
                            <option value="180">{{ __('reports.trend_period.6_months') }}</option>
                            <option value="365" selected>{{ __('reports.trend_period.1_year') }}</option>
                        </select>
                    </div>
                    <div style="padding:1rem 1.25rem;">
                        <div style="height:250px;position:relative;">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="al-card">
                    <div class="al-card-header"><span class="al-card-title">{{ __('reports.sections.comparison') }}</span></div>
                    <div style="padding:1.25rem;">
                        <div style="display:flex;">
                            <div style="flex:1;text-align:center;border-right:1px solid #f1f5f9;padding:0.5rem;">
                                <div style="font-size:0.72rem;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">{{ __('reports.period_comparison.current') }}</div>
                                <div style="font-size:1.15rem;font-weight:700;color:#1e293b;margin-top:0.3rem;">@formatCurrency($periodComparisons['current_month_collections'])</div>
                            </div>
                            <div style="flex:1;text-align:center;border-right:1px solid #f1f5f9;padding:0.5rem;">
                                <div style="font-size:0.72rem;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">{{ __('reports.period_comparison.last_month') }}</div>
                                <div style="font-size:1.15rem;font-weight:700;color:#1e293b;margin-top:0.3rem;">@formatCurrency($periodComparisons['last_month_collections'])</div>
                                <div style="font-size:0.78rem;font-weight:600;color:{{ $periodComparisons['vs_last_month_percent'] > 0 ? '#16a34a' : '#dc2626' }};">{{ $periodComparisons['vs_last_month_percent'] }}%</div>
                            </div>
                            <div style="flex:1;text-align:center;padding:0.5rem;">
                                <div style="font-size:0.72rem;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">{{ __('reports.period_comparison.last_year') }}</div>
                                <div style="font-size:1.15rem;font-weight:700;color:#1e293b;margin-top:0.3rem;">@formatCurrency($periodComparisons['last_year_month_collections'])</div>
                                <div style="font-size:0.78rem;font-weight:600;color:{{ $periodComparisons['vs_last_year_percent'] > 0 ? '#16a34a' : '#dc2626' }};">{{ $periodComparisons['vs_last_year_percent'] }}%</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="al-card">
                    <div class="al-card-header"><span class="al-card-title">{{ __('reports.sections.top_customers') }}</span></div>
                    <div>
                        @forelse($topCustomers as $index => $customer)
                            <div style="display:flex;align-items:center;gap:0.75rem;padding:0.65rem 1.25rem;border-bottom:1px solid #f1f5f9;">
                                <span style="width:22px;height:22px;border-radius:5px;background:{{ $index < 3 ? '#eff6ff' : '#f8fafc' }};color:{{ $index < 3 ? '#0f4c81' : '#94a3b8' }};display:flex;align-items:center;justify-content:center;font-size:0.72rem;font-weight:700;flex-shrink:0;">{{ $index + 1 }}</span>
                                <div style="flex:1;">
                                    <div style="font-size:0.875rem;font-weight:600;color:#1e293b;">{{ $customer['customer']['name'] ?? 'N/A' }}</div>
                                    <div style="font-size:0.75rem;color:#94a3b8;">{{ $customer['payment_count'] }} {{ __('reports.payments') }}</div>
                                </div>
                                <span style="font-size:0.875rem;font-weight:600;color:#0f4c81;">@formatCurrency($customer['total_paid'])</span>
                            </div>
                        @empty
                            <div style="text-align:center;padding:2rem;color:#94a3b8;font-size:0.85rem;">{{ __('reports.no_data') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- FINANCIAL STATEMENTS TAB --}}
    <div id="financial-tab" class="report-section">
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="al-fs-card">
                    <div class="al-fs-icon" style="background:#eff6ff;color:#2563eb;"><i class="bi bi-balance-scale"></i></div>
                    <div class="al-fs-title">{{ __('Trial Balance') }}</div>
                    <div class="al-fs-desc">{{ __('Lists all accounts with debit and credit balances for a specific period.') }}</div>
                    <a href="{{ route('financial-statements.index') }}?tab=trial-balance" class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-calculator me-1"></i>{{ __('Generate') }}</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="al-fs-card">
                    <div class="al-fs-icon" style="background:#f0fdf4;color:#16a34a;"><i class="bi bi-cash-coin"></i></div>
                    <div class="al-fs-title">{{ __('Income Statement') }}</div>
                    <div class="al-fs-desc">{{ __('Profit and loss statement showing revenues, expenses, and net income.') }}</div>
                    <a href="{{ route('financial-statements.index') }}?tab=income-statement" class="btn btn-outline-success btn-sm w-100"><i class="bi bi-graph-up me-1"></i>{{ __('Generate') }}</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="al-fs-card">
                    <div class="al-fs-icon" style="background:#fdf4ff;color:#7c3aed;"><i class="bi bi-building"></i></div>
                    <div class="al-fs-title">{{ __('Balance Sheet') }}</div>
                    <div class="al-fs-desc">{{ __('Financial position showing assets, liabilities, and equity.') }}</div>
                    <a href="{{ route('financial-statements.index') }}?tab=balance-sheet" class="btn btn-sm w-100" style="border:1px solid #7c3aed;color:#7c3aed;"><i class="bi bi-table me-1"></i>{{ __('Generate') }}</a>
                </div>
            </div>
        </div>
        <div class="al-card">
            <div class="al-card-header">
                <span class="al-card-title"><i class="bi bi-journal-text me-1"></i>{{ __('Journal Entries') }}</span>
                <div class="d-flex gap-2">
                    <a href="{{ route('journal-entries.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-list me-1"></i>{{ __('View Entries') }}</a>
                    <a href="{{ route('journal-entries.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Record New') }}</a>
                </div>
            </div>
            <div style="padding:1rem 1.25rem;color:#64748b;font-size:0.85rem;">{{ __('Record and manage double-entry journal transactions with automatic debit/credit balancing.') }}</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    const gridColor = 'rgba(226,232,240,0.6)';
    const baseFont = { family: 'inherit', size: 11 };
    Chart.defaults.color = '#94a3b8';
    Chart.defaults.font = baseFont;

    let revenueChartInitialized = false;
    let channelChartInitialized = false;
    let revenueChartInstance = null;
    let channelChartInstance = null;

    function showTab(tabId, el) {
        document.querySelectorAll('.report-section').forEach(s => s.classList.remove('active'));
        document.getElementById(tabId + '-tab').classList.add('active');
        document.querySelectorAll('.al-tab-btn').forEach(b => b.classList.remove('active'));
        el.classList.add('active');
        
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
    
    // Initialize Revenue Chart immediately if Trends is default
    if (document.getElementById('trends-tab').classList.contains('active')) {
        initRevenueChart({
            labels: {!! json_encode($revenueChartData['labels']) !!},
            collections: {!! json_encode($revenueChartData['collections']) !!},
            outstanding: {!! json_encode($revenueChartData['outstanding']) !!}
        });
        revenueChartInitialized = true;
    }
    
    function initChannelChart() {
        if (channelChartInstance) return;
        const channelCtx = document.getElementById('channelChart').getContext('2d');
        channelChartInstance = new Chart(channelCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode(array_map(fn($c) => __("reports.channels.$c"), array_keys($channelBreakdown))) !!},
                datasets: [{
                    data: {!! json_encode(array_map(fn($d) => $d['amount'], $channelBreakdown)) !!},
                    backgroundColor: ['#0f4c81', '#059669'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, padding: 14, font: baseFont } }
                }
            }
        });
    }
    
    // Initialize Channel Chart immediately if Payments is default (it's the default tab)
    if (document.getElementById('payments-tab').classList.contains('active')) {
        initChannelChart();
        channelChartInitialized = true;
    }
    
    // Trend Period Dropdown Handler
    function initRevenueChart(data) {
        if (revenueChartInstance) revenueChartInstance.destroy();
        const ctx = document.getElementById('revenueChart').getContext('2d');
        revenueChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: '{{ __("reports.charts.collections") }}',
                        data: data.collections,
                        backgroundColor: '#0f4c81',
                        borderRadius: 4,
                        borderSkipped: false
                    },
                    {
                        label: '{{ __("reports.charts.outstanding") }}',
                        data: data.outstanding,
                        backgroundColor: '#d97706',
                        borderRadius: 4,
                        borderSkipped: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, padding: 14, font: baseFont } }
                },
                scales: {
                    x: { grid: { color: gridColor }, ticks: { font: baseFont } },
                    y: {
                        grid: { color: gridColor },
                        ticks: {
                            font: baseFont,
                            callback: v => '{{ $currency_symbol ?? "ETB" }} ' + v.toLocaleString()
                        }
                    }
                }
            }
        });
    }
    
    document.getElementById('trendPeriod').addEventListener('change', function() {
        const days = this.value;
        window.http.get(`{{ route('reports.trend-data') }}?days=${days}`)
            .then(response => response.json())
            .then(data => {
                initRevenueChart(data);
            });
    });
</script>
@endsection
