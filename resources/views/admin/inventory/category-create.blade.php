@extends('layouts.app')

@section('title', __('inventory.categories.add'))
@section('page-title', __('inventory.categories.add'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.index') }}">{{ __('inventory.title') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.categories') }}">{{ __('inventory.categories.title') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('inventory.categories.add') }}</span>
</div>
@endsection

@section('actions')
    <a href="{{ route('inventory.categories') }}" class="btn btn-outline-secondary">{{ __('inventory.actions.back') }}</a>
@endsection

@section('content')
<div style="max-width:600px;margin:0 auto;">
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
        <div style="padding:1rem 1.5rem;background:#fafbfc;border-bottom:1px solid #f1f5f9;">
            <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#94a3b8;">
                {{ __('inventory.categories.add') }}
            </div>
        </div>
        <div style="padding:1.5rem;">
            <form method="POST" action="{{ route('inventory.categories.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:0.85rem;">{{ __('inventory.categories.name') }} <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:0.85rem;">{{ __('inventory.categories.tracking') }} <span class="text-danger">*</span></label>
                    <select name="tracking_type" class="form-select @error('tracking_type') is-invalid @enderror" required>
                        <option value="quantity" {{ old('tracking_type') === 'quantity' ? 'selected' : '' }}>{{ __('inventory.tracking_types.quantity') }}</option>
                        <option value="serial"   {{ old('tracking_type') === 'serial'   ? 'selected' : '' }}>{{ __('inventory.tracking_types.serial') }}</option>
                    </select>
                    @error('tracking_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:0.85rem;">{{ __('inventory.categories.unit') }}</label>
                    <input type="text" name="unit" value="{{ old('unit') }}" class="form-control" placeholder="e.g., pieces, meters">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold" style="font-size:0.85rem;">{{ __('inventory.categories.description') }}</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('inventory.categories') }}" class="btn btn-outline-secondary flex-fill">{{ __('inventory.actions.cancel') }}</a>
                    <button type="submit" form="categoryCreateForm" class="btn btn-primary flex-fill">{{ __('inventory.actions.create_category') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Enterprise-grade form submission
    const categoryCreateForm = document.querySelector('form[action="{{ route('inventory.categories.store') }}"]');
    if (categoryCreateForm) {
        categoryCreateForm.id = 'categoryCreateForm';
        window.formHandler.initAjax(categoryCreateForm, {
            debounceMs: 500,
            loadingText: 'Creating category...',
            successMessage: 'Category created successfully'
        });
    }
</script>
@endsection
