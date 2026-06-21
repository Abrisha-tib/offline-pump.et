@extends('layouts.app')

@section('title', __('misc_charges.show.title', ['code' => $charge->charge_code]))
@section('page-title', __('misc_charges.show.title', ['code' => $charge->charge_code]))



@section('content')
<style>
    .mc-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .mc-meta { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .mc-meta-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-bottom:0.2rem; }
    .mc-meta-value { font-size:0.925rem; font-weight:500; color:#1e293b; }
    .mc-form { padding:1.25rem 1.5rem; }
    .mc-form-group { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .mc-form-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .mc-form-label .req { color:#dc2626; margin-left:0.15rem; }
    .mc-form .form-control,
    .mc-form .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; }
    .mc-form .form-control:focus,
    .mc-form .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    .mc-form .input-group-text { background:#f8fafc; border:1px solid #e2e8f0; border-left:none; color:#64748b; font-size:0.85rem; }
    .mc-form .form-text { font-size:0.78rem; color:#94a3b8; margin-top:0.2rem; }
    .mc-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .mc-footer .btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; }
    @media (max-width:767px) {
        .mc-meta { padding:1rem; }
        .mc-form { padding:1rem; }
        .mc-footer { padding:0.75rem 1rem; }
        .mc-footer .btn { flex:1; }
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
        <div class="mc-card">

            <!-- Meta (read-only info) -->
            <div class="mc-meta">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mc-meta-label">{{ __('misc_charges.table.customer') }}</div>
                        <div class="mc-meta-value">{{ $charge->customer->name }}</div>
                        <div style="font-size:0.78rem;color:#94a3b8;">{{ $charge->customer->reference_code }} · {{ $charge->customer->meter_no }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="mc-meta-label">{{ __('misc_charges.table.code') }}</div>
                        <div class="mc-meta-value" style="font-family:monospace;">{{ $charge->charge_code }}</div>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <div class="mc-form">
                <form method="POST" action="{{ route('misc-charges.update', $charge) }}">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mc-form-group">
                                <label class="mc-form-label">{{ __('misc_charges.form.type') }}<span class="req">*</span></label>
                                <select name="charge_type" class="form-select @error('charge_type') is-invalid @enderror" required>
                                    <option value="">{{ __('misc_charges.form.select_type') }}</option>
                                    @foreach($chargeTypes as $type)
                                        <option value="{{ $type->value }}" {{ old('charge_type', $charge->charge_type?->value) === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                                @error('charge_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mc-form-group">
                                <label class="mc-form-label">{{ __('misc_charges.form.amount') }}<span class="req">*</span></label>
                                <div class="input-group">
                                    <input type="number" name="amount" step="0.01" min="0.01" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $charge->amount) }}" required>
                                    <span class="input-group-text">ETB</span>
                                </div>
                                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mc-form-group">
                                <label class="mc-form-label">{{ __('misc_charges.form.description') }}</label>
                                <input type="text" name="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description', $charge->description) }}" placeholder="{{ __('misc_charges.form.description_placeholder') }}" maxlength="255">
                                <div class="form-text">{{ __('misc_charges.form.description_help') }}</div>
                                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Footer -->
            <div class="mc-footer">
                <a href="{{ route('misc-charges.show', $charge) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg me-1"></i>{{ __('app.actions.cancel') }}
                </a>
                <button type="submit" form="miscChargeEditForm" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>{{ __('app.actions.save') }}
                </button>
            </div>

        </div>
    </div>
</div>

<script>
(function() {
    // Enterprise-grade form submission
    const miscChargeEditForm = document.querySelector('.mc-form form');
    if (miscChargeEditForm) {
        miscChargeEditForm.id = 'miscChargeEditForm';
        window.formHandler.initAjax(miscChargeEditForm, {
            debounceMs: 500,
            loadingText: 'Updating misc charge...',
            successMessage: 'Misc charge updated successfully'
        });
    }
})();
</script>
@endsection
