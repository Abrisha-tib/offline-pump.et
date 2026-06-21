@extends('layouts.app')

@section('title', __('bills.details.title'))
@section('page-title', __('bills.details.title'))

@section('actions')
    <a href="{{ route('bills.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('app.actions.back') }}</a>
    @can('edit_bills')
    @if($bill->status->value !== 'voided')
    <a href="{{ route('bills.edit', $bill) }}" class="btn btn-primary btn-sm">{{ __('bills.details.edit') }}</a>
    @endif
    @endcan
@endsection

@section('content')
<style>
    .bl-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .bl-meta { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .bl-meta-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-bottom:0.2rem; }
    .bl-meta-value { font-size:0.925rem; font-weight:500; color:#1e293b; }
    .bl-meta-value a { color:#0f4c81; text-decoration:none; }
    .bl-meta-value a:hover { text-decoration:underline; }
    .bl-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.75rem; font-weight:600; }
    .bl-badge-paid { background:#f0fdf4; color:#15803d; }
    .bl-badge-pending { background:#fffbeb; color:#d97706; }
    .bl-badge-overdue { background:#fee2e2; color:#b91c1c; }
    .bl-badge-cancelled { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .bl-badge-voided { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .bl-section-header { display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1.5rem; border-bottom:1px solid #f1f5f9; background:#f8fafc; }
    .bl-section-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#64748b; }
    .bl-table { width:100%; border-collapse:collapse; }
    .bl-table thead tr { background:#f8fafc; }
    .bl-table thead th { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; padding:0.65rem 1rem; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
    .bl-table tbody td { padding:0.65rem 1rem; font-size:0.875rem; border-bottom:1px solid #f1f5f9; color:#374151; }
    .bl-table tbody tr:last-child td { border-bottom:none; }
    .bl-table tbody tr:hover td { background:#fafbff; }
    .bl-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .bl-info-bar { display:flex; align-items:flex-start; gap:0.6rem; background:#eff6ff; border:1px solid #dbeafe; border-radius:8px; padding:0.65rem 1rem; font-size:0.85rem; color:#1d4ed8; margin:1.25rem 1.5rem 0; }
    @media (max-width:767px) {
        .bl-meta { padding:1rem; }
        .bl-meta-label { font-size:0.65rem; margin-bottom:0.1rem; }
        .bl-meta-value { font-size:0.875rem; }
        .bl-section-header { padding:0.6rem 1rem; }
        .bl-footer { padding:0.75rem 1rem; }
        .bl-info-bar { margin:1rem; }
        .bl-table tbody td { padding:0.5rem 0.75rem; }
        .bl-table thead th { padding:0.5rem 0.75rem; }
    }
</style>

@php
    $customerType = $bill->customer->customer_type ?? 'personnel';
    $biller = \App\Support\Tenant::get();
    $billerSetting = \App\Models\BillerSetting::where('tenant_id', $biller->id)->first();
    $meterRentPerInch = match($customerType) {
        'company'    => (float) ($billerSetting->meter_rent_per_inch_company ?? 0),
        'government' => (float) ($billerSetting->meter_rent_per_inch_government ?? 0),
        'industry'   => (float) ($billerSetting->meter_rent_per_inch_industry ?? 0),
        default      => (float) ($billerSetting->meter_rent_per_inch_personnel ?? 0),
    };
    $meterInch = (float) ($bill->customer->meter_inch ?? 0);
    $meterRent = round($meterRentPerInch * $meterInch, 2);
    $consumptionCharge = $bill->amount - $meterRent;
@endphp

<div class="row justify-content-center">
    <div class="col-12 col-xl-9">
        <div class="bl-card">

            <!-- Meta -->
            <div class="bl-meta">
                <div class="row g-2 g-md-3">
                    <div class="col-12 col-md-4">
                        <div class="bl-meta-label">{{ __('bills.details.customer') }}</div>
                        <div class="bl-meta-value"><a href="{{ route('customers.show', $bill->customer) }}">{{ $bill->customer->name ?? '' }}</a></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="bl-meta-label">{{ __('bills.details.billing_month') }}</div>
                        <div class="bl-meta-value">{{ optional($bill->billing_month)->format('Y-m') }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="bl-meta-label">{{ __('bills.details.due_date') }}</div>
                        <div class="bl-meta-value">{{ optional($bill->due_date)->toDateString() }}</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="bl-meta-label">{{ __('bills.details.status') }}</div>
                        <div class="bl-meta-value">
                            @if($bill->status->value === 'paid')
                                <span class="bl-badge bl-badge-paid">{{ __('bills.status.' . $bill->status->value) }}</span>
                            @elseif($bill->status->value === 'overdue')
                                <span class="bl-badge bl-badge-overdue">{{ __('bills.status.' . $bill->status->value) }}</span>
                            @elseif($bill->status->value === 'voided')
                                <span class="bl-badge bl-badge-voided">{{ __('bills.status.' . $bill->status->value) }}</span>
                            @elseif($bill->status->value === 'cancelled')
                                <span class="bl-badge bl-badge-cancelled">{{ __('bills.status.' . $bill->status->value) }}</span>
                            @else
                                <span class="bl-badge bl-badge-pending">{{ __('bills.status.' . $bill->status->value) }}</span>
                            @endif
                        </div>
                    </div>
                    @if($bill->meterReading)
                    <div class="col-6 col-md-3">
                        <div class="bl-meta-label">{{ __('bills.details.consumption_charge') }}</div>
                        <div class="bl-meta-value">{{ number_format($consumptionCharge, 2) }} ETB</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="bl-meta-label">{{ __('bills.details.meter_rent') }}</div>
                        <div class="bl-meta-value">{{ number_format($meterRent, 2) }} ETB</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="bl-meta-label">{{ __('bills.details.penalty') }}</div>
                        <div class="bl-meta-value">{{ number_format($bill->penalty_amount, 2) }} ETB</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="bl-meta-label">{{ __('bills.details.total') }}</div>
                        <div class="bl-meta-value" style="font-size:1.1rem;font-weight:700;">{{ number_format($bill->total_amount, 2) }} ETB</div>
                    </div>
                    @else
                    <div class="col-6 col-md-4">
                        <div class="bl-meta-label">{{ __('bills.details.amount') }}</div>
                        <div class="bl-meta-value">{{ number_format($bill->amount, 2) }} ETB</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="bl-meta-label">{{ __('bills.details.penalty') }}</div>
                        <div class="bl-meta-value">{{ number_format($bill->penalty_amount, 2) }} ETB</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="bl-meta-label">{{ __('bills.details.total') }}</div>
                        <div class="bl-meta-value" style="font-size:1.1rem;font-weight:700;">{{ number_format($bill->total_amount, 2) }} ETB</div>
                    </div>
                    @endif
                </div>
            </div>

            @if($bill->meterReading)
            <div class="bl-info-bar">
                <i class="bi bi-speedometer mt-1"></i>
                <div>
                    <strong>{{ __('bills.details.meter_reading_info') }}</strong>
                    <div style="font-size:0.78rem;margin-top:0.15rem;">
                        {{ __('bills.details.reading_id') }}: #{{ $bill->meterReading->id }} |
                        {{ __('meter_readings.table.previous_reading') }}: {{ number_format($bill->meterReading->previous_reading, 2) }} m³ |
                        {{ __('meter_readings.table.current_reading') }}: {{ number_format($bill->meterReading->current_reading, 2) }} m³ |
                        {{ __('meter_readings.table.consumption') }}: {{ number_format($bill->meterReading->consumption, 2) }} m³
                    </div>
                </div>
            </div>
            <div style="padding:1.25rem 1.5rem 0;">
                <div class="bl-meta-label">{{ __('bills.details.generated_from') }}</div>
                <div class="bl-meta-value">{{ __('bills.details.generated_from_reading', [
                    'id' => $bill->meterReading->id,
                    'consumption' => number_format($bill->meterReading->consumption, 2),
                    'consumption_amount' => number_format($consumptionCharge, 2),
                    'meter_rent' => number_format($meterRent, 2),
                ]) }}</div>
            </div>
            @endif

            @if($bill->notes)
            <div style="padding:1.25rem 1.5rem 0;">
                <div class="bl-meta-label">{{ __('bills.details.notes') }}</div>
                <div class="bl-meta-value">{{ $bill->notes }}</div>
            </div>
            @endif

            @if($bill->status->value === 'voided')
            <!-- Void Metadata Section -->
            <div class="bl-section-header" style="margin-top:1.25rem;">
                <span class="bl-section-label"><i class="bi bi-file-earmark-x me-1"></i>{{ __('bills.details.void_info') }}</span>
            </div>
            <div class="table-responsive">
                <table class="bl-table">
                    <thead>
                        <tr>
                            <th>{{ __('bills.fields.voided_by') }}</th>
                            <th>{{ __('bills.fields.voided_at') }}</th>
                            <th>{{ __('bills.details.void_reason') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-weight:600;">{{ $bill->voidedBy?->name ?? '-' }}</td>
                            <td style="color:#94a3b8;font-size:0.82rem;">{{ optional($bill->voided_at)?->format('M d, Y H:i') ?? '-' }}</td>
                            <td style="color:#64748b;">{{ $bill->void_reason ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @else
            <!-- Payments Section -->
            <div class="bl-section-header" style="margin-top:1.25rem;">
                <span class="bl-section-label"><i class="bi bi-credit-card me-1"></i>{{ __('bills.details.payments') }}</span>
            </div>
            <div class="table-responsive">
                <table class="bl-table">
                    <thead>
                        <tr>
                            <th>{{ __('bills.details.receipt') }}</th>
                            <th>{{ __('bills.details.amount') }}</th>
                            <th>{{ __('bills.table.status') }}</th>
                            <th>{{ __('bills.details.paid_at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bill->payments as $payment)
                        <tr>
                            <td style="font-family:monospace;font-size:0.8rem;color:#64748b;">{{ $payment->receipt_number ?? '—' }}</td>
                            <td style="font-weight:600;">{{ number_format($payment->amount_paid, 2) }}</td>
                            <td>
                                @if($payment->status === 'success')
                                    <span class="bl-badge bl-badge-paid">{{ $payment->status }}</span>
                                @else
                                    <span class="bl-badge bl-badge-pending">{{ $payment->status }}</span>
                                @endif
                            </td>
                            <td style="color:#94a3b8;font-size:0.82rem;">{{ optional($payment->paid_at)->format('Y-m-d H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" style="text-align:center;padding:2rem;color:#94a3b8;">{{ __('bills.details.no_payments') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endif

        </div>
    </div>
</div>
@endsection
