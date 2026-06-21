@extends('layouts.app')

@section('title', 'Too Many Requests')
@section('page-title', 'Too Many Requests')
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
        --warning-orange: #f59e0b;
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
        color: var(--warning-orange);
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
                <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
            </svg>
        </div>
        <div class="error-code">429</div>
        <h1 class="error-title">Too Many Requests</h1>
        <p class="error-message">
            {{ $message ?? 'You have made too many requests in a short period of time. Please wait a moment and try again.' }}
        </p>
        <div class="error-actions">
            <a href="{{ url()->previous() }}" class="btn-corporate-outline">Go Back</a>
            <a href="{{ url('/') }}" class="btn-corporate">Return to Dashboard</a>
        </div>
    </div>
</div>
@endsection
