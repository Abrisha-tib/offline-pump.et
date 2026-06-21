@extends('layouts.app')

@section('title', __('customers.form.edit_title'))
@section('page-title', __('customers.form.edit_title'))

@section('content')
<style>
    .cu-form-wrap { max-width:800px; margin:0 auto; }
    .cu-form-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .cu-form-header { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .cu-form-title { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; }
    .cu-form-body { padding:1.25rem 1.5rem; }
    .cu-field { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .cu-field-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .cu-field-label .req { color:#dc2626; margin-left:0.15rem; }
    .cu-field .form-control, .cu-field .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; background:#fff; }
    .cu-field .form-control:focus, .cu-field .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    .cu-field .invalid-feedback { font-size:0.78rem; color:#dc2626; margin-top:0.15rem; }
    .cu-form-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .cu-btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; border-radius:6px; text-decoration:none; display:inline-flex; align-items:center; gap:0.35rem; cursor:pointer; border:none; }
    .cu-btn-secondary { background:#fff; color:#64748b; border:1px solid #e2e8f0; }
    .cu-btn-secondary:hover { border-color:#0f4c81; color:#0f4c81; }
    .cu-btn-primary { background:#0f4c81; color:#fff; }
    .cu-btn-primary:hover { background:#0d3d6b; }
    .cu-advanced-section { border:1px solid #f1f5f9; border-radius:8px; padding:1rem; background:#f8fafc; margin-top:0.5rem; }
    .cu-advanced-toggle { background:none; border:none; padding:0; color:#0f4c81; font-size:0.875rem; font-weight:500; cursor:pointer; display:inline-flex; align-items:center; gap:0.35rem; }
    .cu-advanced-toggle:hover { color:#0d3d6b; }
    .cu-section-title { font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; margin-bottom:0.75rem; display:flex; align-items:center; gap:0.35rem; }
    .cu-checkbox-field { margin-bottom:0.75rem; }
    .cu-checkbox-label { display:flex; align-items:center; gap:0.5rem; cursor:pointer; font-size:0.9rem; color:#374151; }
    .cu-checkbox-label input { display:none; }
    .cu-checkmark { width:18px; height:18px; border:2px solid #d1d5db; border-radius:4px; display:inline-flex; align-items:center; justify-content:center; transition:all 0.15s; flex-shrink:0; }
    .cu-checkmark::after { content:'\2714'; font-size:12px; color:#fff; display:none; }
    .cu-checkbox-label input:checked + .cu-checkmark { background:#64748b; border-color:#64748b; }
    .cu-checkbox-label input:checked + .cu-checkmark::after { display:block; }
    .cu-help-text { font-size:0.75rem; color:#94a3b8; margin-top:0.25rem; display:block; }
    @media (max-width:767px) {
        .cu-form-wrap { padding:0 0.5rem; }
        .cu-form-header { padding:0.75rem 1rem; }
        .cu-form-title { font-size:0.65rem; }
        .cu-form-body { padding:1rem; }
        .cu-field { gap:0.2rem; margin-bottom:0.75rem; }
        .cu-field-label { font-size:0.65rem; }
        .cu-form-footer { padding:0.75rem 1rem; }
        .cu-form-footer .cu-btn { flex:1; justify-content:center; font-size:0.85rem; padding:0.4rem 0.75rem; }
        .cu-advanced-section { padding:0.75rem; }
        .cu-section-title { font-size:0.7rem; }
    }
</style>

<div class="cu-form-wrap">
    <div class="cu-form-card">
        <div class="cu-form-header">
            <div class="cu-form-title">{{ $customer->name }}</div>
        </div>
        <div class="cu-form-body">
            <form method="POST" action="{{ route('customers.update', $customer) }}">
                @csrf
                @method('PATCH')
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.name') }}<span class="req">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $customer->name) }}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.reference_code') }}<span class="req">*</span></label>
                            <input type="text" name="reference_code" class="form-control" value="{{ old('reference_code', $customer->reference_code) }}" readonly required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.meter_no') }}</label>
                            <input type="text" name="meter_no" class="form-control" value="{{ old('meter_no', $customer->meter_no) }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.meter_inch') }}</label>
                            <x-meter-inch-input name="meter_inch" id="meter_inch" :value="$customer->meter_inch" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.phone') }}</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $customer->phone) }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.kebele') }}</label>
                            <input type="text" name="kebele" class="form-control" value="{{ old('kebele', $customer->kebele) }}">
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.address') }}</label>
                            <input type="text" name="address" class="form-control" value="{{ old('address', $customer->address) }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.status') }}</label>
                            <select name="status" class="form-select">
                                <option value="active" @selected(old('status', $customer->status)==='active')>{{ __('customers.status.active') }}</option>
                                <option value="inactive" @selected(old('status', $customer->status)==='inactive')>{{ __('customers.status.inactive') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.customer_type') }}<span class="req">*</span></label>
                            <select name="customer_type" class="form-select" required>
                                <option value="personnel" @selected(old('customer_type', $customer->customer_type)==='personnel')>{{ __('customers.customer_type.personnel') }}</option>
                                <option value="company" @selected(old('customer_type', $customer->customer_type)==='company')>{{ __('customers.customer_type.company') }}</option>
                                <option value="government" @selected(old('customer_type', $customer->customer_type)==='government')>{{ __('customers.customer_type.government') }}</option>
                                <option value="industry" @selected(old('customer_type', $customer->customer_type)==='industry')>{{ __('customers.customer_type.industry') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Advanced Options Toggle -->
                <div style="margin-top:0.5rem;">
                    <button type="button" class="cu-advanced-toggle" id="advancedOptionsToggle">
                        <i class="bi bi-chevron-right" id="advancedOptionsIcon"></i> {{ __('customers.form.advanced_options') }}
                    </button>
                </div>

                <!-- Advanced Options Section -->
                <div class="cu-advanced-section" id="advancedOptionsSection" style="display: none;">
                    <div class="cu-section-title">
                        {{ __('customers.form.meter_management') }}
                    </div>
                    <div class="cu-checkbox-field">
                        <label class="cu-checkbox-label">
                            <input type="checkbox" id="meterChangedCheckbox" name="meter_changed" value="1" {{ old('meter_changed', $customer->meter_changed) ? 'checked' : '' }}>
                            <span class="cu-checkmark"></span>
                            <span class="cu-checkbox-text">{{ __('customers.form.meter_changed') }}</span>
                        </label>
                    </div>
                    <div id="meterChangeFields" style="display: {{ old('meter_changed', $customer->meter_changed) ? 'block' : 'none' }};">
                        <div class="cu-field">
                            <label class="cu-field-label">{{ __('customers.form.meter_change_reason') }}<span class="req">*</span></label>
                            <input type="text" name="meter_change_reason" id="meterChangeReason" class="form-control" placeholder="{{ __('customers.form.meter_change_reason_placeholder') }}" value="{{ old('meter_change_reason', $customer->meter_change_reason) }}" {{ old('meter_changed', $customer->meter_changed) ? 'required' : '' }}>
                            <span class="cu-help-text">{{ __('customers.form.meter_change_reason_help') }}</span>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="cu-form-footer">
            <a href="{{ route('customers.index') }}" class="cu-btn cu-btn-secondary">
                <i class="bi bi-x-lg me-1"></i>{{ __('customers.form.cancel') }}
            </a>
            <button type="submit" form="customerEditForm" class="cu-btn cu-btn-primary">
                <i class="bi bi-check-lg"></i>{{ __('customers.form.save') }}
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('turbo:load', function() {
    const advancedOptionsToggle = document.getElementById('advancedOptionsToggle');
    const advancedOptionsSection = document.getElementById('advancedOptionsSection');
    const advancedOptionsIcon = document.getElementById('advancedOptionsIcon');

    advancedOptionsToggle.addEventListener('click', function() {
        const isVisible = advancedOptionsSection.style.display !== 'none';
        if (isVisible) {
            advancedOptionsSection.style.display = 'none';
            advancedOptionsIcon.className = 'bi bi-chevron-right';
        } else {
            advancedOptionsSection.style.display = 'block';
            advancedOptionsIcon.className = 'bi bi-chevron-down';
        }
    });

    const meterChangedCheckbox = document.getElementById('meterChangedCheckbox');
    const meterChangeFields = document.getElementById('meterChangeFields');
    const meterChangeReason = document.getElementById('meterChangeReason');

    meterChangedCheckbox.addEventListener('change', function() {
        if (this.checked) {
            meterChangeFields.style.display = 'block';
            meterChangeReason.required = true;
        } else {
            meterChangeFields.style.display = 'none';
            meterChangeReason.required = false;
        }
    });

    if (meterChangedCheckbox.checked) {
        advancedOptionsSection.style.display = 'block';
        advancedOptionsIcon.className = 'bi bi-chevron-down';
    }

    // Enterprise-grade form submission
    const customerEditForm = document.querySelector('.cu-form-body form');
    if (customerEditForm) {
        customerEditForm.id = 'customerEditForm';
        window.formHandler.initAjax(customerEditForm, {
            debounceMs: 500,
            loadingText: 'Updating customer...',
            successMessage: 'Customer updated successfully'
        });
    }
});
</script>
@endpush
@endsection