@extends('layouts.app')

@section('title', 'Biller Details')
@section('page-title', 'Biller Details')



@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h5 class="mb-1">{{ $biller->name }}</h5>
                <span class="badge {{ $biller->active ? 'bg-success' : 'bg-secondary' }}">
                    {{ $biller->active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <div class="btn-group">
                <a href="{{ route('billers.edit', $biller) }}" class="btn btn-sm btn-primary">Edit</a>
                <a href="{{ route('billers.index') }}" class="btn btn-sm btn-outline-secondary">Back to List</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="text-muted small">Biller Code</div>
                <div class="fw-semibold">{{ $biller->biller_code }}</div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small">Merchant ID</div>
                <div>{{ $biller->merchant_id ?? '—' }}</div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small">Created At</div>
                <div>{{ $biller->created_at->format('Y-m-d H:i:s') }}</div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small">Updated At</div>
                <div>{{ $biller->updated_at->format('Y-m-d H:i:s') }}</div>
            </div>

            <div class="col-12">
                <div class="text-muted small">Portal URL</div>
                <div>
                    <a href="{{ $biller->portalUrl() }}" target="_blank"
                       class="fw-semibold text-decoration-none d-inline-flex align-items-center gap-1">
                        <i class="bi bi-globe2 text-primary"></i>
                        {{ $biller->portalUrl() }}
                        <i class="bi bi-arrow-up-right-circle small text-muted"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="row g-3 mt-3">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="h4 mb-0">{{ $stats['users'] }}</div>
                <div class="text-muted small">Users</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="h4 mb-0">{{ $stats['customers'] }}</div>
                <div class="text-muted small">Customers</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="h4 mb-0">{{ $stats['bills'] }}</div>
                <div class="text-muted small">Bills</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="h4 mb-0">{{ $stats['payments'] }}</div>
                <div class="text-muted small">Payments</div>
            </div>
        </div>
    </div>
</div>
@endsection
