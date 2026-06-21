@extends('layouts.app')

@section('title', __('meter_readings.show.title'))
@section('page-title', __('meter_readings.show.title'))

@section('actions')
    <a href="{{ route('meter-readings.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('app.actions.back') }}</a>
@endsection

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('meter-readings.index') }}">{{ __('app.nav.meter_readings') }}</a>
    <span class="separator">/</span>
    <span class="active">#{{ $reading->id }}</span>
</div>
@endsection

@section('content')
<style>
    .mr-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .mr-meta { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .mr-meta-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-bottom:0.2rem; }
    .mr-meta-value { font-size:0.925rem; font-weight:500; color:#1e293b; }
    .mr-meta-value a { color:#0f4c81; text-decoration:none; }
    .mr-meta-value a:hover { text-decoration:underline; }
    .mr-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.75rem; font-weight:600; }
    .mr-badge-pending { background:#fffbeb; color:#d97706; }
    .mr-badge-flagged { background:#fee2e2; color:#b91c1c; }
    .mr-badge-approved { background:#eff6ff; color:#1d4ed8; }
    .mr-badge-billed { background:#f0fdf4; color:#15803d; }
    .mr-section-header { display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1.5rem; border-bottom:1px solid #f1f5f9; background:#f8fafc; }
    .mr-section-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#64748b; }
    .mr-section-body { padding:1.25rem 1.5rem; }
    .mr-table { width:100%; border-collapse:collapse; }
    .mr-table thead tr { background:#f8fafc; }
    .mr-table thead th { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; padding:0.65rem 1rem; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
    .mr-table tbody td { padding:0.65rem 1rem; font-size:0.875rem; border-bottom:1px solid #f1f5f9; color:#374151; }
    .mr-table tbody tr:last-child td { border-bottom:none; }
    .mr-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .mr-form-group { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .mr-form-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .mr-form .form-control { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; }
    .mr-form .form-control:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    @media (max-width:767px) {
        .mr-meta { padding:1rem; }
        .mr-meta-label { font-size:0.65rem; margin-bottom:0.1rem; }
        .mr-meta-value { font-size:0.875rem; }
        .mr-section-header { padding:0.65rem 1rem; }
        .mr-section-body { padding:0.75rem 1rem; }
        .mr-footer { padding:0.75rem 1rem; }
        .mr-table tbody td { padding:0.5rem 0.75rem; font-size:0.82rem; }
        .mr-table thead th { padding:0.5rem 0.75rem; font-size:0.65rem; }
    }
</style>

<div class="row justify-content-center">
    <div class="col-12 col-xl-9">
        <div class="mr-card">

            <!-- Meta -->
            <div class="mr-meta">
                <div class="row g-2 g-md-3">
                    <div class="col-12 col-md-6">
                        <div class="mr-meta-label">{{ __('meter_readings.show.customer') }}</div>
                        <div class="mr-meta-value">
                            @if($reading->customer)
                                <a href="{{ route('customers.show', $reading->customer) }}">{{ $reading->customer->name }}</a>
                            @else — @endif
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="mr-meta-label">{{ __('meter_readings.show.meter_no') }}</div>
                        <div class="mr-meta-value">{{ $reading->customer->meter_no ?? '-' }}</div>
                    </div>
                    <div class="col-4 col-md-4">
                        <div class="mr-meta-label"><span class="d-none d-md-inline">{{ __('meter_readings.show.previous_reading') }}</span><span class="d-inline d-md-none">{{ __('meter_readings.table.previous_reading') }}</span></div>
                        <div class="mr-meta-value" style="font-family:monospace;">{{ number_format($reading->previous_reading, 2) }}</div>
                    </div>
                    <div class="col-4 col-md-4">
                        <div class="mr-meta-label"><span class="d-none d-md-inline">{{ __('meter_readings.show.current_reading') }}</span><span class="d-inline d-md-none">{{ __('meter_readings.table.current_reading') }}</span></div>
                        <div class="mr-meta-value" style="font-family:monospace;font-weight:700;">{{ number_format($reading->current_reading, 2) }}</div>
                    </div>
                    <div class="col-4 col-md-4">
                        <div class="mr-meta-label">{{ __('meter_readings.show.consumption') }}</div>
                        <div class="mr-meta-value" style="font-size:1.1rem;font-weight:700;">{{ number_format($reading->consumption, 2) }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="mr-meta-label">{{ __('meter_readings.show.reading_date') }}</div>
                        <div class="mr-meta-value">{{ $reading->reading_date->format('M d, Y') }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="mr-meta-label">{{ __('meter_readings.show.status') }}</div>
                        <div class="mr-meta-value">
                            @if($reading->status === 'pending')
                                <span class="mr-badge mr-badge-pending">{{ __('meter_readings.status.' . $reading->status) }}</span>
                            @elseif($reading->status === 'flagged')
                                <span class="mr-badge mr-badge-flagged">{{ __('meter_readings.status.' . $reading->status) }}</span>
                            @elseif($reading->status === 'approved')
                                <span class="mr-badge mr-badge-approved">{{ __('meter_readings.status.' . $reading->status) }}</span>
                            @else
                                <span class="mr-badge mr-badge-billed">{{ __('meter_readings.status.' . $reading->status) }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="mr-meta-label">{{ __('meter_readings.show.reader') }}</div>
                        <div class="mr-meta-value">{{ $reading->reader->name ?? '-' }}</div>
                    </div>
                    @if($reading->notes)
                    <div class="col-12">
                        <div class="mr-meta-label">{{ __('meter_readings.show.notes') }}</div>
                        <div class="mr-meta-value">{{ $reading->notes }}</div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- History Section -->
            <div class="mr-section-header">
                <span class="mr-section-label"><i class="bi bi-clock-history me-1"></i>{{ __('meter_readings.show.history') }}</span>
            </div>
            <div class="table-responsive">
                <table class="mr-table">
                    <thead>
                        <tr>
                            <th>{{ __('meter_readings.table.reading_date') }}</th>
                            <th>{{ __('meter_readings.table.current_reading') }}</th>
                            <th>{{ __('meter_readings.table.consumption') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($history as $h)
                        <tr>
                            <td style="color:#94a3b8;font-size:0.82rem;">{{ $h->reading_date->format('M d, Y') }}</td>
                            <td style="font-family:monospace;">{{ number_format($h->current_reading, 1) }}</td>
                            <td style="font-weight:600;">{{ number_format($h->consumption, 1) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" style="text-align:center;padding:2rem;color:#94a3b8;"><i class="bi bi-clock-history me-1"></i>{{ __('meter_readings.show.no_previous_readings') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Action Sections -->
            @if($reading->status === 'flagged')
            <div class="mr-section-header mt-3 mt-md-0">
                <span class="mr-section-label"><i class="bi bi-check-circle me-1"></i>{{ __('meter_readings.show.approval_section') }}</span>
            </div>
            <div class="mr-section-body">
                <form method="POST" action="{{ route('meter-readings.approve', $reading) }}">
                    @csrf
                    <div class="mr-form-group">
                        <label class="mr-form-label">{{ __('meter_readings.show.approver_notes') }}</label>
                        <textarea name="approver_notes" class="form-control" rows="2" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm w-100 w-md-auto">{{ __('meter_readings.show.approve_button') }}</button>
                </form>
            </div>
            @endif

            @if($reading->status === 'pending' && !$reading->bill_id)
            <div class="mr-section-header mt-3 mt-md-0">
                <span class="mr-section-label"><i class="bi bi-receipt me-1"></i>{{ __('meter_readings.actions.generate_bill') }}</span>
            </div>
            <div class="mr-section-body">
                <form method="POST" action="{{ route('meter-readings.bill', $reading) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm w-100 w-md-auto">{{ __('meter_readings.actions.generate_bill') }}</button>
                </form>
            </div>
            @endif

            @if($reading->bill_id)
            <div class="mr-section-header mt-3 mt-md-0">
                <span class="mr-section-label"><i class="bi bi-receipt me-1"></i>{{ __('bills.title') }}</span>
            </div>
            <div class="mr-section-body">
                <div class="d-flex flex-column flex-md-row align-items-md-center gap-2">
                    <span>{{ __('meter_readings.status.billed') }}: <a href="{{ route('bills.show', $reading->bill_id) }}">#{{ $reading->bill_id }}</a></span>
                    <form method="POST" action="{{ route('meter-readings.unlink', $reading) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100 w-md-auto">{{ __('meter_readings.actions.unlink') }}</button>
                    </form>
                </div>
            </div>
            @endif

        </div>
    </div>
</div>
@endsection
