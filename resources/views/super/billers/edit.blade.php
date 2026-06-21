@extends('layouts.app')

@section('title', 'Edit Biller')
@section('page-title', 'Edit Biller')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('billers.update', $biller) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input name="name" class="form-control" value="{{ old('name', $biller->name) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Biller Code</label>
                    <input name="biller_code" class="form-control" value="{{ old('biller_code', $biller->biller_code) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Merchant ID</label>
                    <input name="merchant_id" class="form-control @error('merchant_id') is-invalid @enderror"
                           value="{{ old('merchant_id', $biller->merchant_id) }}"
                           placeholder="Telebirr merchant ID"
                           required>
                    @error('merchant_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="active" id="active" value="1" {{ old('active', $biller->active) ? 'checked' : '' }}>
                    <label class="form-check-label" for="active">Active</label>
                </div>
                <button class="btn btn-primary">Save</button>
                <a href="{{ route('billers.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
@endsection
