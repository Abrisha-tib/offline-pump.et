@extends('layouts.app')

@section('title', 'Recovery Codes')
@section('page-title', 'Recovery Codes')

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="mb-3 fw-semibold">Save these recovery codes securely</div>
            <div class="text-muted small mb-3">Each code can be used once.</div>

            <div class="row g-2">
                @foreach($codes as $code)
                    <div class="col-md-3">
                        <div class="border rounded px-2 py-1"><code>{{ $code }}</code></div>
                    </div>
                @endforeach
            </div>

            <div class="mt-3">
                <a href="{{ route('super.dashboard') }}" class="btn btn-primary">Continue</a>
            </div>
        </div>
    </div>
@endsection
