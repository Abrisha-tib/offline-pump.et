@extends('layouts.app')

@section('title', __('inventory.create.title'))
@section('page-title', __('inventory.create.title'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.index') }}">{{ __('inventory.title') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('inventory.create.title') }}</span>
</div>
@endsection

@section('content')
@php
    $billerSettings = \App\Models\BillerSetting::where('tenant_id', \App\Support\Tenant::id())->first();
    $currencyDisplay = $billerSettings?->currency_display ?? 'code';
    $currencySymbol = $currencyDisplay === 'code' ? 'ETB' : __('currency.birr');
@endphp
<style>
    .inv-form-wrap { max-width:800px; margin:0 auto; }
    .inv-form-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .inv-form-header { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .inv-form-title { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; }
    .inv-form-body { padding:1.25rem 1.5rem; }
    .inv-field { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .inv-field-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .inv-field-label .req { color:#dc2626; margin-left:0.15rem; }
    .inv-field .form-control, .inv-field .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; background:#fff; }
    .inv-field .form-control:focus, .inv-field .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    .inv-field .invalid-feedback { font-size:0.78rem; color:#dc2626; margin-top:0.15rem; }
    .inv-form-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .inv-btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; border-radius:6px; text-decoration:none; display:inline-flex; align-items:center; gap:0.35rem; cursor:pointer; border:none; }
    .inv-btn-secondary { background:#fff; color:#64748b; border:1px solid #e2e8f0; }
    .inv-btn-secondary:hover { border-color:#0f4c81; color:#0f4c81; }
    .inv-btn-primary { background:#0f4c81; color:#fff; }
    .inv-btn-primary:hover { background:#0d3d6b; }
    .inv-field .input-group-text { border:1px solid #e2e8f0; background:#f8fafc; color:#64748b; font-size:0.85rem; }
    @media (max-width:767px) { .inv-form-body { padding:1rem; } .inv-form-footer { padding:0.75rem 1rem; } .inv-form-footer .inv-btn { flex:1; justify-content:center; } }
</style>

<div class="inv-form-wrap">
    <div class="inv-form-card">
        <div class="inv-form-header">
            <div class="inv-form-title">{{ __('inventory.create.title') }}</div>
        </div>
        <div class="inv-form-body">
            <form method="POST" action="{{ route('inventory.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="inv-field">
                            <label class="inv-field-label">{{ __('inventory.form.category') }}<span class="req">*</span></label>
                            <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                <option value="">{{ __('inventory.form.select_category') }}</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="inv-field">
                            <label class="inv-field-label">{{ __('inventory.form.name') }}<span class="req">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="inv-field">
                            <label class="inv-field-label">{{ __('inventory.form.sku') }}</label>
                            <input type="text" name="sku" value="{{ old('sku') }}" class="form-control @error('sku') is-invalid @enderror">
                            @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="inv-field">
                            <label class="inv-field-label">{{ __('inventory.form.unit_cost') }}</label>
                            <div class="input-group">
                                <span class="input-group-text">{{ $currencySymbol }}</span>
                                <input type="number" step="0.01" name="unit_cost" value="{{ old('unit_cost') }}" class="form-control @error('unit_cost') is-invalid @enderror">
                            </div>
                            @error('unit_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="inv-field">
                            <label class="inv-field-label">{{ __('inventory.form.reorder_level') }}<span class="req">*</span></label>
                            <input type="number" name="reorder_level" value="{{ old('reorder_level', 10) }}" class="form-control @error('reorder_level') is-invalid @enderror" min="0" required>
                            @error('reorder_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="inv-field">
                            <label class="inv-field-label">{{ __('inventory.form.initial_stock') }}<span class="req">*</span></label>
                            <input type="number" name="initial_stock" value="{{ old('initial_stock', 0) }}" class="form-control @error('initial_stock') is-invalid @enderror" min="0" required>
                            @error('initial_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="inv-field">
                            <label class="inv-field-label">{{ __('inventory.form.description') }}</label>
                            <textarea name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="inv-form-footer">
            <a href="{{ route('inventory.index') }}" class="inv-btn inv-btn-secondary">
                <i class="bi bi-x-lg"></i>{{ __('inventory.actions.cancel') }}
            </a>
            <button type="submit" form="inventoryCreateForm" class="inv-btn inv-btn-primary">
                <i class="bi bi-check-lg"></i>{{ __('inventory.actions.save') }}
            </button>
        </div>
    </div>
</div>

<script>
    // Enterprise-grade form submission
    const inventoryCreateForm = document.querySelector('.inv-form-body form');
    if (inventoryCreateForm) {
        inventoryCreateForm.id = 'inventoryCreateForm';
        window.formHandler.initAjax(inventoryCreateForm, {
            debounceMs: 500,
            loadingText: 'Creating inventory item...',
            successMessage: 'Inventory item created successfully'
        });
    }
</script>
@endsection
