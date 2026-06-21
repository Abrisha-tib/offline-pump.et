@extends('layouts.app')

@section('title', __('misc_charges.actions.add'))
@section('page-title', __('misc_charges.actions.add'))

@section('actions')
    <a href="{{ route('misc-charges.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.back') }}</a>
@endsection

@section('content')
<style>
    .al-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; margin-bottom:1.25rem; }
    .al-topbar { display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1.25rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:0.5rem; }
    .al-topbar-title { font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; }
    .al-form { padding:1.25rem; }
    .al-form-group { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .al-form-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .al-form-label .req { color:#dc2626; margin-left:0.15rem; }
    .al-form .form-control,
    .al-form .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; }
    .al-form .form-control:focus,
    .al-form .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    .al-form .input-group-text { background:#f8fafc; border:1px solid #e2e8f0; border-left:none; color:#64748b; font-size:0.85rem; }
    .al-form .form-text { font-size:0.78rem; color:#94a3b8; margin-top:0.2rem; }
    .al-form-actions { display:flex; gap:0.4rem; padding-top:0.5rem; flex-wrap:wrap; }
    .al-form-actions .btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; }
    .cs-dropdown { position:relative; }
    .cs-dropdown .dropdown-menu { width:100%; max-height:260px; overflow-y:auto; border-radius:8px; box-shadow:0 8px 24px rgba(0,0,0,0.14); border:1px solid #e2e8f0; }
    .cs-dropdown .dropdown-item { padding:0.5rem 0.75rem; font-size:0.85rem; }
    .cs-dropdown .dropdown-item:hover { background:#eff6ff; }
    .cs-dropdown .dropdown-item .fw-semibold { font-size:0.88rem; }
    .cs-dropdown .dropdown-item small { font-size:0.75rem; }
    @media (max-width:576px) {
        .al-form { padding:1rem; }
        .al-form-actions { width:100%; }
        .al-form-actions .btn { flex:1; }
    }
</style>

@if($errors->any())
<div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;margin-bottom:1rem;">
    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
    <ul class="mb-0 ps-3" style="flex:1;">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="al-card">
            <div class="al-topbar">
                <span class="al-topbar-title"><i class="bi bi-cash-coin me-1"></i>{{ __('misc_charges.actions.add') }}</span>
            </div>
            <div class="al-form">
                <form id="miscChargeForm" method="POST" action="{{ route('misc-charges.store') }}">
                    @csrf

                    <div class="al-form-group">
                        <label class="al-form-label">{{ __('misc_charges.form.customer') }}<span class="req">*</span></label>
                        <div class="cs-dropdown">
                            <input type="text" class="form-control" id="chargeCustomerSearch"
                                   placeholder="{{ __('bills.form.search_customer_placeholder') }}"
                                   value="{{ old('customer_name') }}" autocomplete="off">
                            <input type="hidden" name="customer_id" id="chargeCustomerId" value="{{ old('customer_id') }}" required>
                            <ul class="dropdown-menu w-100" id="chargeCustomerDropdown"></ul>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                        <div class="al-form-group">
                            <label class="al-form-label">{{ __('misc_charges.form.type') }}<span class="req">*</span></label>
                            <select name="charge_type" class="form-select" required>
                                <option value="">{{ __('misc_charges.form.select_type') }}</option>
                                @foreach($chargeTypes as $type)
                                    <option value="{{ $type->value }}" {{ old('charge_type') === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="al-form-group">
                            <label class="al-form-label">{{ __('misc_charges.form.amount') }}<span class="req">*</span></label>
                            <div class="input-group">
                                <input type="number" name="amount" class="form-control" step="0.01" min="0.01"
                                       value="{{ old('amount') }}" required placeholder="0.00">
                                <span class="input-group-text">ETB</span>
                            </div>
                        </div>
                    </div>

                    <div class="al-form-group">
                        <label class="al-form-label">{{ __('misc_charges.form.description') }}</label>
                        <input type="text" name="description" class="form-control"
                               value="{{ old('description') }}"
                               placeholder="{{ __('misc_charges.form.description_placeholder') }}"
                               maxlength="255">
                        <div class="form-text">{{ __('misc_charges.form.description_help') }}</div>
                    </div>

                    <div class="al-form-actions">
                        <a href="{{ route('misc-charges.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg me-1"></i>{{ __('app.actions.cancel') }}
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i>{{ __('misc_charges.actions.create') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const customers = {!! $customersJson !!};
    const search    = document.getElementById('chargeCustomerSearch');
    const hidden    = document.getElementById('chargeCustomerId');
    const dropdown  = document.getElementById('chargeCustomerDropdown');

    function render(items) {
        if (!items.length) {
            dropdown.innerHTML = '<li class="dropdown-item text-muted small">{{ __('bills.form.no_customers_found') }}</li>';
            dropdown.classList.add('show');
            return;
        }
        dropdown.innerHTML = items.slice(0, 30).map(c => `
            <li><a class="dropdown-item" href="#" data-id="${c.id}" data-name="${c.name}">
                <div class="fw-semibold">${c.name}</div>
                <small class="text-muted">Ref: ${c.reference} · Meter: ${c.meter}</small>
            </a></li>`).join('');
        dropdown.querySelectorAll('a').forEach(a => {
            a.addEventListener('click', e => {
                e.preventDefault();
                hidden.value = a.dataset.id;
                search.value = a.dataset.name;
                dropdown.classList.remove('show');
            });
        });
        dropdown.classList.add('show');
    }

    search?.addEventListener('focus', () => { render(customers); });
    search?.addEventListener('input', () => {
        const q = search.value.toLowerCase();
        render(q ? customers.filter(c =>
            c.name.toLowerCase().includes(q) ||
            c.reference.toLowerCase().includes(q) ||
            c.meter.toLowerCase().includes(q)
        ) : customers);
    });
    document.addEventListener('click', e => {
        if (search && !search.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove('show');
        }
    });

    @if(old('customer_id'))
    document.addEventListener('turbo:load', () => {
        const pre = customers.find(c => String(c.id) === '{{ old('customer_id') }}');
        if (pre && search) search.value = pre.name;
    });
    @endif

    // Enterprise-grade form submission
    const miscChargeForm = document.getElementById('miscChargeForm');
    if (miscChargeForm) {
        window.formHandler.initAjax(miscChargeForm, {
            debounceMs: 500,
            loadingText: 'Creating misc charge...',
            successMessage: 'Misc charge created successfully'
        });
    }
})();
</script>
@endsection
