@extends('layouts.app')

@section('title', __('bills.form.edit_title'))
@section('page-title', __('bills.form.edit_title'))

@section('content')
<style>
    .bl-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .bl-meta { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .bl-meta-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-bottom:0.2rem; }
    .bl-meta-value { font-size:0.925rem; font-weight:500; color:#1e293b; }
    .bl-form { padding:1.25rem 1.5rem; }
    .bl-form-group { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .bl-form-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .bl-form-label .req { color:#dc2626; margin-left:0.15rem; }
    .bl-form .form-control,
    .bl-form .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; }
    .bl-form .form-control:focus,
    .bl-form .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    .bl-form .input-group-text { background:#f8fafc; border:1px solid #e2e8f0; border-left:none; color:#64748b; font-size:0.85rem; }
    .bl-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .bl-footer .btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; }
    @media (max-width:767px) {
        .bl-meta { padding:1rem; }
        .bl-form { padding:1rem; }
        .bl-footer { padding:0.75rem 1rem; }
        .bl-footer .btn { flex:1; }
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
        <div class="bl-card">

            <!-- Meta -->
            <div class="bl-meta">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="bl-meta-label">{{ __('bills.details.customer') }}</div>
                        <div class="bl-meta-value">{{ $bill->customer->name ?? '' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="bl-meta-label">{{ __('bills.details.billing_month') }}</div>
                        <div class="bl-meta-value">{{ optional($bill->billing_month)->format('Y-m') }}</div>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <div class="bl-form">
                <form method="POST" action="{{ route('bills.update', $bill) }}">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="bl-form-group">
                                <label class="bl-form-label">{{ __('bills.form.select_customer') }}<span class="req">*</span></label>
                                <select name="customer_id" class="form-select" required>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected($bill->customer_id==$customer->id)>{{ $customer->name }} ({{ $customer->reference_code }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bl-form-group">
                                <label class="bl-form-label">{{ __('bills.form.billing_month') }}<span class="req">*</span></label>
                                <input type="month" name="billing_month" class="form-control" value="{{ optional($bill->billing_month)->format('Y-m') }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bl-form-group">
                                <label class="bl-form-label">{{ __('bills.form.due_date') }}</label>
                                <input type="date" name="due_date" class="form-control" value="{{ optional($bill->due_date)->toDateString() }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bl-form-group">
                                <label class="bl-form-label">{{ __('bills.form.amount') }}<span class="req">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ $currency_symbol ?? 'ETB' }}</span>
                                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ $bill->amount }}" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bl-form-group">
                                <label class="bl-form-label">{{ __('bills.fields.status') }}</label>
                                <select name="status" class="form-select">
                                    @foreach(['pending', 'paid', 'overdue', 'cancelled'] as $status)
                                        <option value="{{ $status }}" @selected($bill->status->value === $status)>{{ __('bills.status.' . $status) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="bl-form-group">
                                <label class="bl-form-label">{{ __('bills.form.notes') }}</label>
                                <textarea name="notes" class="form-control" rows="2">{{ $bill->notes }}</textarea>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Footer -->
            <div class="bl-footer">
                <a href="{{ route('bills.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg me-1"></i>{{ __('bills.form.cancel') }}
                </a>
                <button type="submit" form="billEditForm" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>{{ __('bills.form.save') }}
                </button>
            </div>

        </div>
    </div>
</div>

<script>
    // Enterprise-grade form submission
    const billEditForm = document.getElementById('billEditForm') || document.querySelector('.bl-form form');
    if (billEditForm) {
        billEditForm.id = 'billEditForm';
        window.formHandler.initAjax(billEditForm, {
            debounceMs: 500,
            loadingText: 'Updating bill...',
            successMessage: 'Bill updated successfully'
        });
    }
</script>
@endsection
