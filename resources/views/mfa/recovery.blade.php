@extends('layouts.app')

@section('content')
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4>{{ __('Recovery Codes') }}</h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <p>{{ __('Save these recovery codes in a safe place. You can use them to access your account if you lose your authenticator device.') }}</p>
                        <p><strong>{{ __('Each code can only be used once.') }}</strong></p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('Your recovery codes:') }}</label>
                        <div class="card bg-light">
                            <div class="card-body">
                                <ul class="list-unstyled">
                                    @foreach($codes as $code)
                                        <li><code>{{ $code }}</code></li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <button class="btn btn-outline-secondary" onclick="window.print()">
                            {{ __('Print Codes') }}
                        </button>
                    </div>

                    <a href="{{ route('dashboard') }}" class="btn btn-primary">
                        {{ __('Done') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
