@extends('layouts.app')

@section('title', __('meter_readings.form.create_title'))
@section('page-title', __('meter_readings.form.create_title'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('meter-readings.index') }}">{{ __('app.nav.meter_readings') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('meter_readings.form.create_title') }}</span>
</div>
@endsection

@section('content')
<style>
    .mr-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:visible; }
    .mr-meta { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .mr-meta-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-bottom:0.2rem; }
    .mr-meta-value { font-size:0.925rem; font-weight:500; color:#1e293b; }
    .mr-form { padding:1.25rem 1.5rem; }
    .mr-form-group { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .mr-form-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .mr-form-label .req { color:#dc2626; margin-left:0.15rem; }
    .mr-form .form-control,
    .mr-form .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; background:#fff; }
    .mr-form .form-control:focus,
    .mr-form .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    .mr-search-menu { position:fixed; background:#fff; border:1px solid #e2e8f0; border-radius:8px; box-shadow:0 8px 24px rgba(0,0,0,0.14); max-height:320px; overflow-y:auto; min-width:280px; display:none; z-index:9999; }
    .mr-search-menu.show { display:block; }
    .mr-search-menu .search-item { padding:0.6rem 1rem; border-bottom:1px solid #f1f5f9; cursor:pointer; }
    .mr-search-menu .search-item:last-child { border-bottom:none; }
    .mr-search-menu .search-item:hover { background:#f8fafc; }
    .mr-search-menu .fw-semibold { color:#1e293b; font-weight:600; font-size:0.875rem; }
    .mr-search-menu small { color:#64748b; font-size:0.75rem; }
    .mr-search-menu .text-muted { padding:0.6rem 1rem; color:#94a3b8; }
    .mr-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .mr-footer .btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; }
    @media (max-width:767px) {
        .mr-meta { padding:1rem; }
        .mr-form { padding:1rem; }
        .mr-footer { padding:0.75rem 1rem; }
        .mr-footer .btn { flex:1; }
    }
</style>

@php $hideGlobalErrors = true; @endphp

@if (session('error'))
<div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;margin-bottom:1rem;">
    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
    <div class="mb-0">{!! session('error') !!}</div>
</div>
@endif
@if (session('status'))
<div style="display:flex;align-items:flex-start;gap:0.6rem;background:#dcfce7;border:1px solid #bbf7d0;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#166534;margin-bottom:1rem;">
    <i class="bi bi-check-circle-fill mt-1"></i>
    <div class="mb-0">{{ session('status') }}</div>
</div>
@endif

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="mr-card">

            <!-- Meta -->
            <div class="mr-meta">
                <div class="mr-meta-label">{{ __('meter_readings.form.create_title') }}</div>
                <div class="mr-meta-value">{{ __('meter_readings.form.create_title') }}</div>
            </div>

            <!-- Form -->
            <div class="mr-form">
                <form method="POST" action="{{ route('meter-readings.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="mr-form-group">
                                <label class="mr-form-label">{{ __('meter_readings.form.customer') }}<span class="req">*</span></label>
                                <input type="text" class="form-control" id="customerSearch" placeholder="{{ __('bills.form.search_customer_placeholder') }}" autocomplete="off" required>
                                <input type="hidden" name="customer_id" id="customerId" required>
                                @error('customer_id')
                                    <div style="font-size:0.78rem;color:#dc2626;margin-top:0.15rem;">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12" id="previousReadingSection" style="display:none;">
                            <div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#b45309;margin-bottom:1rem;">
                                <i class="bi bi-exclamation-triangle mt-1"></i>
                                <div>{{ __('meter_readings.form.first_reading_notice') }}</div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6" id="previousReadingFieldWrapper" style="display:none;">
                            <div class="mr-form-group">
                                <label class="mr-form-label">{{ __('meter_readings.form.previous_reading') }}<span class="req">*</span></label>
                                <input type="number" step="0.01" min="0" name="previous_reading" id="previousReadingInput" class="form-control" value="{{ old('previous_reading') }}">
                                <small style="font-size:0.75rem;color:#94a3b8;">{{ __('meter_readings.form.previous_reading_help') }}</small>
                                @error('previous_reading')
                                    <div style="font-size:0.78rem;color:#dc2626;">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="mr-form-group">
                                <label class="mr-form-label">{{ __('meter_readings.form.current_reading') }}<span class="req">*</span></label>
                                <input type="number" step="0.01" min="0" name="current_reading" class="form-control" value="{{ old('current_reading') }}" required>
                                @error('current_reading')
                                    <div style="font-size:0.78rem;color:#dc2626;">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="mr-form-group">
                                <label class="mr-form-label">{{ __('meter_readings.form.reading_date') }}<span class="req">*</span></label>
                                <input type="date" name="reading_date" class="form-control" value="{{ old('reading_date', now()->format('Y-m-d')) }}" required>
                                @error('reading_date')
                                    <div style="font-size:0.78rem;color:#dc2626;">{!! $message !!}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="mr-form-group">
                                <label class="mr-form-label">{{ __('meter_readings.form.notes') }}</label>
                                <textarea name="notes" class="form-control" rows="1">{{ old('notes') }}</textarea>
                                @error('notes')
                                    <div style="font-size:0.78rem;color:#dc2626;">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Footer -->
            <div class="mr-footer">
                <a href="{{ route('meter-readings.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg me-1"></i>{{ __('app.actions.cancel') }}
                </a>
                <button type="submit" form="meterReadingCreateForm" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>{{ __('meter_readings.form.submit') }}
                </button>
            </div>

        </div>
    </div>
</div>

<script>
    // Customer searchable dropdown (portal style - appended to body)
    const customers = {!! $customersJson !!};

    const customerSearch = document.getElementById('customerSearch');
    const customerId = document.getElementById('customerId');

    // Create portal dropdown
    const customerDropdown = document.createElement('div');
    customerDropdown.className = 'mr-search-menu';
    customerDropdown.id = 'customerDropdown';
    document.body.appendChild(customerDropdown);

    function positionDropdown() {
        const rect = customerSearch.getBoundingClientRect();
        customerDropdown.style.left = rect.left + 'px';
        customerDropdown.style.top = (rect.bottom + 4) + 'px';
        customerDropdown.style.width = rect.width + 'px';
    }

    function filterCustomers(query) {
        const lowerQuery = query.toLowerCase();
        return customers.filter(c =>
            (c.name && c.name.toLowerCase().includes(lowerQuery)) ||
            (c.reference && c.reference.toLowerCase().includes(lowerQuery)) ||
            (c.meter && c.meter.toLowerCase().includes(lowerQuery)) ||
            (c.phone && c.phone.toLowerCase().includes(lowerQuery))
        );
    }

    function renderDropdown(items) {
        if (items.length === 0) {
            customerDropdown.innerHTML = '<div class="text-muted">{{ __('bills.form.no_customers_found') }}</div>';
            return;
        }
        customerDropdown.innerHTML = items.map(c => `
            <div class="search-item" data-id="${c.id}" data-name="${c.name}">
                <div class="fw-semibold">${c.name}</div>
                <small>Ref: ${c.reference || '-'} | Meter: ${c.meter || '-'}</small>
            </div>
        `).join('');
        customerDropdown.querySelectorAll('.search-item').forEach(item => {
            item.addEventListener('click', () => {
                customerId.value = item.dataset.id;
                customerSearch.value = item.dataset.name;
                customerDropdown.classList.remove('show');
                customerId.dispatchEvent(new Event('change'));
            });
        });
    }

    customerSearch.addEventListener('input', e => {
        const q = e.target.value.trim();
        const items = q.length < 1 ? customers.slice(0, 50) : filterCustomers(q).slice(0, 20);
        renderDropdown(items);
        if (items.length > 0) {
            positionDropdown();
            customerDropdown.classList.add('show');
        }
    });

    customerSearch.addEventListener('focus', () => {
        renderDropdown(customers.slice(0, 50));
        positionDropdown();
        customerDropdown.classList.add('show');
    });

    document.addEventListener('click', e => {
        if (!customerSearch.contains(e.target) && !customerDropdown.contains(e.target)) {
            customerDropdown.classList.remove('show');
        }
    });

    window.addEventListener('scroll', () => {
        if (customerDropdown.classList.contains('show')) {
            positionDropdown();
        }
    }, true);

    window.addEventListener('resize', () => {
        if (customerDropdown.classList.contains('show')) {
            positionDropdown();
        }
    });

    // Store translations for use in dynamic content
    const translations = {
        meterChanged: "{{ __('customers.form.meter_changed') }}",
        meterChangeHelp: "{{ __('customers.form.meter_change_previous_reading_help') }}",
        firstReadingNotice: "{{ __('meter_readings.form.first_reading_notice') }}"
    };

    // Check for previous readings when customer is selected
    customerId.addEventListener('change', async function() {
        const selectedCustomerId = this.value;
        if (!selectedCustomerId) return;

        try {
            const response = await window.http.get("{{ route('meter-readings.has-readings', ':customerId') }}".replace(':customerId', selectedCustomerId));
            const data = await response.json();
            
            const previousReadingSection = document.getElementById('previousReadingSection');
            const previousReadingFieldWrapper = document.getElementById('previousReadingFieldWrapper');
            const previousReadingInput = document.getElementById('previousReadingInput');
            
            // Show previous reading if: no history OR meter was changed (from customer record)
            const shouldShow = !data.has_readings || data.meter_changed;
            
            if (shouldShow) {
                previousReadingSection.style.display = 'block';
                previousReadingFieldWrapper.style.display = 'block';
                previousReadingInput.required = true;
                
                // Update notice based on meter change status
                if (data.meter_changed) {
                    previousReadingSection.innerHTML = `
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> <strong>${translations.meterChanged}:</strong> ${data.meter_change_reason || 'Meter changed'}<br>
                            <small>${translations.meterChangeHelp}</small>
                        </div>
                    `;
                } else {
                    previousReadingSection.innerHTML = `
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> ${translations.firstReadingNotice}
                        </div>
                    `;
                }
            } else {
                // Has history and no meter change - hide previous reading field
                previousReadingSection.style.display = 'none';
                previousReadingFieldWrapper.style.display = 'none';
                previousReadingInput.required = false;
                previousReadingInput.value = '';
            }
        } catch (error) {
            console.error('Error checking reading history:', error);
        }
    });

    // Enterprise-grade form submission
    const meterReadingCreateForm = document.querySelector('.mr-form form');
    if (meterReadingCreateForm) {
        meterReadingCreateForm.id = 'meterReadingCreateForm';
        window.formHandler.initAjax(meterReadingCreateForm, {
            debounceMs: 500,
            loadingText: 'Creating meter reading...',
            successMessage: 'Meter reading created successfully'
        });
    }
</script>
@endsection
