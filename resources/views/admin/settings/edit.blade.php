@extends('layouts.app')

@section('title', __('settings.title'))
@section('page-title', __('settings.title'))

@section('content')
<style>
    .settings-container {
        max-width: 1080px;
        margin: 0 auto;
    }
    /* Clean pill-style tabs */
    .tabs {
        display: flex;
        gap: 0.25rem;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 2rem;
        padding-bottom: 0;
    }
    .tab {
        padding: 0.6rem 1.1rem;
        font-size: 0.8rem;
        font-weight: 500;
        color: #64748b;
        cursor: pointer;
        border: none;
        border-bottom: 2px solid transparent;
        margin-bottom: -1px;
        background: none;
        border-radius: 6px 6px 0 0;
        transition: all 0.15s ease;
    }
    .tab:hover {
        color: #334155;
        background: #f8fafc;
    }
    .tab.active {
        color: #0f4c81;
        border-bottom-color: #0f4c81;
        background: #f1f5f9;
    }
    .tab-content {
        display: none;
        max-width: 700px;
    }
    .tab-content.active {
        display: block;
    }
    /* Sub-tabs */
    .sub-tabs {
        display: flex;
        gap: 0.25rem;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 1.5rem;
    }
    .sub-tab {
        padding: 0.45rem 0.9rem;
        font-size: 0.8rem;
        font-weight: 500;
        color: #64748b;
        cursor: pointer;
        border: none;
        border-bottom: 2px solid transparent;
        margin-bottom: -1px;
        background: none;
        border-radius: 6px 6px 0 0;
        transition: all 0.15s ease;
    }
    .sub-tab:hover {
        color: #334155;
        background: #f8fafc;
    }
    .sub-tab.active {
        color: #0f4c81;
        border-bottom-color: #0f4c81;
        background: #f1f5f9;
    }
    .subtab-content {
        display: none;
    }
    .subtab-content.active {
        display: block;
    }
    .setting-row {
        display: flex;
        align-items: flex-start;
        padding: 1.25rem 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .setting-row:last-child {
        border-bottom: none;
    }
    .setting-info {
        flex: 1;
        min-width: 0;
        padding-right: 2rem;
    }
    .setting-name {
        font-size: 0.875rem;
        font-weight: 500;
        color: #1e293b;
        margin-bottom: 0.2rem;
    }
    .setting-desc {
        font-size: 0.78rem;
        color: #94a3b8;
        line-height: 1.4;
    }
    .setting-control {
        flex-shrink: 0;
        width: 260px;
    }
    .setting-input {
        width: 100%;
        padding: 0.45rem 0.7rem;
        border: 1px solid #94a3b8;
        border-radius: 8px;
        font-size: 0.875rem;
        background: #f9fafb;
        transition: all 0.15s;
    }
    .setting-input:focus {
        outline: none;
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    .setting-input.number {
        width: 100px;
        text-align: right;
    }
    .input-row {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .input-suffix {
        font-size: 0.875rem;
        color: #64748b;
    }
    select.setting-input {
        appearance: none;
        background: #f9fafb url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath fill='%2394a3b8' d='M0 0L5 6 10 0z'/%3E%3C/svg%3E") no-repeat right 0.7rem center;
        padding-right: 1.75rem;
    }
    .form-check-input {
        background-color: #f9fafb;
        border-color: #94a3b8;
    }
    .form-check-input:checked {
        background-color: #0f4c81;
        border-color: #0f4c81;
    }
    .form-check-input:focus {
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
        border-color: #0f4c81;
    }
    .img-upload-row { display:flex; align-items:center; gap:0.75rem; }
    .img-upload-thumb {
        width: 48px; height: 48px; flex-shrink: 0;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #fff;
        display: flex; align-items: center; justify-content: center;
        overflow: hidden;
    }
    .img-upload-thumb img {
        width: 100%; height: 100%; object-fit: contain; padding: 4px;
    }
    .img-upload-thumb .no-img-icon {
        color: #cbd5e1; font-size: 1.25rem;
    }
    .img-upload-meta { flex:1; min-width:0; }
    .img-upload-name {
        font-size: 0.8rem; font-weight: 500; color: #1e293b;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .img-upload-hint {
        font-size: 0.7rem; color: #94a3b8; margin-top: 0.1rem;
    }
    .img-upload-actions { display:flex; gap:0.5rem; margin-top:0.35rem; }
    .img-upload-btn {
        font-size: 0.7rem; padding: 0.2rem 0.55rem; border-radius: 5px;
        cursor: pointer; border: 1px solid #e2e8f0; background: #fff;
        color: #475569; font-weight: 500; transition: all 0.15s;
    }
    .img-upload-btn:hover { background: #f8fafc; border-color: #cbd5e1; }
    .img-upload-btn.replace { color: #0f4c81; }
    .img-upload-btn.remove { color: #dc2626; }
    .img-upload-input { display:none; }
    .btn-save {
        background: #0f4c81;
        border: none;
        padding: 0.625rem 1.5rem;
        border-radius: 8px;
        font-weight: 500;
        margin-top: 2rem;
        float: right;
    }
    .btn-save:hover {
        background: #0a3a66;
    }
    .save-divider {
        border: none;
        border-top: 1px solid #f1f5f9;
        margin: 1.5rem 0 0 0;
        clear: both;
    }
    /* Pricing — minimal design matching other tabs */
    #pricing .pricing-sub-tabs {
        display: flex;
        gap: 0.25rem;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 1.5rem;
        padding-bottom: 0;
    }
    #pricing .pricing-sub-tabs .sub-tab {
        padding: 0.45rem 0.9rem;
        font-size: 0.8rem;
        font-weight: 500;
        color: #64748b;
        cursor: pointer;
        border: none;
        border-bottom: 2px solid transparent;
        margin-bottom: -1px;
        background: none;
        border-radius: 6px 6px 0 0;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    #pricing .pricing-sub-tabs .sub-tab i {
        font-size: 0.875rem;
    }
    #pricing .pricing-sub-tabs .sub-tab:hover {
        color: #334155;
        background: #f8fafc;
    }
    #pricing .pricing-sub-tabs .sub-tab.active {
        color: #0f4c81;
        border-bottom-color: #0f4c81;
        background: #f1f5f9;
    }
    .pricing-tiers-container {
        width: 100%;
    }
    .tiers-editor-head {
        display: none;
    }
    .tiers-list {
        display: flex;
        flex-direction: column;
        gap: 0;
    }
    .tier-row {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 0;
        border-bottom: 1px solid #f1f5f9;
        width: 100%;
    }
    .tier-row:last-child {
        border-bottom: none;
    }
    .tier-indicator {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        background: transparent;
        color: #9ca3af;
        border-radius: 4px;
        font-weight: 400;
        font-size: 0.75rem;
        flex-shrink: 0;
    }
    .tier-range {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.875rem;
        color: #334155;
        flex: 1;
    }
    .tier-range .arrow {
        color: #9ca3af;
        font-size: 0.75rem;
    }
    .tier-range input.tier-limit-input {
        width: 100%;
        text-align: center;
        font-size: 0.875rem;
        padding: 0.375rem;
        border: 1px solid #94a3b8;
        border-radius: 6px;
        background: #f9fafb;
    }
    .tier-range input.tier-limit-input:focus {
        outline: none;
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    .tier-rate-section {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex: 1;
        min-width: 0;
    }
    .tier-rate-section .rate-label {
        font-size: 0.875rem;
        color: #9ca3af;
        flex-shrink: 0;
    }
    .tier-rate-section .input-group {
        display: flex;
        align-items: stretch;
        flex: 1;
    }
    .tier-rate-section .form-control {
        border-right: none;
        flex: 1;
        padding: 0.375rem;
        border: 1px solid #94a3b8;
        border-radius: 6px 0 0 6px;
        background: #f9fafb;
        text-align: center;
    }
    .tier-rate-section .form-control:focus {
        outline: none;
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    .tier-rate-section .input-group-text {
        background: #f9fafb;
        border: 1px solid #94a3b8;
        border-left: none;
        padding: 0.375rem 0.75rem;
        color: #6b7280;
        font-size: 0.8125rem;
        flex-shrink: 0;
        border-radius: 0 6px 6px 0;
    }
    .tier-actions {
        display: flex;
        gap: 0.125rem;
        flex: 0 0 auto;
    }
    .btn-tier-move {
        padding: 0.25rem 0.375rem;
        font-size: 0.75rem;
        border: none;
        background: transparent;
        color: #9ca3af;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-tier-move:hover:not(:disabled) {
        background: #f3f4f6;
        color: #374151;
    }
    .btn-tier-move:disabled {
        opacity: 0.3;
        cursor: not-allowed;
    }
    .btn-tier-remove {
        padding: 0.25rem 0.375rem;
        font-size: 0.875rem;
        border: none;
        background: transparent;
        color: #9ca3af;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-tier-remove:hover {
        color: #dc2626;
        background: #fef2f2;
    }
    .pricing-calculator {
        margin-top: 1.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #f1f5f9;
    }
    .pricing-calculator-header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 500;
        color: #374151;
        margin-bottom: 0.75rem;
        font-size: 0.875rem;
    }
    .pricing-calculator-body {
        display: flex;
        gap: 0.75rem;
        align-items: flex-end;
    }
    .calc-input-group {
        flex: 1;
        max-width: 200px;
    }
    .calc-input-group label {
        display: block;
        font-size: 0.75rem;
        color: #6b7280;
        margin-bottom: 0.25rem;
    }
    .calc-input-group input {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1px solid #94a3b8;
        border-radius: 6px;
        font-size: 0.875rem;
        background: #f9fafb;
    }
    .calc-input-group input:focus {
        outline: none;
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    .calc-result {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 0.5rem 0.875rem;
        min-width: 120px;
        text-align: center;
    }
    .calc-result-label {
        font-size: 0.6875rem;
        color: #6b7280;
        text-transform: uppercase;
    }
    .calc-result-value {
        font-size: 1rem;
        font-weight: 600;
        color: #111827;
    }
    .calc-breakdown {
        font-size: 0.8125rem;
        color: #475569;
        margin-top: 0.5rem;
    }
    .calc-breakdown-inner {
        padding-top: 0.75rem;
        border-top: 1px solid #e2e8f0;
    }
    .calc-breakdown-title {
        font-weight: 500;
        color: #334155;
        margin-bottom: 0.5rem;
        font-size: 0.8125rem;
    }
    .calc-breakdown-line {
        padding: 0.25rem 0;
    }
    .calc-breakdown-line .tier-name {
        font-weight: 500;
        color: #1e293b;
    }
    .calc-breakdown-line .muted {
        color: #64748b;
    }
    .calc-breakdown-line .sep {
        color: #94a3b8;
    }
    .calc-breakdown-line .cost {
        font-weight: 500;
        color: #0f4c81;
    }
    .tier-name {
        font-weight: 500;
    }
    .muted {
        color: #6b7280;
    }
    .sep {
        color: #9ca3af;
    }
    .cost {
        font-weight: 500;
        color: #0f4c81;
    }
    .btn-add-tier {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        width: 100%;
        margin-top: 0.75rem;
        padding: 0.5rem 0.875rem;
        font-size: 0.8125rem;
        font-weight: 500;
        color: #0f4c81;
        background: #fff;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.15s;
    }
    .btn-add-tier:hover {
        background: #f8fafc;
        border-color: #0f4c81;
    }
    .meter-rent-section {
        margin-top: 1.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #f1f5f9;
    }
    .meter-rent-section .setting-row {
        border-bottom: none;
        padding: 0;
    }
    .pricing-hint {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.8125rem;
        color: #64748b;
        margin-top: 1rem;
    }
    .pricing-hint i {
        color: #0f4c81;
    }
    .tier-limit-input.is-invalid {
        border-color: #dc2626 !important;
        background-color: #fef2f2;
    }
    @media (max-width: 768px) {
        .settings-container {
            max-width: 100%;
        }
        /* Tabs scrollable on mobile */
        .tabs {
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            flex-wrap: nowrap;
        }
        .tab {
            flex-shrink: 0;
            padding: 0.625rem 1rem;
            font-size: 0.8125rem;
        }
        /* Setting rows stack vertically */
        .setting-row {
            flex-direction: column;
            gap: 0.75rem;
        }
        .setting-info {
            padding-right: 0;
            width: 100%;
        }
        .setting-control {
            width: 100%;
        }
        .setting-input {
            width: 100%;
        }
        .setting-input.number {
            width: 100px;
        }
        .input-row {
            justify-content: flex-start;
        }
        /* Pricing sub-tabs scrollable on mobile */
        .sub-tabs {
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            flex-wrap: nowrap;
        }
        .sub-tab {
            flex-shrink: 0;
            padding: 0.5rem 0.875rem;
            font-size: 0.8125rem;
        }
        /* Pricing tier rows stack on mobile */
        .tier-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.75rem;
        }
        .tier-range,
        .tier-rate-section {
            width: 100%;
        }
        .tier-actions {
            width: 100%;
            justify-content: flex-end;
        }
        .pricing-calculator-body {
            flex-direction: column;
            gap: 0.75rem;
        }
    }
    @media (max-width: 576px) {
        .tab-content {
            padding: 1rem 0;
        }
        .setting-row {
            padding: 0.875rem 0;
        }
        .setting-name {
            font-size: 0.875rem;
        }
        .setting-desc {
            font-size: 0.75rem;
        }
        .btn-save {
            width: 100%;
            margin-top: 1.5rem;
        }
        /* Smaller input groups */
        .input-group-text {
            font-size: 0.8125rem;
            padding: 0.375rem 0.5rem;
            background: transparent;
            border: none;
        }
        .form-control {
            font-size: 0.875rem;
            padding: 0.45rem 0.7rem;
            border: 1px solid #94a3b8;
            border-radius: 8px;
            background: #f9fafb;
            transition: all 0.15s;
        }
        .form-control:focus {
            outline: none;
            border-color: #0f4c81;
            box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
        }
        #pricing .tier-rate-section .input-group-text {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: none;
        }
        /* Sub-tabs on mobile */
        .sub-tabs {
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            flex-wrap: nowrap;
        }
        .sub-tab {
            flex-shrink: 0;
            padding: 0.5rem 0.875rem;
            font-size: 0.8125rem;
        }
    }
</style>

<div class="settings-container">
    <div class="tabs">
        <button type="button" class="tab active" data-tab="regional">{{ __('settings.tabs.regional') }}</button>
        <button type="button" class="tab" data-tab="organization">{{ __('settings.tabs.organization') }}</button>
        <button type="button" class="tab" data-tab="billing">{{ __('settings.tabs.billing') }}</button>
        <button type="button" class="tab" data-tab="pricing">{{ __('settings.tabs.pricing') }}</button>
        <button type="button" class="tab" data-tab="penalties">{{ __('settings.tabs.penalties') }}</button>
        <button type="button" class="tab" data-tab="field_ops">{{ __('settings.tabs.field_ops') }}</button>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')

        <div id="regional" class="tab-content active">
            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.regional.language.label') }}</div>
                </div>
                <div class="setting-control">
                    <select name="locale" id="locale" class="setting-input" required>
                        <option value="en" @selected(old('locale', $setting->locale) === 'en')>{{ __('settings.regional.language.options.en') }}</option>
                        <option value="am" @selected(old('locale', $setting->locale) === 'am')>{{ __('settings.regional.language.options.am') }}</option>
                    </select>
                </div>
            </div>

            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.regional.timezone.label') }}</div>
                </div>
                <div class="setting-control">
                    <select name="timezone" id="timezone" class="setting-input" required>
                        @php
                            $timezones = [
                                'Africa/Addis_Ababa' => 'Addis Ababa (EAT)',
                                'America/New_York' => 'USA (EST/EDT)',
                                'Europe/London' => 'London (GMT/BST)',
                            ];
                        @endphp
                        @foreach($timezones as $tz => $label)
                            <option value="{{ $tz }}" @selected(old('timezone', $setting->timezone) === $tz)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.regional.date_format.label') }}</div>
                </div>
                <div class="setting-control">
                    <select name="date_format" id="date_format" class="setting-input" required>
                        <option value="d/m/Y" @selected(old('date_format', $setting->date_format) === 'd/m/Y')>{{ __('settings.regional.date_format.options.d/m/Y') }}</option>
                        <option value="m/d/Y" @selected(old('date_format', $setting->date_format) === 'm/d/Y')>{{ __('settings.regional.date_format.options.m/d/Y') }}</option>
                        <option value="Y-m-d" @selected(old('date_format', $setting->date_format) === 'Y-m-d')>{{ __('settings.regional.date_format.options.Y-m-d') }}</option>
                        <option value="d-m-Y" @selected(old('date_format', $setting->date_format) === 'd-m-Y')>{{ __('settings.regional.date_format.options.d-m-Y') }}</option>
                    </select>
                </div>
            </div>

            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.regional.currency_display.label') }}</div>
                </div>
                <div class="setting-control">
                    <select name="currency_display" id="currency_display" class="setting-input" required>
                        <option value="code" @selected(old('currency_display', $setting->currency_display) === 'code')>{{ __('settings.regional.currency_display.options.code') }}</option>
                        <option value="name" @selected(old('currency_display', $setting->currency_display) === 'name')>{{ __('settings.regional.currency_display.options.name') }}</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="billing" class="tab-content">
            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.billing.due_date_offset.label') }}</div>
                </div>
                <div class="setting-control">
                    <div class="input-row">
                        <input type="number" id="due_date_offset_days" name="due_date_offset_days" class="setting-input number" value="{{ old('due_date_offset_days', $setting->due_date_offset_days) }}" min="1" max="90" required>
                        <span class="input-suffix">{{ __('settings.billing.due_date_offset.suffix') }}</span>
                    </div>
                </div>
            </div>

            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.billing.bill_hold_hours.label') }}</div>
                    <div class="setting-desc">{{ __('settings.billing.bill_hold_hours.description') }}</div>
                </div>
                <div class="setting-control">
                    <div class="input-row">
                        <input type="number" id="bill_hold_hours" name="bill_hold_hours"
                               class="setting-input number"
                               value="{{ old('bill_hold_hours', $setting->bill_hold_hours ?? 48) }}"
                               min="0" max="168" required>
                        <span class="input-suffix">{{ __('settings.billing.bill_hold_hours.suffix') }}</span>
                    </div>
                    <div class="setting-hint">{{ __('settings.billing.bill_hold_hours.hint') }}</div>
                </div>
            </div>
        </div>

        <div id="pricing" class="tab-content">
            <div class="sub-tabs">
                <button type="button" class="sub-tab active" data-subtab="personnel">
                    <i class="bi bi-person"></i>
                    <span>{{ __('settings.pricing.slabs_personnel.label') }}</span>
                </button>
                <button type="button" class="sub-tab" data-subtab="company">
                    <i class="bi bi-building"></i>
                    <span>{{ __('settings.pricing.slabs_company.label') }}</span>
                </button>
                <button type="button" class="sub-tab" data-subtab="government">
                    <i class="bi bi-bank"></i>
                    <span>{{ __('settings.pricing.slabs_government.label') }}</span>
                </button>
                <button type="button" class="sub-tab" data-subtab="industry">
                    <i class="bi bi-gear-wide-connected"></i>
                    <span>{{ __('settings.pricing.slabs_industry.label') }}</span>
                </button>
            </div>

            <div id="subtab-personnel" class="subtab-content active">
                <div class="pricing-tiers-container">
                    <div id="pricingSlabsPersonnel" class="tiers-list" data-type="personnel">
                        @php
                            $personnelSlabs = old('pricing_slabs_personnel', $setting->pricing_slabs_personnel ?? []);
                            if (empty($personnelSlabs)) {
                                $personnelSlabs = [
                                    ['limit' => 5, 'rate' => 2.50],
                                    ['limit' => 15, 'rate' => 4.00],
                                    ['limit' => 30, 'rate' => 6.50],
                                    ['limit' => null, 'rate' => 10.00],
                                ];
                            }
                        @endphp
                        @foreach($personnelSlabs as $index => $slab)
                        <div class="tier-row" data-type="personnel" data-index="{{ $index }}">
                            <div class="tier-indicator">{{ $index + 1 }}</div>
                            <div class="tier-range">
                                <span class="tier-range-from">0</span>
                                <span class="arrow">→</span>
                                <input type="number" step="0.01" name="pricing_slabs_personnel[{{ $index }}][limit]" class="form-control tier-limit-input" placeholder="∞" value="{{ $slab['limit'] ?? '' }}" >
                                <span class="unit">m³</span>
                            </div>
                            <div class="tier-rate-section">
                                <span class="rate-label">@</span>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="pricing_slabs_personnel[{{ $index }}][rate]" class="form-control" value="{{ $slab['rate'] }}" required>
                                    <span class="input-group-text">{{ $currency_symbol ?? 'ETB' }}/m³</span>
                                </div>
                            </div>
                            <div class="tier-actions">
                                <button type="button" class="btn-tier-move btn-tier-up" data-type="personnel" title="Move up" {{ $index === 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                                <button type="button" class="btn-tier-move btn-tier-down" data-type="personnel" title="Move down" {{ $index === count($personnelSlabs) - 1 ? 'disabled' : '' }}>
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                                <button type="button" class="btn-tier-remove remove-slab" data-type="personnel" title="Remove tier">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" id="addSlabPersonnel" class="btn btn-sm btn-outline-primary mt-3 w-100">
                        <i class="bi bi-plus-lg"></i> {{ __('settings.pricing.slabs_personnel.add') }}
                    </button>

                    <p class="pricing-hint">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>{{ __('settings.pricing.slabs.hint') }}</span>
                    </p>

                    <div class="pricing-calculator" data-calculator-type="personnel">
                        <div class="pricing-calculator-header">
                            <i class="bi bi-calculator"></i>
                            {{ __('settings.pricing.calculator.title') }}
                        </div>
                        <div class="pricing-calculator-body">
                            <div class="calc-input-group">
                                <label>{{ __('settings.pricing.calculator.consumption_label') }}</label>
                                <input type="number" step="0.01" class="calc-consumption" placeholder="e.g., 12.5">
                            </div>
                            <div class="calc-result">
                                <div class="calc-result-label">{{ __('settings.pricing.calculator.estimated_cost') }}</div>
                                <div class="calc-result-value">{{ $currency_symbol ?? 'ETB' }} 0.00</div>
                            </div>
                        </div>
                        <div class="calc-breakdown"></div>
                    </div>
                </div>

                <div class="meter-rent-section">
                    <div class="setting-row">
                        <div class="setting-info">
                            <div class="setting-name">{{ __('settings.pricing.meter_rent_per_inch_personnel.label') }}</div>
                        </div>
                        <div class="setting-control">
                            <div class="input-row">
                                <span class="input-suffix">{{ $currency_symbol ?? 'ETB' }}</span>
                                <input type="number" step="0.01" id="meter_rent_per_inch_personnel" name="meter_rent_per_inch_personnel" class="setting-input number" value="{{ old('meter_rent_per_inch_personnel', $setting->meter_rent_per_inch_personnel) }}" min="0" required>
                                <span class="input-suffix">/ {{ __('settings.pricing.meter_rent.inch') }} / {{ __('settings.pricing.meter_rent.suffix') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="subtab-company" class="subtab-content">
                <div class="pricing-tiers-container">
                    <div id="pricingSlabsCompany" class="tiers-list" data-type="company">
                        @php
                            $companySlabs = old('pricing_slabs_company', $setting->pricing_slabs_company ?? []);
                            if (empty($companySlabs)) {
                                $companySlabs = [
                                    ['limit' => 5, 'rate' => 2.50],
                                    ['limit' => 15, 'rate' => 4.00],
                                    ['limit' => 30, 'rate' => 6.50],
                                    ['limit' => null, 'rate' => 10.00],
                                ];
                            }
                        @endphp
                        @foreach($companySlabs as $index => $slab)
                        <div class="tier-row" data-type="company" data-index="{{ $index }}">
                            <div class="tier-indicator">{{ $index + 1 }}</div>
                            <div class="tier-range">
                                <span class="tier-range-from">0</span>
                                <span class="arrow">→</span>
                                <input type="number" step="0.01" name="pricing_slabs_company[{{ $index }}][limit]" class="form-control tier-limit-input" placeholder="∞" value="{{ $slab['limit'] ?? '' }}" >
                                <span class="unit">m³</span>
                            </div>
                            <div class="tier-rate-section">
                                <span class="rate-label">@</span>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="pricing_slabs_company[{{ $index }}][rate]" class="form-control" value="{{ $slab['rate'] }}" required>
                                    <span class="input-group-text">{{ $currency_symbol ?? 'ETB' }}/m³</span>
                                </div>
                            </div>
                            <div class="tier-actions">
                                <button type="button" class="btn-tier-move btn-tier-up" data-type="company" title="Move up" {{ $index === 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                                <button type="button" class="btn-tier-move btn-tier-down" data-type="company" title="Move down" {{ $index === count($companySlabs) - 1 ? 'disabled' : '' }}>
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                                <button type="button" class="btn-tier-remove remove-slab" data-type="company" title="Remove tier">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" id="addSlabCompany" class="btn btn-sm btn-outline-primary mt-3 w-100">
                        <i class="bi bi-plus-lg"></i> {{ __('settings.pricing.slabs_company.add') }}
                    </button>

                    <p class="pricing-hint">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>{{ __('settings.pricing.slabs.hint') }}</span>
                    </p>

                    <div class="pricing-calculator" data-calculator-type="company">
                        <div class="pricing-calculator-header">
                            <i class="bi bi-calculator"></i>
                            {{ __('settings.pricing.calculator.title') }}
                        </div>
                        <div class="pricing-calculator-body">
                            <div class="calc-input-group">
                                <label>{{ __('settings.pricing.calculator.consumption_label') }}</label>
                                <input type="number" step="0.01" class="calc-consumption" placeholder="e.g., 25">
                            </div>
                            <div class="calc-result">
                                <div class="calc-result-label">{{ __('settings.pricing.calculator.estimated_cost') }}</div>
                                <div class="calc-result-value">{{ $currency_symbol ?? 'ETB' }} 0.00</div>
                            </div>
                        </div>
                        <div class="calc-breakdown"></div>
                    </div>
                </div>

                <div class="meter-rent-section">
                    <div class="setting-row">
                        <div class="setting-info">
                            <div class="setting-name">{{ __('settings.pricing.meter_rent_per_inch_company.label') }}</div>
                        </div>
                        <div class="setting-control">
                            <div class="input-row">
                                <span class="input-suffix">{{ $currency_symbol ?? 'ETB' }}</span>
                                <input type="number" step="0.01" id="meter_rent_per_inch_company" name="meter_rent_per_inch_company" class="setting-input number" value="{{ old('meter_rent_per_inch_company', $setting->meter_rent_per_inch_company) }}" min="0" required>
                                <span class="input-suffix">/ {{ __('settings.pricing.meter_rent.inch') }} / {{ __('settings.pricing.meter_rent.suffix') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="subtab-government" class="subtab-content">
                <div class="pricing-tiers-container">
                    <div id="pricingSlabsGovernment" class="tiers-list" data-type="government">
                        @php
                            $governmentSlabs = old('pricing_slabs_government', $setting->pricing_slabs_government ?? []);
                            if (empty($governmentSlabs)) {
                                $governmentSlabs = [
                                    ['limit' => 5, 'rate' => 2.50],
                                    ['limit' => 15, 'rate' => 4.00],
                                    ['limit' => 30, 'rate' => 6.50],
                                    ['limit' => null, 'rate' => 10.00],
                                ];
                            }
                        @endphp
                        @foreach($governmentSlabs as $index => $slab)
                        <div class="tier-row" data-type="government" data-index="{{ $index }}">
                            <div class="tier-indicator">{{ $index + 1 }}</div>
                            <div class="tier-range">
                                <span class="tier-range-from">0</span>
                                <span class="arrow">→</span>
                                <input type="number" step="0.01" name="pricing_slabs_government[{{ $index }}][limit]" class="form-control tier-limit-input" placeholder="∞" value="{{ $slab['limit'] ?? '' }}" >
                                <span class="unit">m³</span>
                            </div>
                            <div class="tier-rate-section">
                                <span class="rate-label">@</span>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="pricing_slabs_government[{{ $index }}][rate]" class="form-control" value="{{ $slab['rate'] }}" required>
                                    <span class="input-group-text">{{ $currency_symbol ?? 'ETB' }}/m³</span>
                                </div>
                            </div>
                            <div class="tier-actions">
                                <button type="button" class="btn-tier-move btn-tier-up" data-type="government" title="Move up" {{ $index === 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                                <button type="button" class="btn-tier-move btn-tier-down" data-type="government" title="Move down" {{ $index === count($governmentSlabs) - 1 ? 'disabled' : '' }}>
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                                <button type="button" class="btn-tier-remove remove-slab" data-type="government" title="Remove tier">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" id="addSlabGovernment" class="btn btn-sm btn-outline-primary mt-3 w-100">
                        <i class="bi bi-plus-lg"></i> {{ __('settings.pricing.slabs_government.add') }}
                    </button>

                    <p class="pricing-hint">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>{{ __('settings.pricing.slabs.hint') }}</span>
                    </p>

                    <div class="pricing-calculator" data-calculator-type="government">
                        <div class="pricing-calculator-header">
                            <i class="bi bi-calculator"></i>
                            {{ __('settings.pricing.calculator.title') }}
                        </div>
                        <div class="pricing-calculator-body">
                            <div class="calc-input-group">
                                <label>{{ __('settings.pricing.calculator.consumption_label') }}</label>
                                <input type="number" step="0.01" class="calc-consumption" placeholder="e.g., 25">
                            </div>
                            <div class="calc-result">
                                <div class="calc-result-label">{{ __('settings.pricing.calculator.estimated_cost') }}</div>
                                <div class="calc-result-value">{{ $currency_symbol ?? 'ETB' }} 0.00</div>
                            </div>
                        </div>
                        <div class="calc-breakdown"></div>
                    </div>
                </div>

                <div class="meter-rent-section">
                    <div class="setting-row">
                        <div class="setting-info">
                            <div class="setting-name">{{ __('settings.pricing.meter_rent_per_inch_government.label') }}</div>
                        </div>
                        <div class="setting-control">
                            <div class="input-row">
                                <span class="input-suffix">{{ $currency_symbol ?? 'ETB' }}</span>
                                <input type="number" step="0.01" id="meter_rent_per_inch_government" name="meter_rent_per_inch_government" class="setting-input number" value="{{ old('meter_rent_per_inch_government', $setting->meter_rent_per_inch_government) }}" min="0" required>
                                <span class="input-suffix">/ {{ __('settings.pricing.meter_rent.inch') }} / {{ __('settings.pricing.meter_rent.suffix') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="subtab-industry" class="subtab-content">
                <div class="pricing-tiers-container">
                    <div id="pricingSlabsIndustry" class="tiers-list" data-type="industry">
                        @php
                            $industrySlabs = old('pricing_slabs_industry', $setting->pricing_slabs_industry ?? []);
                            if (empty($industrySlabs)) {
                                $industrySlabs = [
                                    ['limit' => 5, 'rate' => 2.50],
                                    ['limit' => 15, 'rate' => 4.00],
                                    ['limit' => 30, 'rate' => 6.50],
                                    ['limit' => null, 'rate' => 10.00],
                                ];
                            }
                        @endphp
                        @foreach($industrySlabs as $index => $slab)
                        <div class="tier-row" data-type="industry" data-index="{{ $index }}">
                            <div class="tier-indicator">{{ $index + 1 }}</div>
                            <div class="tier-range">
                                <span class="tier-range-from">0</span>
                                <span class="arrow">→</span>
                                <input type="number" step="0.01" name="pricing_slabs_industry[{{ $index }}][limit]" class="form-control tier-limit-input" placeholder="∞" value="{{ $slab['limit'] ?? '' }}" >
                                <span class="unit">m³</span>
                            </div>
                            <div class="tier-rate-section">
                                <span class="rate-label">@</span>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="pricing_slabs_industry[{{ $index }}][rate]" class="form-control" value="{{ $slab['rate'] }}" required>
                                    <span class="input-group-text">{{ $currency_symbol ?? 'ETB' }}/m³</span>
                                </div>
                            </div>
                            <div class="tier-actions">
                                <button type="button" class="btn-tier-move btn-tier-up" data-type="industry" title="Move up" {{ $index === 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                                <button type="button" class="btn-tier-move btn-tier-down" data-type="industry" title="Move down" {{ $index === count($industrySlabs) - 1 ? 'disabled' : '' }}>
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                                <button type="button" class="btn-tier-remove remove-slab" data-type="industry" title="Remove tier">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" id="addSlabIndustry" class="btn btn-sm btn-outline-primary mt-3 w-100">
                        <i class="bi bi-plus-lg"></i> {{ __('settings.pricing.slabs_industry.add') }}
                    </button>

                    <p class="pricing-hint">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>{{ __('settings.pricing.slabs.hint') }}</span>
                    </p>

                    <div class="pricing-calculator" data-calculator-type="industry">
                        <div class="pricing-calculator-header">
                            <i class="bi bi-calculator"></i>
                            {{ __('settings.pricing.calculator.title') }}
                        </div>
                        <div class="pricing-calculator-body">
                            <div class="calc-input-group">
                                <label>{{ __('settings.pricing.calculator.consumption_label') }}</label>
                                <input type="number" step="0.01" class="calc-consumption" placeholder="e.g., 50">
                            </div>
                            <div class="calc-result">
                                <div class="calc-result-label">{{ __('settings.pricing.calculator.estimated_cost') }}</div>
                                <div class="calc-result-value">{{ $currency_symbol ?? 'ETB' }} 0.00</div>
                            </div>
                        </div>
                        <div class="calc-breakdown"></div>
                    </div>
                </div>

                <div class="meter-rent-section">
                    <div class="setting-row">
                        <div class="setting-info">
                            <div class="setting-name">{{ __('settings.pricing.meter_rent_per_inch_industry.label') }}</div>
                        </div>
                        <div class="setting-control">
                            <div class="input-row">
                                <span class="input-suffix">{{ $currency_symbol ?? 'ETB' }}</span>
                                <input type="number" step="0.01" id="meter_rent_per_inch_industry" name="meter_rent_per_inch_industry" class="setting-input number" value="{{ old('meter_rent_per_inch_industry', $setting->meter_rent_per_inch_industry) }}" min="0" required>
                                <span class="input-suffix">/ {{ __('settings.pricing.meter_rent.inch') }} / {{ __('settings.pricing.meter_rent.suffix') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="penalties" class="tab-content">
            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.penalties.grace_period.label') }}</div>
                </div>
                <div class="setting-control">
                    <div class="input-row">
                        <input type="number" id="penalty_grace_period_days" name="penalty_grace_period_days" class="setting-input number" value="{{ old('penalty_grace_period_days', $setting->penalty_grace_period_days) }}" min="0" max="365" required>
                        <span class="input-suffix">{{ __('settings.penalties.grace_period.suffix') }}</span>
                    </div>
                </div>
            </div>

            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.penalties.calculation.label') }}</div>
                </div>
                <div class="setting-control">
                    <select name="penalty_type" id="penaltyType" class="setting-input" required>
                        <option value="flat" @selected(old('penalty_type', $setting->penalty_type) === 'flat')>{{ __('settings.penalties.calculation.options.flat') }}</option>
                        <option value="daily" @selected(old('penalty_type', $setting->penalty_type) === 'daily')>{{ __('settings.penalties.calculation.options.daily') }}</option>
                        <option value="percentage" @selected(old('penalty_type', $setting->penalty_type) === 'percentage')>{{ __('settings.penalties.calculation.options.percentage') }}</option>
                    </select>
                </div>
            </div>

            <div class="setting-row" id="amountField"
                 data-hint-daily="{{ __('settings.penalties.amount.hints.daily') }}"
                 data-hint-flat="{{ __('settings.penalties.amount.hints.flat') }}">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.penalties.amount.label') }}</div>
                </div>
                <div class="setting-control">
                    <div class="input-row">
                        <span class="input-suffix">{{ $currency_symbol ?? 'ETB' }}</span>
                        <input type="number" step="0.01" id="penalty_amount" name="penalty_amount" class="setting-input number" style="width: 100px;" value="{{ old('penalty_amount', $setting->penalty_amount) }}" min="0">
                    </div>
                </div>
            </div>

            <div class="setting-row d-none" id="percentageField">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.penalties.percentage.label') }}</div>
                    <div class="setting-desc">{{ __('settings.penalties.percentage.description') }}</div>
                </div>
                <div class="setting-control">
                    <div class="input-row">
                        <input type="number" step="0.01" id="penalty_percentage" name="penalty_percentage" class="setting-input number" value="{{ old('penalty_percentage', $setting->penalty_percentage) }}" min="0" max="100">
                        <span class="input-suffix">%</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Field Operations tab ──────────────────────────────────────── --}}
        <div id="field_ops" class="tab-content">
            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.field_ops.manual_entry.label') }}</div>
                </div>
                <div class="setting-control d-flex align-items-center" style="width: auto; padding-top: 0.25rem;">
                    <label class="d-flex align-items-center gap-2" style="cursor:pointer; user-select:none;">
                        <input type="hidden" name="allow_manual_meter_entry" value="0">
                        <input type="checkbox"
                               name="allow_manual_meter_entry"
                               id="allow_manual_meter_entry"
                               value="1"
                               class="form-check-input"
                               style="width:2.5rem; height:1.25rem; cursor:pointer;"
                               {{ old('allow_manual_meter_entry', $setting->allow_manual_meter_entry ?? false) ? 'checked' : '' }}>
                        <span class="small text-muted" id="manualEntryLabel">
                            {{ old('allow_manual_meter_entry', $setting->allow_manual_meter_entry ?? false) ? __('settings.field_ops.manual_entry.enabled') : __('settings.field_ops.manual_entry.disabled') }}
                        </span>
                    </label>
                </div>
            </div>

            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.field_ops.meter_photo.label') }}</div>
                </div>
                <div class="setting-control d-flex align-items-center" style="width: auto; padding-top: 0.25rem;">
                    <label class="d-flex align-items-center gap-2" style="cursor:pointer; user-select:none;">
                        <input type="hidden" name="require_meter_photo" value="0">
                        <input type="checkbox"
                               name="require_meter_photo"
                               id="require_meter_photo"
                               value="1"
                               class="form-check-input"
                               style="width:2.5rem; height:1.25rem; cursor:pointer;"
                               {{ old('require_meter_photo', $setting->require_meter_photo ?? false) ? 'checked' : '' }}>
                        <span class="small text-muted" id="meterPhotoLabel">
                            {{ old('require_meter_photo', $setting->require_meter_photo ?? false) ? __('settings.field_ops.meter_photo.enabled') : __('settings.field_ops.meter_photo.disabled') }}
                        </span>
                    </label>
                </div>
            </div>

            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-name">{{ __('settings.field_ops.store_photos.label') }}</div>
                </div>
                <div class="setting-control d-flex align-items-center" style="width: auto; padding-top: 0.25rem;">
                    <label class="d-flex align-items-center gap-2" style="cursor:pointer; user-select:none;">
                        <input type="hidden" name="store_meter_photos" value="0">
                        <input type="checkbox"
                               name="store_meter_photos"
                               id="store_meter_photos"
                               value="1"
                               class="form-check-input"
                               style="width:2.5rem; height:1.25rem; cursor:pointer;"
                               {{ old('store_meter_photos', $setting->store_meter_photos ?? false) ? 'checked' : '' }}>
                        <span class="small text-muted" id="storePhotosLabel">
                            {{ old('store_meter_photos', $setting->store_meter_photos ?? false) ? __('settings.field_ops.store_photos.enabled') : __('settings.field_ops.store_photos.disabled') }}
                        </span>
                    </label>
                </div>
            </div>
        </div>

        {{-- ── Organization tab ──────────────────────────────────────── --}}
        <div id="organization" class="tab-content">
            <!-- Sub-tabs -->
            <div class="sub-tabs">
                <button type="button" class="sub-tab active" data-subtab="org-en">
                    <i class="bi bi-globe me-1"></i>{{ __('settings.organization.lang_en') }}
                </button>
                <button type="button" class="sub-tab" data-subtab="org-am">
                    <i class="bi bi-globe me-1"></i>{{ __('settings.organization.lang_am') }}
                </button>
                <button type="button" class="sub-tab" data-subtab="org-common">
                    <i class="bi bi-sliders me-1"></i>{{ __('settings.organization.lang_common') }}
                </button>
            </div>

            <!-- English -->
            <div id="subtab-org-en" class="subtab-content active">
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.name_en.label') }}</div>
                        <div class="setting-desc">{{ __('settings.organization.name_en.description') }}</div>
                    </div>
                    <div class="setting-control">
                        <input type="text" name="org_name_en" class="setting-input" value="{{ old('org_name_en', $setting->org_name_en) }}" placeholder="{{ __('settings.organization.name_en.placeholder') }}">
                    </div>
                </div>
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.address_en.label') }}</div>
                    </div>
                    <div class="setting-control">
                        <textarea name="org_address_en" class="setting-input" rows="2" placeholder="English address">{{ old('org_address_en', $setting->org_address_en) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Amharic -->
            <div id="subtab-org-am" class="subtab-content">
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.name_am.label') }}</div>
                        <div class="setting-desc">{{ __('settings.organization.name_am.description') }}</div>
                    </div>
                    <div class="setting-control">
                        <input type="text" name="org_name_am" class="setting-input" value="{{ old('org_name_am', $setting->org_name_am) }}" placeholder="{{ __('settings.organization.name_am.placeholder') }}">
                    </div>
                </div>
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.address_am.label') }}</div>
                    </div>
                    <div class="setting-control">
                        <textarea name="org_address_am" class="setting-input" rows="2" placeholder="የአማርኛ አድራሻ">{{ old('org_address_am', $setting->org_address_am) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Common -->
            <div id="subtab-org-common" class="subtab-content">
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.phone.label') }}</div>
                    </div>
                    <div class="setting-control">
                        <input type="text" name="org_phone" class="setting-input" value="{{ old('org_phone', $setting->org_phone) }}" placeholder="+251 11 123 4567">
                    </div>
                </div>
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.email.label') }}</div>
                    </div>
                    <div class="setting-control">
                        <input type="email" name="org_email" class="setting-input" value="{{ old('org_email', $setting->org_email) }}" placeholder="info@example.com">
                    </div>
                </div>
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.tin.label') }}</div>
                    </div>
                    <div class="setting-control">
                        <input type="text" name="org_tin" class="setting-input" value="{{ old('org_tin', $setting->org_tin) }}" placeholder="0001234567">
                    </div>
                </div>
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.logo.label') }}</div>
                        <div class="setting-desc">{{ __('settings.organization.logo.description') }}</div>
                    </div>
                    <div class="setting-control">
                        <div class="img-upload-row" id="logoUploadRow">
                            <div class="img-upload-thumb" id="logoThumb">
                                @if($setting->org_logo_path)
                                <img src="{{ $setting->logoUrl() }}" id="logoPreview">
                                @else
                                <i class="bi bi-image no-img-icon" id="logoNoImg"></i>
                                @endif
                            </div>
                            <div class="img-upload-meta">
                                <div class="img-upload-name" id="logoName">{{ $setting->org_logo_path ? basename($setting->org_logo_path) : __('settings.organization.no_image') }}</div>
                                <div class="img-upload-hint" id="logoHint">{{ __('settings.organization.logo.description') }}</div>
                                <div class="img-upload-actions" id="logoActions">
                                    <button type="button" class="img-upload-btn replace" onclick="document.getElementById('logoInput').click()">
                                        <i class="bi bi-arrow-repeat"></i> {{ $setting->org_logo_path ? __('settings.organization.replace') : __('settings.organization.choose') }}
                                    </button>
                                    @if($setting->org_logo_path)
                                    <button type="button" class="img-upload-btn remove" onclick="removeImage('logo')">
                                        <i class="bi bi-trash"></i> {{ __('settings.organization.remove') }}
                                    </button>
                                    @endif
                                </div>
                            </div>
                            <input type="file" name="org_logo" id="logoInput" class="img-upload-input" accept="image/png,image/jpeg,image/svg+xml" onchange="previewImage(this, 'logo')">
                            <input type="checkbox" name="remove_org_logo" id="removeLogoCheck" value="1" class="img-upload-input">
                        </div>
                    </div>
                </div>
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-name">{{ __('settings.organization.stamp.label') }}</div>
                        <div class="setting-desc">{{ __('settings.organization.stamp.description') }}</div>
                    </div>
                    <div class="setting-control">
                        <div class="img-upload-row" id="stampUploadRow">
                            <div class="img-upload-thumb" id="stampThumb">
                                @if($setting->org_stamp_path)
                                <img src="{{ $setting->stampUrl() }}" id="stampPreview">
                                @else
                                <i class="bi bi-stamp no-img-icon" id="stampNoImg"></i>
                                @endif
                            </div>
                            <div class="img-upload-meta">
                                <div class="img-upload-name" id="stampName">{{ $setting->org_stamp_path ? basename($setting->org_stamp_path) : __('settings.organization.no_image') }}</div>
                                <div class="img-upload-hint" id="stampHint">{{ __('settings.organization.stamp.description') }}</div>
                                <div class="img-upload-actions" id="stampActions">
                                    <button type="button" class="img-upload-btn replace" onclick="document.getElementById('stampInput').click()">
                                        <i class="bi bi-arrow-repeat"></i> {{ $setting->org_stamp_path ? __('settings.organization.replace') : __('settings.organization.choose') }}
                                    </button>
                                    @if($setting->org_stamp_path)
                                    <button type="button" class="img-upload-btn remove" onclick="removeImage('stamp')">
                                        <i class="bi bi-trash"></i> {{ __('settings.organization.remove') }}
                                    </button>
                                    @endif
                                </div>
                            </div>
                            <input type="file" name="org_stamp" id="stampInput" class="img-upload-input" accept="image/png,image/jpeg,image/svg+xml" onchange="previewImage(this, 'stamp')">
                            <input type="checkbox" name="remove_org_stamp" id="removeStampCheck" value="1" class="img-upload-input">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <hr class="save-divider">
        <button type="submit" class="btn btn-primary btn-save">{{ __('settings.buttons.save') }}</button>
    </form>
</div>

<script>
    // Tab switching
    const tabs = document.querySelectorAll('.tab');
    const tabContents = document.querySelectorAll('.tab-content');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            const targetTab = tab.dataset.tab;

            tabs.forEach(t => t.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));

            tab.classList.add('active');
            document.getElementById(targetTab).classList.add('active');
        });
    });

    // Penalty type handling
    const penaltyType = document.getElementById('penaltyType');
    const amountField = document.getElementById('amountField');
    const percentageField = document.getElementById('percentageField');

    function updateFields() {
        const type = penaltyType.value;

        if (type === 'percentage') {
            amountField.classList.add('d-none');
            percentageField.classList.remove('d-none');
        } else {
            amountField.classList.remove('d-none');
            percentageField.classList.add('d-none');
        }
    }

    penaltyType.addEventListener('change', updateFields);
    updateFields();

    // Enhanced Tiered Pricing Management
    const currencySymbol = '{{ $currency_symbol ?? 'ETB' }}';

    // Translations for JS-generated content
    const trans = {
        tierLabel: '{{ __('settings.pricing.tier_table.tier_label') }}',
        breakdownTitle: '{{ __('settings.pricing.calculator.breakdown_title') }}',
        moveUp: '{{ __('app.actions.move_up') ?? 'Move up' }}',
        moveDown: '{{ __('app.actions.move_down') ?? 'Move down' }}',
        removeTier: '{{ __('settings.pricing.slabs.min_required') }}',
    };

    // Tier container references
    const pricingSlabsPersonnelContainer = document.getElementById('pricingSlabsPersonnel');
    const pricingSlabsCompanyContainer = document.getElementById('pricingSlabsCompany');
    const pricingSlabsGovernmentContainer = document.getElementById('pricingSlabsGovernment');
    const pricingSlabsIndustryContainer = document.getElementById('pricingSlabsIndustry');
    const addSlabPersonnelBtn = document.getElementById('addSlabPersonnel');
    const addSlabCompanyBtn = document.getElementById('addSlabCompany');
    const addSlabGovernmentBtn = document.getElementById('addSlabGovernment');
    const addSlabIndustryBtn = document.getElementById('addSlabIndustry');

    /**
     * Get current slabs for a type
     */
    function getSlabs(type) {
        const containers = {
            personnel: pricingSlabsPersonnelContainer,
            company: pricingSlabsCompanyContainer,
            government: pricingSlabsGovernmentContainer,
            industry: pricingSlabsIndustryContainer,
        };
        const container = containers[type] || pricingSlabsPersonnelContainer;
        const rows = container.querySelectorAll('.tier-row[data-type="' + type + '"], .slab-row[data-type="' + type + '"]');
        const slabs = [];
        rows.forEach(row => {
            const limitInput = row.querySelector('input[name*="[limit]"]');
            const rateInput = row.querySelector('input[name*="[rate]"]');
            slabs.push({
                limit: limitInput.value ? parseFloat(limitInput.value) : null,
                rate: parseFloat(rateInput.value) || 0
            });
        });
        return slabs;
    }

    /**
     * Calculate tiered amount and breakdown
     */
    function calculateTieredAmount(consumption, slabs) {
        let amount = 0;
        let remaining = consumption;
        let previousLimit = 0;
        const breakdown = [];

        for (const slab of slabs) {
            const limit = slab.limit;
            const rate = slab.rate;

            if (limit === null) {
                const used = remaining;
                const cost = remaining * rate;
                amount += cost;
                breakdown.push({ tier: breakdown.length + 1, from: previousLimit, to: '∞', used, rate, cost });
                break;
            }

            const tierSize = limit - previousLimit;
            if (remaining <= 0) break;

            if (remaining <= tierSize) {
                const used = remaining;
                const cost = remaining * rate;
                amount += cost;
                breakdown.push({ tier: breakdown.length + 1, from: previousLimit, to: limit, used, rate, cost });
                break;
            }

            const cost = tierSize * rate;
            amount += cost;
            breakdown.push({ tier: breakdown.length + 1, from: previousLimit, to: limit, used: tierSize, rate, cost });
            remaining -= tierSize;
            previousLimit = limit;
        }

        return { amount: Math.round(amount * 100) / 100, breakdown };
    }

    /**
     * Update tier range displays based on current limits
     */
    function updateTierRanges(type) {
        const containers = {
            personnel: pricingSlabsPersonnelContainer,
            company: pricingSlabsCompanyContainer,
            government: pricingSlabsGovernmentContainer,
            industry: pricingSlabsIndustryContainer,
        };
        const container = containers[type] || pricingSlabsPersonnelContainer;
        const rows = container.querySelectorAll('.tier-row[data-type="' + type + '"], .slab-row[data-type="' + type + '"]');
        let previousLimit = 0;

        rows.forEach((row, index) => {
            const fromSpan = row.querySelector('.tier-range-from');
            const limitInput = row.querySelector('input[name*="[limit]"]');

            if (fromSpan) {
                // Calculate the 'from' value based on previous tier's limit
                const fromValue = index === 0 ? 0 : previousLimit;
                fromSpan.textContent = fromValue === 0 ? '0' : (fromValue + 1);
            }

            // Update previousLimit for next iteration
            const currentLimit = limitInput?.value ? parseFloat(limitInput.value) : null;
            if (currentLimit !== null) {
                previousLimit = currentLimit;
            }
        });
    }

    /**
     * Update calculator result
     */
    function updateCalculator(type) {
        const calculator = document.querySelector('.pricing-calculator[data-calculator-type="' + type + '"]');
        if (!calculator) return;

        const input = calculator.querySelector('.calc-consumption');
        const resultValue = calculator.querySelector('.calc-result-value');
        const breakdownDiv = calculator.querySelector('.calc-breakdown');

        const consumption = parseFloat(input.value) || 0;
        const slabs = getSlabs(type);
        const { amount, breakdown } = calculateTieredAmount(consumption, slabs);

        resultValue.textContent = currencySymbol + ' ' + amount.toFixed(2);

        if (consumption > 0 && breakdown.length > 0) {
            const breakdownItems = breakdown.map(b =>
                `<div class="calc-breakdown-line">
                    <span class="tier-name">${trans.tierLabel} ${b.tier}:</span>
                    <span class="muted">${b.used.toFixed(2)} m³</span>
                    <span class="sep">×</span>
                    <span class="muted">${currencySymbol} ${b.rate}</span>
                    <span class="sep">=</span>
                    <span class="cost">${currencySymbol} ${b.cost.toFixed(2)}</span>
                </div>`
            ).join('');
            breakdownDiv.innerHTML = `<div class="calc-breakdown-inner">
                <div class="calc-breakdown-title">${trans.breakdownTitle}</div>
                ${breakdownItems}
            </div>`;
        } else {
            breakdownDiv.innerHTML = '';
        }
    }

    /**
     * Create a new tier row
     */
    function createTierRow(type, index, limit = '', rate = 0.00) {
        const prefixes = {
            personnel: 'pricing_slabs_personnel',
            company: 'pricing_slabs_company',
            government: 'pricing_slabs_government',
            industry: 'pricing_slabs_industry',
        };
        const prefix = prefixes[type] || 'pricing_slabs_personnel';
        const row = document.createElement('div');
        row.className = 'tier-row';
        row.setAttribute('data-type', type);
        row.setAttribute('data-index', index);
        row.innerHTML = `
            <div class="tier-indicator">${index + 1}</div>
            <div class="tier-range">
                <span class="tier-range-from">0</span>
                <span class="arrow">→</span>
                <input type="number" step="0.01" name="${prefix}[${index}][limit]" class="form-control tier-limit-input" placeholder="∞" value="${limit}" >
                <span class="unit">m³</span>
            </div>
            <div class="tier-rate-section">
                <span class="rate-label">@</span>
                <div class="input-group">
                    <input type="number" step="0.01" name="${prefix}[${index}][rate]" class="form-control" value="${rate}" required>
                    <span class="input-group-text">${currencySymbol}/m³</span>
                </div>
            </div>
            <div class="tier-actions">
                <button type="button" class="btn-tier-move btn-tier-up" data-type="${type}" title="Move up">
                    <i class="bi bi-chevron-up"></i>
                </button>
                <button type="button" class="btn-tier-move btn-tier-down" data-type="${type}" title="Move down">
                    <i class="bi bi-chevron-down"></i>
                </button>
                <button type="button" class="btn-tier-remove remove-slab" data-type="${type}" title="Remove tier">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        return row;
    }

    /**
     * Reindex all tiers and update UI
     */
    function reindexAndUpdate(type) {
        const containers = {
            personnel: pricingSlabsPersonnelContainer,
            company: pricingSlabsCompanyContainer,
            government: pricingSlabsGovernmentContainer,
            industry: pricingSlabsIndustryContainer,
        };
        const container = containers[type] || pricingSlabsPersonnelContainer;
        const prefixes = {
            personnel: 'pricing_slabs_personnel',
            company: 'pricing_slabs_company',
            government: 'pricing_slabs_government',
            industry: 'pricing_slabs_industry',
        };
        const prefix = prefixes[type] || 'pricing_slabs_personnel';
        const rows = container.querySelectorAll('.tier-row[data-type="' + type + '"], .slab-row[data-type="' + type + '"]');

        rows.forEach((row, index) => {
            // Update indicator
            const indicator = row.querySelector('.tier-indicator');
            if (indicator) indicator.textContent = index + 1;

            // Update input names
            row.querySelectorAll('input').forEach(input => {
                const field = input.name.includes('[limit]') ? 'limit' : 'rate';
                input.name = `${prefix}[${index}][${field}]`;
            });

            // Update data-index
            row.setAttribute('data-index', index);

            // Update move buttons
            const upBtn = row.querySelector('.btn-tier-up');
            const downBtn = row.querySelector('.btn-tier-down');
            if (upBtn) upBtn.disabled = index === 0;
            if (downBtn) downBtn.disabled = index === rows.length - 1;
        });

        updateTierRanges(type);
        validateTierLimits(type);
    }

    /**
     * Move tier up or down
     */
    function moveTier(btn, direction) {
        const type = btn.getAttribute('data-type');
        const containers = {
            personnel: pricingSlabsPersonnelContainer,
            company: pricingSlabsCompanyContainer,
            government: pricingSlabsGovernmentContainer,
            industry: pricingSlabsIndustryContainer,
        };
        const container = containers[type] || pricingSlabsPersonnelContainer;
        const row = btn.closest('.tier-row') || btn.closest('.slab-row');
        const rows = Array.from(container.querySelectorAll('.tier-row[data-type="' + type + '"], .slab-row[data-type="' + type + ']"'));
        const currentIndex = rows.indexOf(row);

        if (direction === 'up' && currentIndex > 0) {
            container.insertBefore(row, rows[currentIndex - 1]);
        } else if (direction === 'down' && currentIndex < rows.length - 1) {
            container.insertBefore(row, rows[currentIndex + 2] || null);
        }

        reindexAndUpdate(type);
    }

    /**
     * Remove tier
     */
    function removeTier(btn) {
        const type = btn.getAttribute('data-type');
        const containers = {
            personnel: pricingSlabsPersonnelContainer,
            company: pricingSlabsCompanyContainer,
            government: pricingSlabsGovernmentContainer,
            industry: pricingSlabsIndustryContainer,
        };
        const container = containers[type] || pricingSlabsPersonnelContainer;
        const rows = container.querySelectorAll('.tier-row[data-type="' + type + '"], .slab-row[data-type="' + type + ']"');

        if (rows.length > 1) {
            btn.closest('.tier-row, .slab-row').remove();
            reindexAndUpdate(type);
        } else {
            alert(trans.removeTier);
        }
    }

    /**
     * Add new tier
     */
    function addTier(type) {
        const containers = {
            personnel: pricingSlabsPersonnelContainer,
            company: pricingSlabsCompanyContainer,
            government: pricingSlabsGovernmentContainer,
            industry: pricingSlabsIndustryContainer,
        };
        const container = containers[type] || pricingSlabsPersonnelContainer;
        const rows = container.querySelectorAll('.tier-row[data-type="' + type + '"], .slab-row[data-type="' + type + ']"');
        const index = rows.length;
        const newRow = createTierRow(type, index);
        container.appendChild(newRow);
        attachTierListeners(newRow);
        reindexAndUpdate(type);
    }

    /**
     * Attach all event listeners to a tier row
     */
    function attachTierListeners(row) {
        // Move buttons
        row.querySelectorAll('.btn-tier-up').forEach(btn => {
            btn.addEventListener('click', () => moveTier(btn, 'up'));
        });
        row.querySelectorAll('.btn-tier-down').forEach(btn => {
            btn.addEventListener('click', () => moveTier(btn, 'down'));
        });

        // Remove button
        row.querySelectorAll('.btn-tier-remove, .remove-slab').forEach(btn => {
            btn.addEventListener('click', () => removeTier(btn));
        });

        // Limit input - update ranges on change
        const limitInput = row.querySelector('input[name*="[limit]"]');
        if (limitInput) {
            limitInput.addEventListener('input', () => {
                const type = row.getAttribute('data-type');
                updateTierRanges(type);
                validateTierLimits(type);
            });
        }

        // Rate input - update summary on change
        const rateInput = row.querySelector('input[name*="[rate]"]');
        if (rateInput) {
            rateInput.addEventListener('input', () => {
                const type = row.getAttribute('data-type');
            });
        }
    }

    /**
     * Setup calculator
     */
    function setupCalculator(type) {
        const calculator = document.querySelector('.pricing-calculator[data-calculator-type="' + type + '"]');
        if (!calculator) return;

        const input = calculator.querySelector('.calc-consumption');
        if (input) {
            input.addEventListener('input', () => updateCalculator(type));
        }
    }

    /**
     * Validate tier limits are in ascending order
     */
    function validateTierLimits(type) {
        const containers = {
            personnel: pricingSlabsPersonnelContainer,
            company: pricingSlabsCompanyContainer,
            government: pricingSlabsGovernmentContainer,
            industry: pricingSlabsIndustryContainer,
        };
        const container = containers[type] || pricingSlabsPersonnelContainer;
        const rows = container.querySelectorAll('.tier-row[data-type="' + type + '"]');
        let previousLimit = 0;
        let isValid = true;

        rows.forEach((row, index) => {
            const limitInput = row.querySelector('.tier-limit-input');
            const limit = limitInput.value ? parseFloat(limitInput.value) : null;

            // Remove previous validation state
            limitInput.classList.remove('is-invalid');

            if (limit !== null && limit <= previousLimit) {
                limitInput.classList.add('is-invalid');
                isValid = false;
            }

            if (limit !== null) {
                previousLimit = limit;
            }
        });

        return isValid;
    }

    // Initialize
    addSlabPersonnelBtn.addEventListener('click', () => addTier('personnel'));
    addSlabCompanyBtn.addEventListener('click', () => addTier('company'));
    addSlabGovernmentBtn.addEventListener('click', () => addTier('government'));
    addSlabIndustryBtn.addEventListener('click', () => addTier('industry'));

    // Attach listeners to existing rows
    document.querySelectorAll('.tier-row, .slab-row').forEach(attachTierListeners);

    // Setup calculators
    setupCalculator('personnel');
    setupCalculator('company');
    setupCalculator('government');
    setupCalculator('industry');

    // Initial updates
    ['personnel', 'company', 'government', 'industry'].forEach(type => {
        updateTierRanges(type);
    });

    function activateSubtab(tabButtons, tabPanels, activeButton, panelId) {
        tabButtons.forEach(btn => {
            btn.classList.remove('active');
            btn.setAttribute('aria-selected', 'false');
        });
        tabPanels.forEach(panel => panel.classList.remove('active'));
        activeButton.classList.add('active');
        activeButton.setAttribute('aria-selected', 'true');
        const panel = document.getElementById('subtab-' + panelId);
        if (panel) {
            panel.classList.add('active');
        }
    }

    // Sub-tab switching — pricing panel only
    const pricingTabEl = document.getElementById('pricing');
    if (pricingTabEl) {
        const pricingSubTabs = pricingTabEl.querySelectorAll('.sub-tab');
        const pricingSubtabContents = pricingTabEl.querySelectorAll('.subtab-content');

        pricingSubTabs.forEach(subTab => {
            subTab.addEventListener('click', () => {
                activateSubtab(pricingSubTabs, pricingSubtabContents, subTab, subTab.dataset.subtab);
            });
        });
    }

    // Organization sub-tabs
    const orgTabEl = document.getElementById('organization');
    if (orgTabEl) {
        const orgSubTabs = orgTabEl.querySelectorAll('.sub-tab');
        const orgSubtabContents = orgTabEl.querySelectorAll('.subtab-content');

        orgSubTabs.forEach(subTab => {
            subTab.addEventListener('click', () => {
                activateSubtab(orgSubTabs, orgSubtabContents, subTab, subTab.dataset.subtab);
            });
        });
    }

    // ── Field Ops toggle label ────────────────────────────────────────────
    const manualEntryToggle = document.getElementById('allow_manual_meter_entry');
    const manualEntryLabel  = document.getElementById('manualEntryLabel');
    if (manualEntryToggle && manualEntryLabel) {
        const labelEnabled  = '{{ __('settings.field_ops.manual_entry.enabled') }}';
        const labelDisabled = '{{ __('settings.field_ops.manual_entry.disabled') }}';
        manualEntryToggle.addEventListener('change', function () {
            manualEntryLabel.textContent = this.checked ? labelEnabled : labelDisabled;
        });
    }

    const meterPhotoToggle = document.getElementById('require_meter_photo');
    const meterPhotoLabel  = document.getElementById('meterPhotoLabel');
    if (meterPhotoToggle && meterPhotoLabel) {
        const labelEnabled  = '{{ __('settings.field_ops.meter_photo.enabled') }}';
        const labelDisabled = '{{ __('settings.field_ops.meter_photo.disabled') }}';
        meterPhotoToggle.addEventListener('change', function () {
            meterPhotoLabel.textContent = this.checked ? labelEnabled : labelDisabled;
        });
    }

    const storePhotosToggle = document.getElementById('store_meter_photos');
    const storePhotosLabel  = document.getElementById('storePhotosLabel');
    if (storePhotosToggle && storePhotosLabel) {
        const labelEnabled  = '{{ __('settings.field_ops.store_photos.enabled') }}';
        const labelDisabled = '{{ __('settings.field_ops.store_photos.disabled') }}';
        storePhotosToggle.addEventListener('change', function () {
            storePhotosLabel.textContent = this.checked ? labelEnabled : labelDisabled;
        });
    }

    // ── Image upload preview & remove ─────────────────────────────────────
    function previewImage(input, type) {
        const thumb = document.getElementById(type + 'Thumb');
        const nameEl = document.getElementById(type + 'Name');
        const removeCheck = document.getElementById('remove' + type.charAt(0).toUpperCase() + type.slice(1) + 'Check');
        const actions = document.getElementById(type + 'Actions');

        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                // Replace icon or existing img with new img
                thumb.innerHTML = `<img src="${e.target.result}" id="${type}Preview">`;
                nameEl.textContent = file.name;
            };
            reader.readAsDataURL(file);
            if (removeCheck) removeCheck.checked = false;

            // Update buttons to Replace + Remove
            const replaceText = '{{ __('settings.organization.replace') }}';
            actions.innerHTML = `
                <button type="button" class="img-upload-btn replace" onclick="document.getElementById('${type}Input').click()">
                    <i class="bi bi-arrow-repeat"></i> ${replaceText}
                </button>
                <button type="button" class="img-upload-btn remove" onclick="removeImage('${type}')">
                    <i class="bi bi-trash"></i> {{ __('settings.organization.remove') }}
                </button>
            `;
        }
    }

    function removeImage(type) {
        const thumb = document.getElementById(type + 'Thumb');
        const nameEl = document.getElementById(type + 'Name');
        const input = document.getElementById(type + 'Input');
        const removeCheck = document.getElementById('remove' + type.charAt(0).toUpperCase() + type.slice(1) + 'Check');
        const actions = document.getElementById(type + 'Actions');
        const noImageText = '{{ __('settings.organization.no_image') }}';
        const iconClass = type === 'logo' ? 'bi-image' : 'bi-stamp';

        thumb.innerHTML = `<i class="bi ${iconClass} no-img-icon" id="${type}NoImg"></i>`;
        nameEl.textContent = noImageText;
        input.value = '';
        if (removeCheck) removeCheck.checked = true;

        // Update buttons back to Choose only
        const chooseText = '{{ __('settings.organization.choose') }}';
        actions.innerHTML = `
            <button type="button" class="img-upload-btn replace" onclick="document.getElementById('${type}Input').click()">
                <i class="bi bi-arrow-repeat"></i> ${chooseText}
            </button>
        `;
    }

    // Enterprise-grade form submission
    const settingsForm = document.querySelector('form[action="{{ route('settings.update') }}"]');
    if (settingsForm) {
        window.formHandler.init(settingsForm, {
            debounceMs: 500,
            loadingText: 'Saving settings...',
            successMessage: 'Settings saved successfully'
        });
    }
</script>
@endsection
