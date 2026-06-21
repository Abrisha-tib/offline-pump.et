@extends('layouts.app')

@section('title', __('customers.details.title'))
@section('page-title', __('customers.details.title'))

@section('actions')
    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('customers.details.back') }}</a>
    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-primary btn-sm">{{ __('customers.details.edit') }}</a>
@endsection

@section('content')
<style>
    .cu-detail-wrap { max-width:900px; margin:0 auto; }
    .cu-detail-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .cu-detail-header { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; text-align:center; }
    .cu-detail-title { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-bottom:0.35rem; }
    .cu-detail-name { font-size:1.25rem; font-weight:600; color:#1e293b; }
    .cu-meta-grid { padding:1.25rem 1.5rem; }
    .cu-meta-item { display:flex; flex-direction:column; gap:0.2rem; margin-bottom:0.75rem; }
    .cu-meta-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; margin-bottom:0.1rem; }
    .cu-meta-value { font-size:0.925rem; font-weight:500; color:#1e293b; }
    .cu-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.25rem 0.75rem; border-radius:9999px; font-size:0.75rem; font-weight:600; }
    .cu-badge-active { background:#dcfce7; color:#166534; }
    .cu-badge-inactive { background:#f1f5f9; color:#64748b; }
    .cu-badge-company { background:#dbeafe; color:#1e40af; }
    .cu-badge-individual { background:#f3e8ff; color:#6b21a8; }
    .cu-section { border-top:1px solid #f1f5f9; }
    .cu-section-header { display:flex; align-items:center; gap:0.5rem; padding:0.9rem 1.5rem; background:#f8fafc; border-bottom:1px solid #f1f5f9; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; }
    .cu-section-body { padding:1.25rem 1.5rem; }
    .cu-table { width:100%; border-collapse:collapse; }
    .cu-table th { padding:0.6rem 1rem; font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; background:#f8fafc; border-bottom:1px solid #e2e8f0; white-space:nowrap; }
    .cu-table td { padding:0.65rem 1rem; font-size:0.875rem; border-bottom:1px solid #f1f5f9; color:#374151; }
    .cu-table tr:last-child td { border-bottom:none; }
    .cu-table tr:hover td { background:#fafbff; }
    .cu-btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; border-radius:6px; text-decoration:none; display:inline-flex; align-items:center; gap:0.35rem; cursor:pointer; border:none; }
    .cu-btn-primary { background:#0f4c81; color:#fff; }
    .cu-btn-primary:hover { background:#0d3d6b; }
    .copy-btn { background:none; border:none; padding:0.2rem; cursor:pointer; color:#94a3b8; transition:color 0.15s; display:inline-flex; align-items:center; }
    .copy-btn:hover { color:#0f4c81; }
    .status-toggle { display:inline-flex; align-items:center; gap:0.5rem; border:none; background:none; padding:0; cursor:pointer; font-size:0.875rem; font-weight:500; }
    .toggle-track { display:inline-block; width:36px; height:20px; border-radius:10px; position:relative; transition:background 0.2s; flex-shrink:0; }
    .toggle-thumb { position:absolute; top:3px; width:14px; height:14px; border-radius:50%; background:#fff; transition:left 0.2s; box-shadow:0 1px 3px rgba(0,0,0,0.2); }
    @media (max-width:767px) {
        .cu-meta-grid { padding:1rem; }
        .cu-meta-item { margin-bottom:0.5rem; }
        .cu-meta-label { font-size:0.65rem; margin-bottom:0.05rem; }
        .cu-meta-value { font-size:0.875rem; }
        .cu-detail-header { padding:1rem; }
        .cu-section-header { padding:0.75rem 1rem; }
        .cu-section-body { padding:1rem; }
        .cu-section { overflow-x:auto; }
    }
</style>

<div class="cu-detail-wrap">
    <div class="cu-detail-card">
        <!-- Header -->
        <div class="cu-detail-header">
            <div class="cu-detail-title">{{ __('customers.details.title') }}</div>
            <div class="cu-detail-name">{{ $customer->name }}</div>
        </div>

        <!-- Meta Grid -->
        <div class="cu-meta-grid">
            <div class="row g-2 g-md-3">
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.details.reference') }}</span>
                        <span class="cu-meta-value">{{ $customer->reference_code }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.form.meter_no') }}</span>
                        <span class="cu-meta-value">{{ $customer->meter_no ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.form.meter_inch') }}</span>
                        <span class="cu-meta-value">{{ $customer->meter_inch ? $customer->meter_inch . '"' : '-' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.form.phone') }}</span>
                        <span class="cu-meta-value">{{ $customer->phone ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.form.status') }}</span>
                        <span class="cu-meta-value">
                            @if($customer->status === 'active')
                                <span class="cu-badge cu-badge-active"><i class="bi bi-check-circle"></i>{{ __('customers.status.active') }}</span>
                            @else
                                <span class="cu-badge cu-badge-inactive"><i class="bi bi-x-circle"></i>{{ __('customers.status.inactive') }}</span>
                            @endif
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.form.customer_type') }}</span>
                        <span class="cu-meta-value">
                            @if($customer->customer_type === 'company')
                                <span class="cu-badge cu-badge-company">{{ __('customers.customer_type.company') }}</span>
                            @else
                                <span class="cu-badge cu-badge-individual">{{ __('customers.customer_type.personnel') }}</span>
                            @endif
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.form.kebele') }}</span>
                        <span class="cu-meta-value">{{ $customer->kebele ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.form.address') }}</span>
                        <span class="cu-meta-value">{{ $customer->address ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.details.registered_by') }}</span>
                        <span class="cu-meta-value">{{ $customer->creator ? $customer->creator->name : '-' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="cu-meta-item">
                        <span class="cu-meta-label">{{ __('customers.details.registered_at') }}</span>
                        <span class="cu-meta-value">{{ $customer->created_at->format('M d, Y \a\t h:i A') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- QR Code Section -->
        <div class="cu-section">
            <div class="cu-section-header">
                <i class="bi bi-qr-code"></i>{{ __('customers.qr.title') }}
            </div>
            <div class="cu-section-body">
                <div class="row align-items-center justify-content-center justify-content-md-start g-3">
                    <div class="col-auto">
                        <img src="{{ route('customers.qr', $customer) }}"
                             alt="{{ __('customers.qr.alt', ['name' => $customer->name]) }}"
                             width="140" height="140"
                             id="qrCodeImg"
                             style="image-rendering:pixelated; border:1px solid #e2e8f0; border-radius:8px; padding:0.5rem; background:#fff; display:block; margin:0 auto;">
                    </div>
                    <div class="col-auto col-md" style="min-width:0;">
                        <p class="mb-2 d-none d-md-block" style="font-size:0.875rem; color:#64748b; line-height:1.4;">{{ __('customers.qr.scan_instruction') }}</p>
                        <div class="d-flex flex-column flex-md-row flex-wrap align-items-center align-items-md-start gap-2">
                            <a href="{{ route('customers.qr', $customer) }}"
                               download="customer-{{ $customer->reference_code }}-qr.png"
                               class="cu-btn cu-btn-secondary" style="font-size:0.8rem; padding:0.35rem 0.75rem;">
                                <i class="bi bi-download"></i>{{ __('customers.qr.download') }}
                            </a>
                            <button type="button" class="cu-btn cu-btn-secondary" onclick="printQrCode()" style="font-size:0.8rem; padding:0.35rem 0.75rem;">
                                <i class="bi bi-printer"></i>{{ __('customers.qr.print') }}
                            </button>
                            <button type="button" class="cu-btn cu-btn-warning" data-bs-toggle="modal" data-bs-target="#qrRegenerateModal" style="font-size:0.8rem; padding:0.35rem 0.75rem;">
                                <i class="bi bi-arrow-clockwise"></i>{{ __('customers.qr.regenerate') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<script>
function printQrCode() {
    const img     = document.getElementById('qrCodeImg');
    const name    = @json($customer->name);
    const ref     = @json($customer->reference_code ?? $customer->account_number ?? '');
    const meter   = @json($customer->meter_no ?? '');
    const caption = @json(__('customers.qr.description'));

    const win = window.open('', '_blank', 'width=400,height=500');
    win.document.write(`<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>QR — ${name}</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; background: #fff; }
  .label { text-align: center; padding: 24px; border: 2px dashed #ccc; border-radius: 12px; display: inline-block; }
  .label img { display: block; margin: 0 auto 12px; width: 200px; height: 200px; }
  .label .name { font-size: 1rem; font-weight: 700; margin-bottom: 4px; }
  .label .meta { font-size: 0.78rem; color: #555; margin-bottom: 10px; }
  .label .caption { font-size: 0.8rem; font-weight: 600; color: #666; max-width: 250px; margin: 0 auto; line-height: 1.4; }
  @media print { body { min-height: unset; } }
</style>
</head>
<body>
<div class="label">
  <img src="${img.src}" alt="QR Code">
  <div class="name">${name}</div>
  <div class="meta">${ref ? 'Ref: ' + ref : ''}${ref && meter ? ' · ' : ''}${meter ? 'Meter: ' + meter : ''}</div>
  <div class="caption">${caption}</div>
</div>
<script>window.onload = function(){ window.print(); window.onafterprint = function(){ window.close(); }; };<\/script>
</body>
</html>`);
    win.document.close();
}
</script>

{{-- QR Regenerate Confirmation Modal --}}
<div class="modal fade" id="qrRegenerateModal" tabindex="-1" aria-labelledby="qrRegenerateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="qrRegenerateModalLabel">{{ __('customers.qr.regenerate_modal_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <i class="bi bi-qr-code text-warning" style="font-size: 3rem;"></i>
                </div>
                <p class="fw-semibold mb-1">{{ __('customers.qr.regenerate_confirm') }}</p>
                <p class="text-muted small mb-0">{{ __('customers.qr.regenerate_warning') }}</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('app.actions.cancel') }}</button>
                <form method="POST" action="{{ route('customers.qr.regenerate', $customer) }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-arrow-clockwise me-1"></i>{{ __('customers.qr.regenerate') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

        <!-- Recent Bills Section -->
        <div class="cu-section">
            <div class="cu-section-header">
                <i class="bi bi-receipt"></i>{{ __('customers.details.recent_bills') }}
            </div>
            <div class="table-responsive">
                <table class="cu-table">
                    <thead>
                        <tr>
                            <th>{{ __('bills.table.month') }}</th>
                            <th>{{ __('bills.table.total') }}</th>
                            <th>{{ __('bills.table.status') }}</th>
                            <th>{{ __('bills.table.due') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customer->bills()->latest()->take(10)->get() as $bill)
                            <tr>
                                <td>{{ optional($bill->billing_month)->format('Y-m') }}</td>
                                <td>{{ number_format($bill->total_amount, 2) }}</td>
                                <td>
                                    @if($bill->status === 'paid')
                                        <span class="cu-badge cu-badge-active">{{ __('bills.status.paid') }}</span>
                                    @elseif($bill->status === 'overdue')
                                        <span class="cu-badge" style="background:#fee2e2; color:#b91c1c;">{{ __('bills.status.overdue') }}</span>
                                    @else
                                        <span class="cu-badge" style="background:#fffbeb; color:#d97706;">{{ __('bills.status.pending') }}</span>
                                    @endif
                                </td>
                                <td>{{ optional($bill->due_date)->toDateString() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center; padding:2rem; color:#94a3b8;"><i class="bi bi-receipt me-1"></i>{{ __('customers.details.no_bills') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Miscellaneous Charges Section -->
        <div class="cu-section cu-misc-section">
            <div class="cu-section-header" style="justify-content:space-between;">
                <span><i class="bi bi-cash-coin"></i>{{ __('misc_charges.title') }}</span>
                <button type="button" class="cu-btn cu-btn-primary" style="padding:0.3rem 0.75rem; font-size:0.78rem;" data-bs-toggle="modal" data-bs-target="#addChargeModal">
                    <i class="bi bi-plus-lg"></i>{{ __('misc_charges.actions.add') }}
                </button>
            </div>
            <div class="table-responsive">
                <table class="cu-table cu-misc-table">
                    <thead>
                        <tr>
                            <th class="d-none d-md-table-cell">{{ __('misc_charges.table.code') }}</th>
                            <th class="d-none d-md-table-cell">{{ __('misc_charges.table.type') }}</th>
                            <th class="d-none d-md-table-cell">{{ __('misc_charges.table.description') }}</th>
                            <th class="text-end">{{ __('misc_charges.table.amount') }}</th>
                            <th style="text-align:center;">{{ __('misc_charges.table.status') }}</th>
                            <th class="d-none d-md-table-cell">{{ __('misc_charges.table.date') }}</th>
                            <th style="text-align:center;">{{ __('misc_charges.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customer->miscCharges()->with('payment')->latest()->take(10)->get() as $charge)
                        <tr>
                            <td class="font-monospace small d-none d-md-table-cell">{{ $charge->charge_code }}</td>
                            <td class="d-none d-md-table-cell"><span class="cu-badge" style="background:#f1f5f9; color:#64748b;">{{ $charge->charge_type?->label() }}</span></td>
                            <td class="small text-muted d-none d-md-table-cell">{{ $charge->description ?? '—' }}</td>
                            <td class="text-end fw-semibold">{{ number_format($charge->amount, 2) }}</td>
                            <td style="text-align:center;">
                                @if($charge->status === 'paid')
                                    <span class="cu-badge cu-badge-active">{{ __('misc_charges.status.paid') }}</span>
                                @elseif($charge->status === 'cancelled')
                                    <span class="cu-badge cu-badge-inactive">{{ __('misc_charges.status.cancelled') }}</span>
                                @else
                                    <span class="cu-badge" style="background:#fffbeb; color:#d97706;">{{ __('misc_charges.status.pending') }}</span>
                                @endif
                            </td>
                            <td class="small text-muted d-none d-md-table-cell">{{ $charge->created_at->format('M d, Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('misc-charges.show', $charge) }}" class="cu-action-btn view" title="{{ __('app.actions.view') }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" style="text-align:center; padding:2rem; color:#94a3b8;"><i class="bi bi-cash-coin me-1"></i>{{ __('misc_charges.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

{{-- Add Charge Modal --}}
<div class="modal fade" id="addChargeModal" tabindex="-1" aria-labelledby="addChargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="addChargeModalLabel">
                    <i class="bi bi-cash-coin me-2"></i>{{ __('misc_charges.modal.title') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="miscChargeForm" method="POST" action="{{ route('misc-charges.store') }}">
                @csrf
                <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                <input type="hidden" name="redirect_to_customer" value="1">
                <div class="modal-body">
                    @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('misc_charges.form.type') }} <span class="text-danger">*</span></label>
                        <select name="charge_type" class="form-select" required>
                            <option value="">{{ __('misc_charges.form.select_type') }}</option>
                            @foreach(\App\Enums\ChargeType::cases() as $type)
                                <option value="{{ $type->value }}" {{ old('charge_type') === $type->value ? 'selected' : '' }}>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('misc_charges.form.amount') }} <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01"
                                   value="{{ old('amount') }}" required placeholder="0.00">
                            <span class="input-group-text">ETB</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('misc_charges.form.description') }}</label>
                        <input type="text" name="description" class="form-control"
                               value="{{ old('description') }}"
                               placeholder="{{ __('misc_charges.form.description_placeholder') }}"
                               maxlength="255">
                        <div class="form-text">{{ __('misc_charges.form.description_help') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('app.actions.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>{{ __('misc_charges.actions.create') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Misc charge modal
document.getElementById('miscChargeForm')?.addEventListener('submit', function () {
    this.querySelector('[type=submit]').disabled = true;
});

// Re-open modal on validation error
@if($errors->any())
document.addEventListener('turbo:load', function () {
    var modal = new bootstrap.Modal(document.getElementById('addChargeModal'));
    modal.show();
});
@endif
</script>
<script>
document.addEventListener('turbo:load', function () {
    const ACTIVE_COLOR   = '#198754';
    const INACTIVE_COLOR = '#d1d5db';
    const ACTIVE_LABEL   = '{{ __('customers.status.active') }}';
    const INACTIVE_LABEL = '{{ __('customers.status.inactive') }}';

    document.querySelectorAll('.status-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const isActive = btn.dataset.status === 'active';
            const newActive = !isActive;
            const track = btn.querySelector('.toggle-track');
            const thumb = btn.querySelector('.toggle-thumb');
            const label = btn.querySelector('.toggle-label');

            setToggle(btn, track, thumb, label, newActive);
            btn.disabled = true;

            fetch(btn.dataset.url, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
            })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
            .then(function (data) { btn.dataset.status = data.status; })
            .catch(function () { setToggle(btn, track, thumb, label, isActive); })
            .finally(function () { btn.disabled = false; });
        });
    });

    function setToggle(btn, track, thumb, label, active) {
        track.style.background = active ? ACTIVE_COLOR : INACTIVE_COLOR;
        thumb.style.left       = active ? '19px' : '3px';
        label.textContent      = active ? ACTIVE_LABEL : INACTIVE_LABEL;
        btn.style.color        = active ? ACTIVE_COLOR : '#6b7280';
        btn.dataset.status     = active ? 'active' : 'inactive';
    }
});
</script>
@endpush
