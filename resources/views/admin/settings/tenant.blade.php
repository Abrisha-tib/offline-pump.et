@extends('layouts.app')

@section('title', 'Tenant Settings')
@section('page-title', 'Tenant Settings')

@section('actions')
    <button onclick="refreshSettings()" class="btn btn-sm btn-outline-secondary">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-1" viewBox="0 0 16 16">
            <path d="M11.534 7h3.932a.25.25 0 0 1 .192.41l-1.966 2.36a.25.25 0 0 1-.384 0l-1.966-2.36a.25.25 0 0 1 .192-.41zm-11 2h3.932a.25.25 0 0 0 .192-.41L2.692 6.23a.25.25 0 0 0-.384 0L.342 8.59A.25.25 0 0 0 .534 9z"/>
            <path fill-rule="evenodd" d="M8 3c-1.552 0-2.94.707-3.857 1.818a.5.5 0 1 1-.771-.636A6.002 6.002 0 0 1 13.917 7H12.9A5.002 5.002 0 0 0 8 3zM3.1 9a5.002 5.002 0 0 0 8.757 2.182.5.5 0 1 1 .771.636A6.002 6.002 0 0 1 2.083 9H3.1z"/>
        </svg>
        Refresh
    </button>
    <button onclick="showAuditLog()" class="btn btn-sm btn-outline-info">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-1" viewBox="0 0 16 16">
            <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
            <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
        </svg>
        Audit Log
    </button>
@endsection

@section('content')
<style>
    .settings-container {
        background: white;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        overflow: hidden;
    }

    .settings-header {
        background: #f8f9fa;
        padding: 1.5rem;
        border-bottom: 1px solid #dee2e6;
    }

    .settings-category {
        border-bottom: 1px solid #dee2e6;
    }

    .settings-category:last-child {
        border-bottom: none;
    }

    .category-header {
        background: #f8f9fa;
        padding: 1rem 1.5rem;
        font-weight: 600;
        color: #495057;
        border-bottom: 1px solid #dee2e6;
    }

    .setting-row {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #f1f3f5;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .setting-row:last-child {
        border-bottom: none;
    }

    .setting-info {
        flex: 1;
    }

    .setting-label {
        font-weight: 500;
        color: #212529;
        margin-bottom: 0.25rem;
    }

    .setting-key {
        font-family: 'Courier New', monospace;
        font-size: 0.85rem;
        color: #6c757d;
        background: #f8f9fa;
        padding: 0.125rem 0.375rem;
        border-radius: 3px;
    }

    .setting-description {
        font-size: 0.875rem;
        color: #6c757d;
        margin-top: 0.25rem;
    }

    .setting-value {
        min-width: 200px;
        text-align: right;
    }

    .override-badge {
        background: #28a745;
        color: white;
        font-size: 0.7rem;
        padding: 0.125rem 0.375rem;
        border-radius: 3px;
        margin-left: 0.5rem;
    }

    .platform-badge {
        background: #6c757d;
        color: white;
        font-size: 0.7rem;
        padding: 0.125rem 0.375rem;
        border-radius: 3px;
        margin-left: 0.5rem;
    }

    .hard-cap-badge {
        background: #dc3545;
        color: white;
        font-size: 0.7rem;
        padding: 0.125rem 0.375rem;
        border-radius: 3px;
        margin-left: 0.5rem;
    }

    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255,255,255,0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
    }

    .modal-content {
        background: white;
        border-radius: 8px;
        max-width: 600px;
        width: 90%;
        max-height: 80vh;
        overflow-y: auto;
    }

    .modal-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #dee2e6;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-body {
        padding: 1.5rem;
    }

    .audit-item {
        padding: 0.75rem;
        border-bottom: 1px solid #f1f3f5;
    }

    .audit-item:last-child {
        border-bottom: none;
    }
</style>

<div class="settings-container">
    <div class="settings-header">
        <h5 class="mb-0">Tenant Settings</h5>
        <p class="text-muted mb-0 mt-1">Manage your tenant-specific settings. Override platform defaults to customize your operational limits.</p>
    </div>

    <div id="settingsContent">
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    </div>
</div>

<div id="loadingOverlay" class="loading-overlay" style="display: none;">
    <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
    </div>
</div>

<div id="auditModal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h6 class="mb-0">Settings Audit Log</h6>
            <button onclick="closeAuditLog()" class="btn btn-sm btn-close">&times;</button>
        </div>
        <div class="modal-body" id="auditContent">
            <div class="text-center py-3">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let settingsData = {};
let hardCaps = {};

// Settings categories for organization
const settingsCategories = {
    'Payments': ['PAYMENT_DAILY_QUOTA', 'PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD'],
    'Bills': ['BILL_DAILY_QUOTA', 'BILL_VOIDING_APPROVAL_THRESHOLD'],
    'Meter Readings': ['METER_READING_ANOMALY_THRESHOLD', 'METER_READING_DAILY_QUOTA'],
    'Customer Import': ['CUSTOMER_IMPORT_MAX_ROWS', 'CUSTOMER_IMPORT_RATE_ATTEMPTS', 'CUSTOMER_IMPORT_RATE_MINUTES', 'CUSTOMER_IMPORT_ANOMALY_THRESHOLD', 'CUSTOMER_IMPORT_ANOMALY_WINDOW_MINUTES'],
    'Customer Creation': ['CUSTOMER_CREATION_RATE_ATTEMPTS', 'CUSTOMER_CREATION_RATE_MINUTES', 'CUSTOMER_CREATION_ANOMALY_THRESHOLD', 'CUSTOMER_CREATION_ANOMALY_WINDOW_MINUTES'],
    'Customer Deletion': ['CUSTOMER_DELETION_RATE_ATTEMPTS', 'CUSTOMER_DELETION_RATE_MINUTES', 'CUSTOMER_DELETION_ANOMALY_THRESHOLD', 'CUSTOMER_DELETION_ANOMALY_WINDOW_MINUTES', 'CUSTOMERS_DAILY_DELETION_QUOTA', 'CUSTOMER_BULK_DELETE_SOFT_THRESHOLD'],
    'Customer Bulk Delete': ['CUSTOMER_BULK_DELETE_MAX_IDS', 'CUSTOMER_BULK_DELETE_RATE_ATTEMPTS', 'CUSTOMER_BULK_DELETE_RATE_MINUTES', 'CUSTOMER_BULK_DELETE_ANOMALY_THRESHOLD', 'CUSTOMER_BULK_DELETE_ANOMALY_WINDOW_MINUTES'],
    'IP Rate Limiting': ['IP_RATE_LIMIT_MAX_REQUESTS', 'IP_RATE_LIMIT_DECAY_MINUTES'],
    'Anomaly Detection': ['ANOMALY_MAX_ACCOUNTS_PER_IP', 'ANOMALY_MAX_ACTIONS_PER_MINUTE', 'ANOMALY_PATTERN_WINDOW_MINUTES'],
    'Session Monitoring': ['SESSION_MAX_CONCURRENT', 'SESSION_TIMEOUT_MINUTES', 'SESSION_MAX_LOGIN_ATTEMPTS'],
    'IP Reputation': ['IP_REPUTATION_ENABLED', 'IP_REPUTATION_MAX_VIOLATIONS', 'IP_REPUTATION_BLOCK_DURATION_HOURS'],
    'Device Tracking': ['MAX_DEVICES_PER_USER', 'DEVICE_TRACKING_ENABLED']
};

async function loadSettings() {
    try {
        const response = await fetch('{{ route('tenant.settings.index') }}');
        const data = await response.json();
        settingsData = data.settings;
        
        // Load hard caps
        const capsResponse = await fetch('{{ route('tenant.settings.hard-caps') }}');
        const capsData = await capsResponse.json();
        hardCaps = capsData.hard_caps;
        
        renderSettings();
    } catch (error) {
        console.error('Error loading settings:', error);
        document.getElementById('settingsContent').innerHTML = `
            <div class="alert alert-danger m-3">
                Failed to load settings. Please try again.
            </div>
        `;
    }
}

function renderSettings() {
    const container = document.getElementById('settingsContent');
    let html = '';

    for (const [category, keys] of Object.entries(settingsCategories)) {
        const categorySettings = keys.filter(key => settingsData[key] !== undefined);
        if (categorySettings.length === 0) continue;

        html += `
            <div class="settings-category">
                <div class="category-header">${category}</div>
        `;

        categorySettings.forEach(key => {
            const value = settingsData[key];
            const platformValue = getPlatformDefault(key);
            const hasOverride = value !== platformValue;
            const isHardCap = hardCaps[key] !== undefined;
            
            html += `
                <div class="setting-row">
                    <div class="setting-info">
                        <div class="setting-label">
                            ${formatSettingName(key)}
                            ${hasOverride ? '<span class="override-badge">CUSTOM</span>' : '<span class="platform-badge">PLATFORM</span>'}
                            ${isHardCap ? '<span class="hard-cap-badge">HARD CAP</span>' : ''}
                        </div>
                        <div class="setting-key">${key}</div>
                        <div class="setting-description">
                            Platform: ${platformValue} | Current: ${value}
                            ${isHardCap ? ` | Max: ${hardCaps[key]}` : ''}
                        </div>
                    </div>
                    <div class="setting-value">
                        ${hasOverride ? `
                            <button onclick="revertSetting('${key}')" class="btn btn-sm btn-outline-danger">
                                Revert
                            </button>
                        ` : `
                            <button onclick="editSetting('${key}')" class="btn btn-sm btn-outline-primary" ${isHardCap ? 'disabled' : ''}>
                                ${isHardCap ? 'Locked' : 'Override'}
                            </button>
                        `}
                    </div>
                </div>
            `;
        });

        html += `</div>`;
    }

    container.innerHTML = html;
}

function getPlatformDefault(key) {
    const defaults = {
        'PAYMENT_DAILY_QUOTA': 50,
        'PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD': 1000,
        'BILL_DAILY_QUOTA': 30,
        'BILL_VOIDING_APPROVAL_THRESHOLD': 1000,
        'METER_READING_ANOMALY_THRESHOLD': 20,
        'METER_READING_DAILY_QUOTA': 100,
        'CUSTOMER_IMPORT_MAX_ROWS': 50,
        'CUSTOMER_IMPORT_RATE_ATTEMPTS': 2,
        'CUSTOMER_IMPORT_RATE_MINUTES': 1,
        'CUSTOMER_IMPORT_ANOMALY_THRESHOLD': 5,
        'CUSTOMER_IMPORT_ANOMALY_WINDOW_MINUTES': 60,
        'CUSTOMER_CREATION_RATE_ATTEMPTS': 5,
        'CUSTOMER_CREATION_RATE_MINUTES': 1,
        'CUSTOMER_CREATION_ANOMALY_THRESHOLD': 5,
        'CUSTOMER_CREATION_ANOMALY_WINDOW_MINUTES': 60,
        'CUSTOMER_DELETION_RATE_ATTEMPTS': 3,
        'CUSTOMER_DELETION_RATE_MINUTES': 10,
        'CUSTOMER_DELETION_ANOMALY_THRESHOLD': 5,
        'CUSTOMER_DELETION_ANOMALY_WINDOW_MINUTES': 60,
        'CUSTOMERS_DAILY_DELETION_QUOTA': 50,
        'CUSTOMER_BULK_DELETE_SOFT_THRESHOLD': 10,
        'CUSTOMER_BULK_DELETE_MAX_IDS': 3,
        'CUSTOMER_BULK_DELETE_RATE_ATTEMPTS': 15,
        'CUSTOMER_BULK_DELETE_RATE_MINUTES': 1,
        'CUSTOMER_BULK_DELETE_ANOMALY_THRESHOLD': 3,
        'CUSTOMER_BULK_DELETE_ANOMALY_WINDOW_MINUTES': 60,
        'IP_RATE_LIMIT_MAX_REQUESTS': 1000,
        'IP_RATE_LIMIT_DECAY_MINUTES': 1,
        'ANOMALY_MAX_ACCOUNTS_PER_IP': 5,
        'ANOMALY_MAX_ACTIONS_PER_MINUTE': 30,
        'ANOMALY_PATTERN_WINDOW_MINUTES': 5,
        'SESSION_MAX_CONCURRENT': 3,
        'SESSION_TIMEOUT_MINUTES': 60,
        'SESSION_MAX_LOGIN_ATTEMPTS': 10,
        'IP_REPUTATION_ENABLED': true,
        'IP_REPUTATION_MAX_VIOLATIONS': 10,
        'IP_REPUTATION_BLOCK_DURATION_HOURS': 24,
        'MAX_DEVICES_PER_USER': 5,
        'DEVICE_TRACKING_ENABLED': true
    };
    return defaults[key] || 'N/A';
}

function formatSettingName(key) {
    return key
        .replace(/_/g, ' ')
        .replace(/\b\w/g, l => l.toUpperCase());
}

async function editSetting(key) {
    const currentValue = settingsData[key];
    const platformValue = getPlatformDefault(key);
    const hardCap = hardCaps[key];
    
    let newValue = prompt(`Enter new value for ${key}:\nPlatform default: ${platformValue}${hardCap ? `\nHard cap: ${hardCap}` : ''}`, currentValue);
    
    if (newValue === null || newValue === currentValue) return;
    
    // Validate against hard cap
    if (hardCap !== undefined) {
        const numValue = parseFloat(newValue);
        const numCap = parseFloat(hardCap);
        if (!isNaN(numValue) && !isNaN(numCap) && numValue > numCap) {
            showError(`Value cannot exceed hard cap of ${hardCap}`);
            return;
        }
    }
    
    showLoading();
    try {
        const response = await fetch('{{ route('tenant.settings.update') }}', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                key: key,
                value: newValue
            })
        });

        if (response.ok) {
            showSuccess('Setting updated successfully');
            loadSettings(); // Reload settings
        } else {
            const data = await response.json();
            showError(data.message || 'Failed to update setting');
        }
    } catch (error) {
        console.error('Error updating setting:', error);
        showError('Failed to update setting');
    } finally {
        hideLoading();
    }
}

async function revertSetting(key) {
    if (!confirm('Revert this setting to platform default?')) return;
    
    showLoading();
    try {
        const response = await fetch(`{{ route('tenant.settings.destroy', ['key' => ':key']) }}`.replace(':key', key), {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        if (response.ok) {
            showSuccess('Setting reverted to platform default');
            loadSettings(); // Reload settings
        } else {
            showError('Failed to revert setting');
        }
    } catch (error) {
        console.error('Error reverting setting:', error);
        showError('Failed to revert setting');
    } finally {
        hideLoading();
    }
}

async function showAuditLog() {
    document.getElementById('auditModal').style.display = 'flex';
    
    try {
        const response = await fetch('{{ route('tenant.settings.audit') }}');
        const data = await response.json();
        
        const container = document.getElementById('auditContent');
        if (data.audit_logs.length === 0) {
            container.innerHTML = '<div class="text-center text-muted py-3">No audit logs found</div>';
            return;
        }
        
        let html = '';
        data.audit_logs.forEach(log => {
            html += `
                <div class="audit-item">
                    <div class="fw-bold">${log.action}</div>
                    <div class="text-muted small">
                        ${new Date(log.created_at).toLocaleString()} | User: ${log.user_id}
                    </div>
                    <div class="small">
                        ${log.meta?.old_value !== undefined ? `Old: ${log.meta.old_value}` : ''}
                        ${log.meta?.new_value !== undefined ? ` | New: ${log.meta.new_value}` : ''}
                    </div>
                </div>
            `;
        });
        
        container.innerHTML = html;
    } catch (error) {
        console.error('Error loading audit log:', error);
        document.getElementById('auditContent').innerHTML = `
            <div class="alert alert-danger">
                Failed to load audit log. Please try again.
            </div>
        `;
    }
}

function closeAuditLog() {
    document.getElementById('auditModal').style.display = 'none';
}

function refreshSettings() {
    showLoading();
    loadSettings().finally(() => hideLoading());
}

function showLoading() {
    document.getElementById('loadingOverlay').style.display = 'flex';
}

function hideLoading() {
    document.getElementById('loadingOverlay').style.display = 'none';
}

function showSuccess(message) {
    const alert = document.createElement('div');
    alert.className = 'alert alert-success';
    alert.textContent = message;
    alert.style.position = 'fixed';
    alert.style.top = '20px';
    alert.style.right = '20px';
    alert.style.zIndex = '10000';
    document.body.appendChild(alert);
    setTimeout(() => alert.remove(), 3000);
}

function showError(message) {
    const alert = document.createElement('div');
    alert.className = 'alert alert-danger';
    alert.textContent = message;
    alert.style.position = 'fixed';
    alert.style.top = '20px';
    alert.style.right = '20px';
    alert.style.zIndex = '10000';
    document.body.appendChild(alert);
    setTimeout(() => alert.remove(), 5000);
}

// Load settings on page load
loadSettings();
</script>
@endsection
