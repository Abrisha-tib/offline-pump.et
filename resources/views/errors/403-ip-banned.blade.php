@extends('layouts.app')

@section('title', 'IP Banned')
@section('page-title', 'IP Banned')
@section('hide-page-header', true)

@section('content')
<style>
    :root {
        --corporate-primary: #0f4c81;
        --corporate-secondary: #0d3d6b;
        --neutral-50: #fafafa;
        --neutral-100: #f5f5f5;
        --neutral-200: #e5e5e5;
        --neutral-300: #d4d4d4;
        --neutral-400: #a3a3a3;
        --neutral-500: #737373;
        --neutral-600: #525252;
        --neutral-700: #404040;
        --neutral-800: #262626;
        --neutral-900: #171717;
        --ban-red: #dc2626;
    }

    .error-page {
        min-height: calc(100vh - 200px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }

    .error-container {
        max-width: 500px;
        width: 100%;
        text-align: center;
    }

    .error-icon {
        width: 80px;
        height: 80px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        color: var(--ban-red);
    }

    .error-code {
        font-size: 4rem;
        font-weight: 700;
        color: var(--neutral-300);
        line-height: 1;
        margin-bottom: 0.5rem;
    }

    .error-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--neutral-900);
        margin-bottom: 1rem;
    }

    .error-message {
        font-size: 0.938rem;
        color: var(--neutral-600);
        line-height: 1.6;
        margin-bottom: 1rem;
    }

    .error-details {
        font-size: 0.875rem;
        color: var(--neutral-500);
        background: var(--neutral-100);
        padding: 1rem;
        border-radius: 4px;
        margin-bottom: 2rem;
    }

    .error-actions {
        display: flex;
        gap: 0.75rem;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn-corporate {
        background: var(--corporate-primary);
        color: white;
        border: none;
        padding: 0.625rem 1.25rem;
        font-size: 0.875rem;
        font-weight: 500;
        border-radius: 2px;
        cursor: pointer;
        transition: background 0.2s;
        text-decoration: none;
    }

    .btn-corporate:hover {
        background: var(--corporate-secondary);
        color: white;
    }

    .btn-corporate-outline {
        background: white;
        color: var(--corporate-primary);
        border: 1px solid var(--corporate-primary);
        padding: 0.625rem 1.25rem;
        font-size: 0.875rem;
        font-weight: 500;
        border-radius: 2px;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
    }

    .btn-corporate-outline:hover {
        background: var(--corporate-primary);
        color: white;
    }
</style>

<div class="error-page">
    <div class="error-container">
        <div class="error-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" viewBox="0 0 16 16">
                <path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2zm3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2zM5 8h6a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/>
            </svg>
        </div>
        <div class="error-code">403</div>
        <h1 class="error-title">IP Address Banned</h1>
        <p class="error-message">
            {{ $message ?? 'Your IP address has been temporarily banned due to repeated security violations.' }}
        </p>
        @if(isset($remaining_minutes) && $remaining_minutes > 0)
        <div class="error-details">
            <strong>Ban expires in:</strong> {{ $remaining_minutes }} minute{{ $remaining_minutes > 1 ? 's' : '' }}
        </div>
        @endif
        <div class="error-actions">
            <a href="{{ url('/') }}" class="btn-corporate">Return to Dashboard</a>
        </div>
    </div>
</div>
@endsection
