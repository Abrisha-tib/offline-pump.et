@extends('layouts.app')

@section('title', __('inventory.edit.title'))
@section('page-title', __('inventory.edit.title'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.index') }}">{{ __('inventory.title') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ $item->name }}</span>
</div>
@endsection

@section('content')
@php
    $billerSettings = \App\Models\BillerSetting::where('tenant_id', \App\Support\Tenant::id())->first();
    $currencyDisplay = $billerSettings?->currency_display ?? 'code';
    $currencySymbol = $currencyDisplay === 'code' ? 'ETB' : __('currency.birr');
@endphp
<style>
    .inv-edit-wrap { max-width:800px; margin:0 auto; }
    .inv-edit-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .inv-edit-header { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .inv-edit-title { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; }
    .inv-edit-body { padding:1.25rem 1.5rem; }
    .inv-field { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .inv-field-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .inv-field-label .req { color:#dc2626; margin-left:0.15rem; }
    .inv-field .form-control, .inv-field .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; background:#fff; }
    .inv-field .form-control:focus, .inv-field .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    .inv-field .invalid-feedback { font-size:0.78rem; color:#dc2626; margin-top:0.15rem; }
    .inv-edit-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .inv-btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; border-radius:6px; text-decoration:none; display:inline-flex; align-items:center; gap:0.35rem; cursor:pointer; border:none; }
    .inv-btn-secondary { background:#fff; color:#64748b; border:1px solid #e2e8f0; }
    .inv-btn-secondary:hover { border-color:#0f4c81; color:#0f4c81; }
    .inv-btn-primary { background:#0f4c81; color:#fff; }
    .inv-btn-primary:hover { background:#0d3d6b; }
    .inv-field .input-group-text { border:1px solid #e2e8f0; background:#f8fafc; color:#64748b; font-size:0.85rem; }
    @media (max-width:767px) { .inv-edit-body { padding:1rem; } .inv-edit-footer { padding:0.75rem 1rem; } .inv-edit-footer .inv-btn { flex:1; justify-content:center; } }
</style>

<div class="row g-2">
    <div class="col-lg-8">
        <div class="inv-edit-wrap">
            <div class="inv-edit-card">
                <div class="inv-edit-header">
                    <div class="inv-edit-title">{{ __('inventory.edit.title') }}</div>
                </div>
                <div class="inv-edit-body">
                    <form method="POST" action="{{ route('inventory.update', $item) }}">
                        @csrf @method('PATCH')

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="inv-field">
                                    <label class="inv-field-label">{{ __('inventory.form.category') }}<span class="req">*</span></label>
                                    <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}" {{ old('category_id', $item->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="inv-field">
                                    <label class="inv-field-label">{{ __('inventory.form.name') }}<span class="req">*</span></label>
                                    <input type="text" name="name" value="{{ old('name', $item->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="inv-field">
                                    <label class="inv-field-label">{{ __('inventory.form.sku') }}</label>
                                    <input type="text" name="sku" value="{{ old('sku', $item->sku) }}" class="form-control @error('sku') is-invalid @enderror">
                                    @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="inv-field">
                                    <label class="inv-field-label">{{ __('inventory.form.unit_cost') }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ $currencySymbol }}</span>
                                        <input type="number" step="0.01" name="unit_cost" value="{{ old('unit_cost', $item->unit_cost) }}" class="form-control @error('unit_cost') is-invalid @enderror">
                                    </div>
                                    @error('unit_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="inv-field">
                                    <label class="inv-field-label">{{ __('inventory.form.reorder_level') }}<span class="req">*</span></label>
                                    <input type="number" name="reorder_level" value="{{ old('reorder_level', $item->reorder_level) }}" class="form-control @error('reorder_level') is-invalid @enderror" min="0" required>
                                    @error('reorder_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="inv-field">
                                    <label class="inv-field-label">{{ __('inventory.form.status') }}</label>
                                    <div class="form-check form-switch">
                                        <input type="checkbox" name="is_active" value="1" class="form-check-input" {{ old('is_active', $item->is_active) ? 'checked' : '' }}>
                                        <label class="form-check-label" style="font-size:0.875rem;">{{ __('inventory.form.active') }}</label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="inv-field">
                                    <label class="inv-field-label">{{ __('inventory.form.description') }}</label>
                                    <textarea name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $item->description) }}</textarea>
                                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="inv-edit-footer">
                    <a href="{{ route('inventory.index') }}" class="inv-btn inv-btn-secondary">
                        <i class="bi bi-x-lg"></i>{{ __('inventory.actions.cancel') }}
                    </a>
                    <button type="submit" form="inventoryEditForm" class="inv-btn inv-btn-primary">
                        <i class="bi bi-check-lg"></i>{{ __('inventory.actions.update') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="inv-edit-card">
            <div class="inv-edit-section">
                <span class="inv-edit-section-label">{{ __('inventory.adjust_stock.title') }}</span>
            </div>
            <div class="inv-edit-body">
                <form method="POST" action="{{ route('inventory.adjust', $item) }}" id="stockAdjustForm">
                    @csrf
                    <div class="mb-3">
                        <label class="inv-form-label">{{ __('inventory.adjust_stock.adjustment') }}</label>
                        <input type="number" name="adjustment" class="form-control form-control-sm" required>
                        <div class="form-text" style="font-size:0.75rem;">{{ __('inventory.adjust_stock.help') }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="inv-form-label">{{ __('inventory.adjust_stock.type') }}</label>
                        <select name="type" class="form-select form-select-sm" required>
                            <option value="purchase">{{ __('inventory.movement_types.purchase') }}</option>
                            <option value="return">{{ __('inventory.movement_types.return') }}</option>
                            <option value="damage">{{ __('inventory.movement_types.damage') }}</option>
                            <option value="adjustment">{{ __('inventory.movement_types.adjustment') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="inv-form-label">{{ __('inventory.adjust_stock.notes') }}</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm w-100">{{ __('inventory.adjust_stock.button') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Enterprise-grade form submission for main edit form
    const inventoryEditForm = document.querySelector('.inv-edit-body form');
    if (inventoryEditForm) {
        inventoryEditForm.id = 'inventoryEditForm';
        window.formHandler.initAjax(inventoryEditForm, {
            debounceMs: 500,
            loadingText: 'Updating inventory item...',
            successMessage: 'Inventory item updated successfully'
        });
    }

    // Enterprise-grade form submission for stock adjustment
    const stockAdjustForm = document.getElementById('stockAdjustForm');
    if (stockAdjustForm) {
        window.formHandler.initAjax(stockAdjustForm, {
            debounceMs: 500,
            loadingText: 'Adjusting stock...',
            successMessage: 'Stock adjusted successfully'
        });
    }
</script>
@endsection
