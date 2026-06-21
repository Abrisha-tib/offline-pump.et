@extends('layouts.app')

@section('title', 'MFA Verification')
@section('page-title', 'MFA Verification')

@section('content')
<div class="card">
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-circle me-1"></i>
                {{ $errors->first() }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-circle me-1"></i>
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('mfa.verify.submit') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Authentication Code</label>
                <input name="code" class="form-control" autofocus required maxlength="6" pattern="[0-9]{6}" placeholder="123456">
            </div>
            <button class="btn btn-primary">Verify</button>
        </form>
    </div>
</div>
@endsection
