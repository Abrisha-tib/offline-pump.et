@extends('layouts.app')

@section('title', __('bills.form.create_title'))
@section('page-title', __('bills.form.create_title'))

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('bills.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('bills.form.select_customer') }}</label>
                    <div class="dropdown">
                        <input type="text" class="form-control dropdown-toggle" id="customerSearch" data-bs-toggle="dropdown" placeholder="{{ __('bills.form.search_customer_placeholder') }}" autocomplete="off" required>
                        <input type="hidden" name="customer_id" id="customerId" required>
                        <ul class="dropdown-menu w-100" id="customerDropdown" style="max-height: 300px; overflow-y: auto;">
                            <li class="dropdown-item text-muted">{{ __('bills.form.type_to_search') }}</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('bills.form.billing_month') }}</label>
                    <input type="month" name="billing_month" class="form-control" value="{{ date('Y-m') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('bills.form.due_date') }}</label>
                    <input type="date" name="due_date" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('bills.form.amount') }}</label>
                    <div class="input-group">
                        <span class="input-group-text">{{ $currency_symbol ?? 'ETB' }}</span>
                        <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
                    </div>
                </div>
                <div class="col-md-12">
                    <label class="form-label">{{ __('bills.form.notes') }}</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">{{ __('bills.form.save') }}</button>
                    <a href="{{ route('bills.index') }}" class="btn btn-outline-secondary">{{ __('bills.form.cancel') }}</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    const dueDateOffset = {{ $dueDateOffset }};
    const billingMonthInput = document.querySelector('input[name="billing_month"]');
    const dueDateInput = document.querySelector('input[name="due_date"]');

    function calculateDueDate() {
        const billingMonth = billingMonthInput.value;
        if (!billingMonth) return;

        const [year, month] = billingMonth.split('-').map(Number);
        const lastDayOfMonth = new Date(year, month, 0);
        const dueDate = new Date(lastDayOfMonth);
        dueDate.setDate(dueDate.getDate() + dueDateOffset);

        dueDateInput.value = dueDate.toISOString().split('T')[0];
    }

    billingMonthInput.addEventListener('change', calculateDueDate);
    calculateDueDate();

    // Customer searchable dropdown
    const customers = {!! $customersJson !!};

    const customerSearch = document.getElementById('customerSearch');
    const customerId = document.getElementById('customerId');
    const customerDropdown = document.getElementById('customerDropdown');

    function filterCustomers(query) {
        const lowerQuery = query.toLowerCase();
        return customers.filter(c =>
            c.name.toLowerCase().includes(lowerQuery) ||
            c.reference.toLowerCase().includes(lowerQuery) ||
            c.meter.toLowerCase().includes(lowerQuery) ||
            (c.phone && c.phone.toLowerCase().includes(lowerQuery))
        );
    }

    function renderDropdown(items) {
        if (items.length === 0) {
            customerDropdown.innerHTML = '<li class="dropdown-item text-muted">{{ __('bills.form.no_customers_found') }}</li>';
            return;
        }

        customerDropdown.innerHTML = items.map(c => `
            <li>
                <a class="dropdown-item" href="#" data-id="${c.id}" data-name="${c.name}">
                    <div class="fw-semibold">${c.name}</div>
                    <small class="text-muted">Ref: ${c.reference} | Meter: ${c.meter}</small>
                </a>
            </li>
        `).join('');

        customerDropdown.querySelectorAll('a').forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                customerId.value = item.dataset.id;
                customerSearch.value = item.dataset.name;
            });
        });
    }

    customerSearch.addEventListener('input', (e) => {
        const query = e.target.value;
        if (query.length < 1) {
            renderDropdown(customers.slice(0, 50));
            return;
        }
        const filtered = filterCustomers(query);
        renderDropdown(filtered.slice(0, 20));
    });

    customerSearch.addEventListener('focus', () => {
        renderDropdown(customers.slice(0, 50));
    });

    // Show first 50 customers initially
    renderDropdown(customers.slice(0, 50));

    // Enterprise-grade form submission
    const billForm = document.querySelector('form[action="{{ route('bills.store') }}"]');
    if (billForm) {
        window.formHandler.initAjax(billForm, {
            debounceMs: 500,
            loadingText: 'Creating bill...',
            successMessage: 'Bill created successfully'
        });
    }
</script>
@endsection
