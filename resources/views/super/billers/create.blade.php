@extends('layouts.app')

@section('title', 'New Biller')
@section('page-title', 'New Biller')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('billers.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-medium">Name</label>
                    <input name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name') }}" placeholder="e.g. Hawassa Water Utility" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Biller Code</label>
                    <div class="input-group">
                        <input name="biller_code" id="billerCode"
                               class="form-control font-monospace text-uppercase @error('biller_code') is-invalid @enderror"
                               value="{{ old('biller_code') }}"
                           placeholder="e.g. HAWASSA"
                               pattern="[A-Z0-9]+"
                               style="text-transform:uppercase;"
                               required>
                        @error('biller_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-text">
                        Portal: <strong id="subdomainPreview" class="text-primary">hawassa.{{ config('app.domain') }}</strong>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Merchant ID</label>
                    <input name="merchant_id" class="form-control @error('merchant_id') is-invalid @enderror"
                           value="{{ old('merchant_id') }}"
                           placeholder="Telebirr merchant ID"
                           required>
                    @error('merchant_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="active" id="active"
                           value="1" {{ old('active', true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="active">Active</label>
                </div>

                <div class="d-flex gap-2">
                    <button class="btn btn-primary">Create Biller</button>
                    <a href="{{ route('billers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const input   = document.getElementById('billerCode');
        const preview = document.getElementById('subdomainPreview');
        const domain  = '{{ config('app.domain') }}';

        input.addEventListener('input', function () {
            const code = this.value.trim().toLowerCase().replace(/[^a-z0-9]/g, '');
            preview.textContent = (code || 'hawassa') + '.' + domain;
            this.value = this.value.toUpperCase();
        });
    </script>
@endsection
