<?php $__env->startSection('title', 'Platform Settings'); ?>
<?php $__env->startSection('page-title', 'Platform Global Settings'); ?>

<?php $__env->startSection('actions'); ?>
    <button onclick="refreshSettings()" class="btn btn-sm btn-outline-secondary">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-1" viewBox="0 0 16 16">
            <path d="M11.534 7h3.932a.25.25 0 0 1 .192.41l-1.966 2.36a.25.25 0 0 1-.384 0l-1.966-2.36a.25.25 0 0 1 .192-.41zm-11 2h3.932a.25.25 0 0 0 .192-.41L2.692 6.23a.25.25 0 0 0-.384 0L.342 8.59A.25.25 0 0 0 .534 9z"/>
            <path fill-rule="evenodd" d="M8 3c-1.552 0-2.94.707-3.857 1.818a.5.5 0 1 1-.771-.636A6.002 6.002 0 0 1 13.917 7H12.9A5.002 5.002 0 0 0 8 3zM3.1 9a5.002 5.002 0 0 0 8.757 2.182.5.5 0 1 1 .771.636A6.002 6.002 0 0 1 2.083 9H3.1z"/>
        </svg>
        Refresh
    </button>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<style>
    /* Platform Settings - Matching App Design System */
    .db-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .db-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.1rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fafbfc;
        border-radius: 10px 10px 0 0;
    }
    .db-card-title {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .db-card-body { padding: 0; }

    /* Sidebar Navigation Layout */
    .settings-layout {
        display: flex;
        min-height: 500px;
    }

    .settings-sidebar {
        width: 250px;
        background: #f8fafc;
        border-right: 1px solid #e2e8f0;
        padding: 1rem 0;
        flex-shrink: 0;
    }

    .settings-content {
        flex: 1;
        padding: 1.5rem;
        overflow-x: auto;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .db-card-header {
            display: none;
        }

        .settings-layout {
            flex-direction: column;
        }

        .settings-sidebar {
            width: 100%;
            border-right: none;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem;
        }

        .mobile-category-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.9rem;
            background: white;
            margin-bottom: 1rem;
        }

        .sidebar-group,
        .sidebar-group-title,
        .sidebar-item {
            display: none;
        }

        .settings-content {
            padding: 1rem;
        }

        .settings-table {
            display: block;
        }

        .settings-table thead {
            display: none;
        }

        .settings-table tbody {
            display: block;
        }

        .settings-table tr {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: white;
            padding: 0.75rem;
        }

        .settings-table td {
            display: block;
            padding: 0;
            border-bottom: none;
            text-align: left;
        }

        .settings-table td::before {
            display: none;
        }

        .settings-table td:first-child {
            flex: 1;
            padding-right: 0.5rem;
        }

        .settings-table td:nth-child(2) {
            display: none;
        }

        .settings-table td:nth-child(3) {
            flex: 0 0 auto;
        }

        .settings-table td:nth-child(4) {
            display: none;
        }

        .setting-value-input {
            width: 100px;
        }

        .setting-name-cell {
            font-size: 0.85rem;
        }

        .hard-cap-badge {
            font-size: 0.6rem;
            padding: 0.1rem 0.3rem;
        }
    }

    /* Tablet Responsive */
    @media (min-width: 769px) and (max-width: 1024px) {
        .settings-sidebar {
            width: 200px;
        }

        .settings-content {
            padding: 1rem;
        }

        .setting-value-input {
            width: 100px;
        }
    }

    .sidebar-group {
        margin-bottom: 1rem;
    }

    .sidebar-group-title {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #94a3b8;
        padding: 0.5rem 1rem;
        margin-bottom: 0.25rem;
    }

    .sidebar-item {
        padding: 0.6rem 1rem;
        cursor: pointer;
        transition: all 0.2s;
        border-left: 3px solid transparent;
        font-size: 0.85rem;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .sidebar-item:hover {
        background: #f1f5f9;
        color: #334155;
    }

    .sidebar-item.active {
        background: white;
        color: #0f4c81;
        border-left-color: #0f4c81;
        font-weight: 600;
    }

    .sidebar-item-icon {
        font-size: 0.9rem;
        opacity: 0.7;
    }

    .main-group-item {
        font-weight: 600;
        color: #1e293b;
    }

    .group-badge {
        background: #3b82f6;
        color: white;
        font-size: 0.6rem;
        font-weight: 700;
        padding: 0.125rem 0.375rem;
        border-radius: 4px;
        margin-left: auto;
        letter-spacing: 0.05em;
    }

    /* Settings Table - Enterprise Design */
    .settings-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        background: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }
    .settings-table th {
        background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        padding: 1rem 1.25rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.75rem;
        color: #475569;
        border-bottom: 1px solid #e2e8f0;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        position: relative;
    }
    .settings-table th:first-child {
        border-top-left-radius: 8px;
    }
    .settings-table th:last-child {
        border-top-right-radius: 8px;
    }
    .settings-table td {
        padding: 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        transition: background-color 0.15s ease;
    }
    .settings-table tr:hover td {
        background-color: #f8fafc;
    }
    .settings-table tr:last-child td {
        border-bottom: none;
    }
    .settings-table tr:last-child td:first-child {
        border-bottom-left-radius: 8px;
    }
    .settings-table tr:last-child td:last-child {
        border-bottom-right-radius: 8px;
    }

    .setting-name-cell {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.875rem;
        margin-bottom: 0.375rem;
        letter-spacing: 0.01em;
    }
    .setting-desc-cell {
        font-size: 0.8rem;
        color: #64748b;
        line-height: 1.5;
        font-weight: 400;
    }

    .setting-value-input {
        padding: 0.625rem 0.875rem;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.875rem;
        width: 140px;
        font-weight: 500;
        color: #1e293b;
        background: white;
        transition: all 0.2s ease;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }
    .setting-value-input:hover {
        border-color: #cbd5e1;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
    }
    .setting-value-input:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1), 0 2px 4px rgba(0, 0, 0, 0.08);
    }

    /* Toggle Switch for Boolean Values */
    .toggle-switch {
        position: relative;
        width: 40px;
        height: 20px;
    }
    .toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #cbd5e1;
        transition: 0.3s;
        border-radius: 20px;
    }
    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 16px;
        width: 16px;
        left: 2px;
        bottom: 2px;
        background-color: white;
        transition: 0.3s;
        border-radius: 50%;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    }
    .toggle-switch input:checked + .toggle-slider {
        background-color: #3b82f6;
    }
    .toggle-switch input:checked + .toggle-slider:before {
        transform: translateX(20px);
    }
    .toggle-switch input:focus + .toggle-slider {
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
    }

    .hard-cap-badge {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
        font-size: 0.65rem;
        font-weight: 700;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        white-space: nowrap;
        letter-spacing: 0.05em;
        box-shadow: 0 1px 2px rgba(239, 68, 68, 0.3);
    }

    .type-badge {
        background: #f1f5f9;
        color: #64748b;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        white-space: nowrap;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255,255,255,0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .toast {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        font-weight: 500;
        z-index: 10000;
        animation: slideIn 0.3s ease;
    }
    .toast-success {
        background: #dcfce7;
        border: 1px solid #bbf7d0;
        color: #166534;
    }
    .toast-error {
        background: #fee2e2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
</style>

<div class="db-card">
    <div class="db-card-header">
        <div class="db-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
            </svg>
            Platform Global Settings
        </div>
        <button onclick="saveCategorySettings()" class="btn btn-primary btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-1" viewBox="0 0 16 16">
                <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
            </svg>
            Save <span id="saveButtonText">Settings</span>
        </button>
    </div>

    <div class="db-card-body">
        <div class="settings-layout">
            <div class="settings-sidebar" id="settingsSidebar">
                <!-- Sidebar navigation will be rendered here -->
            </div>
            <div class="settings-content">
                <div id="settingsContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="loadingOverlay" class="loading-overlay" style="display: none;">
    <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
    </div>
</div>

<script>
let settingsData = {};
let settingsMetadata = {};
let hardCapKeys = [];
let activeTab = 'Payments';

// Settings categories for organization (will be loaded from API)
let settingsCategories = {};
let categoryGroups = {};

async function loadMetadata() {
    try {
        const response = await fetch('<?php echo e(route('super.settings.platform.settings-metadata')); ?>');
        const data = await response.json();
        settingsMetadata = data.metadata;
        hardCapKeys = data.hard_caps;
        console.log('Loaded metadata:', settingsMetadata);

        // Build categories from metadata with proper grouping
        const apiCategories = data.categories;
        settingsCategories = {};
        categoryGroups = {};
        
        // Define main groups and their subcategories
        const mainGroups = {
            'Billing Operations': {
                icon: 'bi-receipt',
                subcategories: ['payments', 'bills', 'meter_readings']
            },
            'Customer Operations': {
                icon: 'bi-people',
                subcategories: ['customer_import', 'customer_creation', 'customer_deletion', 'customer_bulk_delete']
            },
            'Security': {
                icon: 'bi-shield-lock',
                subcategories: ['anomaly_detection', 'ip_reputation', 'automated_timing', 'time_based_anomaly', 'access_control', 'rate_limiting', 'security_policies']
            },
            'Platform': {
                icon: 'bi-gear',
                subcategories: ['super_admin_bulk_delete', 'super_admin_user_creation', 'super_admin_user_deletion']
            }
        };
        
        // Build the category structure
        for (const [groupName, groupData] of Object.entries(mainGroups)) {
            categoryGroups[groupName] = [];
            
            // Collect all keys for subcategories in this group
            const allKeys = [];
            for (const subcat of groupData.subcategories) {
                if (apiCategories[subcat]) {
                    allKeys.push(...apiCategories[subcat]);
                    // Add subcategory as a tab within the group
                    const subcatName = subcat.split('_').map(word => 
                        word.charAt(0).toUpperCase() + word.slice(1)
                    ).join(' ');
                    categoryGroups[groupName].push(subcatName);
                    settingsCategories[subcatName] = apiCategories[subcat];
                }
            }
            
            // Create combined view for the main group (shows all settings in the group)
            settingsCategories[groupName] = allKeys;
            categoryGroups[groupName].unshift(groupName); // Add main group view first
        }
        
        // Set default active tab
        const firstCategory = Object.keys(settingsCategories)[0];
        if (firstCategory) {
            activeTab = firstCategory;
        }
    } catch (error) {
        console.error('Error loading metadata:', error);
        // Fallback to hardcoded structure if API fails
        // Individual subcategories
        settingsCategories = {
            'Payments': ['PAYMENT_DAILY_QUOTA', 'PAYMENT_DAILY_QUOTA_TENANT', 'PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD'],
            'Bills': ['BILL_DAILY_QUOTA', 'BILL_DAILY_QUOTA_TENANT', 'BILL_MANUAL_CREATION_APPROVAL_THRESHOLD', 'BILL_VOIDING_APPROVAL_THRESHOLD'],
            'Meter Readings': ['METER_READING_ANOMALY_THRESHOLD', 'METER_READING_DAILY_QUOTA', 'METER_READING_DAILY_QUOTA_TENANT'],
            'Customer Import': ['CUSTOMER_IMPORT_MAX_ROWS', 'CUSTOMER_IMPORT_RATE_ATTEMPTS', 'CUSTOMER_IMPORT_RATE_MINUTES', 'CUSTOMER_IMPORT_ANOMALY_THRESHOLD', 'CUSTOMER_IMPORT_ANOMALY_WINDOW_MINUTES'],
            'Customer Creation': ['CUSTOMER_CREATION_RATE_ATTEMPTS', 'CUSTOMER_CREATION_RATE_MINUTES', 'CUSTOMER_CREATION_ANOMALY_THRESHOLD', 'CUSTOMER_CREATION_ANOMALY_WINDOW_MINUTES'],
            'Customer Deletion': ['CUSTOMER_DELETION_RATE_ATTEMPTS', 'CUSTOMER_DELETION_RATE_MINUTES', 'CUSTOMER_DELETION_ANOMALY_THRESHOLD', 'CUSTOMER_DELETION_ANOMALY_WINDOW_MINUTES', 'CUSTOMERS_DAILY_DELETION_QUOTA', 'CUSTOMER_BULK_DELETE_SOFT_THRESHOLD'],
            'Customer Bulk Delete': ['CUSTOMER_BULK_DELETE_MAX_IDS', 'CUSTOMER_BULK_DELETE_RATE_ATTEMPTS', 'CUSTOMER_BULK_DELETE_RATE_MINUTES', 'CUSTOMER_BULK_DELETE_ANOMALY_THRESHOLD', 'CUSTOMER_BULK_DELETE_ANOMALY_WINDOW_MINUTES'],
            'Security': ['IP_RATE_LIMIT_MAX_REQUESTS', 'IP_RATE_LIMIT_DECAY_MINUTES', 'ANOMALY_MAX_ACCOUNTS_PER_IP', 'ANOMALY_MAX_ACTIONS_PER_MINUTE', 'ANOMALY_PATTERN_WINDOW_MINUTES', 'SUPER_GLOBAL_CREATION_LIMIT_MAX', 'SUPER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES', 'CUSTOMER_GLOBAL_CREATION_LIMIT_MAX', 'CUSTOMER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES', 'AUTOMATED_TIMING_MIN_INTERVAL_MS', 'AUTOMATED_TIMING_MAX_CONSISTENT', 'AUTOMATED_TIMING_WINDOW_SECONDS', 'SECURITY_ALERTS_ENABLED', 'SECURITY_ALERT_RECIPIENTS'],
            'Session': ['SESSION_MAX_CONCURRENT', 'SESSION_TIMEOUT_MINUTES', 'SESSION_MAX_LOGIN_ATTEMPTS'],
            'IP Reputation': ['IP_REPUTATION_ENABLED', 'IP_REPUTATION_MAX_VIOLATIONS', 'IP_REPUTATION_BLOCK_DURATION_HOURS'],
            'Device Tracking': ['MAX_DEVICES_PER_USER', 'DEVICE_TRACKING_ENABLED'],
            'Super Admin': ['SUPER_BULK_DELETE_MAX_IDS', 'SUPER_BULK_DELETE_RATE_ATTEMPTS', 'SUPER_BULK_DELETE_RATE_MINUTES', 'SUPER_BULK_DELETE_ANOMALY_THRESHOLD', 'SUPER_BULK_DELETE_ANOMALY_WINDOW_MINUTES', 'SUPER_USER_CREATION_RATE_ATTEMPTS', 'SUPER_USER_CREATION_RATE_MINUTES', 'SUPER_USER_CREATION_ANOMALY_THRESHOLD', 'SUPER_USER_CREATION_ANOMALY_WINDOW_MINUTES', 'SUPER_USER_DELETION_RATE_ATTEMPTS', 'SUPER_USER_DELETION_RATE_MINUTES', 'SUPER_USER_DELETION_ANOMALY_THRESHOLD', 'SUPER_USER_DELETION_ANOMALY_WINDOW_MINUTES']
        };
        
        // Add main group views (combined views)
        settingsCategories['Billing Operations'] = [
            ...settingsCategories['Payments'],
            ...settingsCategories['Bills'],
            ...settingsCategories['Meter Readings']
        ];
        settingsCategories['Customer Operations'] = [
            ...settingsCategories['Customer Import'],
            ...settingsCategories['Customer Creation'],
            ...settingsCategories['Customer Deletion'],
            ...settingsCategories['Customer Bulk Delete']
        ];
        settingsCategories['Security'] = [
            ...settingsCategories['Security'],
            ...settingsCategories['Session'],
            ...settingsCategories['IP Reputation'],
            ...settingsCategories['Device Tracking']
        ];
        settingsCategories['Platform'] = [
            ...settingsCategories['Super Admin']
        ];
        
        categoryGroups = {
            'Billing Operations': ['Billing Operations', 'Payments', 'Bills', 'Meter Readings'],
            'Customer Operations': ['Customer Operations', 'Customer Import', 'Customer Creation', 'Customer Deletion', 'Customer Bulk Delete'],
            'Security': ['Security', 'Session', 'IP Reputation', 'Device Tracking'],
            'Platform': ['Platform', 'Super Admin']
        };
        hardCapKeys = [
            'PAYMENT_DAILY_QUOTA_TENANT',
            'BILL_DAILY_QUOTA_TENANT',
            'BILL_MANUAL_CREATION_APPROVAL_THRESHOLD',
            'METER_READING_DAILY_QUOTA_TENANT',
            'CUSTOMER_IMPORT_MAX_ROWS',
            'CUSTOMER_BULK_DELETE_MAX_IDS',
            'IP_RATE_LIMIT_MAX_REQUESTS',
            'SUPER_BULK_DELETE_MAX_IDS',
            'SUPER_GLOBAL_CREATION_LIMIT_MAX',
            'CUSTOMER_GLOBAL_CREATION_LIMIT_MAX'
        ];
    }
}

async function loadSettings() {
    try {
        const response = await fetch('<?php echo e(route('super.settings.platform')); ?>');
        const data = await response.json();
        settingsData = data.settings;
        console.log('Loaded settings data:', settingsData);
        renderSidebar();
        renderSettings();
    } catch (error) {
        console.error('Error loading settings:', error);
        document.getElementById('settingsContent').innerHTML = `
            <div class="alert alert-danger">
                Failed to load settings. Please try again.
            </div>
        `;
    }
}

function renderSidebar() {
    const container = document.getElementById('settingsSidebar');
    const isMobile = window.innerWidth <= 768;
    let html = '';
    
    if (isMobile) {
        // Mobile: Show dropdown select
        html += `
            <select class="mobile-category-select" onchange="switchTab(this.value)">
        `;
        
        for (const [groupName, categories] of Object.entries(categoryGroups)) {
            html += `<optgroup label="${groupName}">`;
            categories.forEach(category => {
                html += `
                    <option value="${category}" ${category === activeTab ? 'selected' : ''}>
                        ${category}
                    </option>
                `;
            });
            html += `</optgroup>`;
        }
        
        html += `</select>`;
    } else {
        // Desktop/Tablet: Show sidebar navigation with main groups
        for (const [groupName, categories] of Object.entries(categoryGroups)) {
            const groupIcon = getGroupIcon(groupName);
            html += `
                <div class="sidebar-group">
                    <div class="sidebar-group-title">
                        <span class="sidebar-item-icon">${groupIcon}</span>
                        ${groupName}
                    </div>
            `;
            
            categories.forEach(category => {
                const icon = getCategoryIcon(category);
                const isMainGroup = category === groupName;
                html += `
                    <div class="sidebar-item ${category === activeTab ? 'active' : ''} ${isMainGroup ? 'main-group-item' : ''}" 
                         onclick="switchTab('${category}')">
                        <span class="sidebar-item-icon">${icon}</span>
                        ${category}
                        ${isMainGroup ? '<span class="group-badge">All</span>' : ''}
                    </div>
                `;
            });
            
            html += `</div>`;
        }
    }
    
    container.innerHTML = html;
}

function getGroupIcon(groupName) {
    const icons = {
        'Billing Operations': '<i class="bi bi-receipt"></i>',
        'Customer Operations': '<i class="bi bi-people"></i>',
        'Security': '<i class="bi bi-shield-lock"></i>',
        'Platform': '<i class="bi bi-gear"></i>'
    };
    return icons[groupName] || '<i class="bi bi-circle"></i>';
}

function getCategoryIcon(category) {
    const icons = {
        'Payments': '<i class="bi bi-credit-card"></i>',
        'Bills': '<i class="bi bi-receipt"></i>',
        'Meter Readings': '<i class="bi bi-speedometer"></i>',
        'Customer Import': '<i class="bi bi-file-earmark-arrow-down"></i>',
        'Customer Creation': '<i class="bi bi-person-plus"></i>',
        'Customer Deletion': '<i class="bi bi-trash"></i>',
        'Customer Bulk Delete': '<i class="bi bi-box-seam"></i>',
        'Security': '<i class="bi bi-shield-lock"></i>',
        'Anomaly Detection': '<i class="bi bi-graph-up-arrow"></i>',
        'IP Reputation': '<i class="bi bi-shield-exclamation"></i>',
        'Automated Timing': '<i class="bi bi-clock-history"></i>',
        'Time-Based Anomaly': '<i class="bi bi-calendar-check"></i>',
        'Access Control': '<i class="bi bi-lock"></i>',
        'Rate Limiting': '<i class="bi bi-speedometer2"></i>',
        'Security Policies': '<i class="bi bi-shield-check"></i>',
        'Super Admin Bulk Delete': '<i class="bi bi-trash3"></i>',
        'Super Admin User Creation': '<i class="bi bi-person-plus-fill"></i>',
        'Super Admin User Deletion': '<i class="bi bi-person-dash-fill"></i>'
    };
    return icons[category] || '<i class="bi bi-circle"></i>';
}

function switchTab(category) {
    activeTab = category;
    renderSidebar();
    renderSettings();
    // Update save button text
    document.getElementById('saveButtonText').textContent = `${category} Settings`;
}

// Handle window resize to switch between mobile/desktop layouts
window.addEventListener('resize', () => {
    renderSidebar();
});

function renderSettings() {
    const container = document.getElementById('settingsContent');
    const keys = settingsCategories[activeTab] || [];
    const categorySettings = keys.filter(key => settingsData[key] !== undefined);
    
    if (categorySettings.length === 0) {
        container.innerHTML = '<div class="text-center text-muted py-5">No settings in this category</div>';
        return;
    }

    let html = `
        <table class="settings-table">
            <thead>
                <tr>
                    <th style="width: 32%">Setting</th>
                    <th style="width: 38%">Description</th>
                    <th style="width: 18%">Value</th>
                    <th style="width: 12%">Type</th>
                </tr>
            </thead>
            <tbody>
    `;

    categorySettings.forEach(key => {
        const value = settingsData[key];
        const isHardCap = checkIfHardCap(key);
        // Use metadata type to determine if this is a boolean setting
        const metadataType = settingsMetadata[key]?.type || 'string';
        const isBoolean = metadataType === 'boolean';
        const isChecked = value === 'true' || value === '1' || value === true;

        console.log(`Setting ${key}: value=${value}, type=${typeof value}, metadataType=${metadataType}, isBoolean=${isBoolean}, isChecked=${isChecked}`);

        html += `
            <tr>
                <td data-label="Setting">
                    <div class="setting-name-cell">
                        ${formatSettingName(key)}
                        ${isHardCap ? '<span class="hard-cap-badge">HARD CAP</span>' : ''}
                    </div>
                </td>
                <td data-label="Description">
                    <div class="setting-desc-cell">${getSettingDescription(key)}</div>
                </td>
                <td data-label="Value">
                    ${isBoolean ? `
                        <label class="toggle-switch">
                            <input type="checkbox"
                                   data-key="${key}"
                                   id="input-${key}"
                                   ${isChecked ? 'checked' : ''}>
                            <span class="toggle-slider"></span>
                        </label>
                    ` : `
                        <input type="text"
                               class="setting-value-input"
                               value="${value}"
                               data-key="${key}"
                               id="input-${key}">
                    `}
                </td>
                <td data-label="Type">
                    <span class="type-badge">${metadataType.charAt(0).toUpperCase() + metadataType.slice(1)}</span>
                </td>
            </tr>
        `;
    });

    html += `
            </tbody>
        </table>
    `;
    container.innerHTML = html;
}

function getValueType(value) {
    if (value === 'true' || value === 'false' || value === '1' || value === '0' || typeof value === 'boolean') {
        return 'Boolean';
    }
    if (!isNaN(value) && !isNaN(parseFloat(value))) {
        return 'Number';
    }
    return 'String';
}

function isBooleanValue(value) {
    return value === 'true' || value === 'false' || value === '1' || value === '0' || typeof value === 'boolean';
}

function formatSettingName(key) {
    return key
        .replace(/_/g, ' ')
        .replace(/\b\w/g, l => l.toUpperCase());
}

function getSettingDescription(key) {
    // Use metadata from API if available, otherwise use fallback
    if (settingsMetadata[key] && settingsMetadata[key].description) {
        return settingsMetadata[key].description;
    }
    return 'Platform setting';
}

function checkIfHardCap(key) {
    // Use hard cap keys from API if available, otherwise use fallback
    if (hardCapKeys.length > 0) {
        return hardCapKeys.includes(key);
    }
    // Fallback check using metadata
    if (settingsMetadata[key] && settingsMetadata[key].is_hard_cap) {
        return true;
    }
    return false;
}

async function saveCategorySettings() {
    showLoading();

    const keys = settingsCategories[activeTab] || [];
    const settingsToUpdate = {};

    // Collect all changed values from the current category
    keys.forEach(key => {
        const input = document.getElementById(`input-${key}`);
        if (input) {
            // Handle toggle switches (checkboxes) for boolean values
            if (input.type === 'checkbox') {
                settingsToUpdate[key] = input.checked ? 'true' : 'false';
            } else {
                settingsToUpdate[key] = input.value;
            }
        }
    });
    
    try {
        const response = await fetch('<?php echo e(route('super.settings.platform.bulk-update')); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
            },
            body: JSON.stringify({
                settings: settingsToUpdate
            })
        });

        const data = await response.json();
        
        if (response.ok) {
            // Update local settings data
            Object.keys(settingsToUpdate).forEach(key => {
                settingsData[key] = settingsToUpdate[key];
            });
            showToast(`${activeTab} settings saved successfully`, 'success');
        } else {
            showToast(data.message || 'Failed to save settings', 'error');
            // Revert all input values
            keys.forEach(key => {
                const input = document.getElementById(`input-${key}`);
                if (input && settingsData[key] !== undefined) {
                    input.value = settingsData[key];
                }
            });
        }
    } catch (error) {
        console.error('Error saving settings:', error);
        showToast('Failed to save settings', 'error');
        // Revert all input values
        keys.forEach(key => {
            const input = document.getElementById(`input-${key}`);
            if (input && settingsData[key] !== undefined) {
                input.value = settingsData[key];
            }
        });
    } finally {
        hideLoading();
    }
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

function showToast(message, type) {
    // Remove existing notification banner
    const existingBanner = document.querySelector('.notification-banner');
    if (existingBanner) {
        existingBanner.remove();
    }

    // Create notification banner matching the exact UI from app.blade.php
    const banner = document.createElement('div');
    banner.className = 'notification-banner';
    
    if (type === 'success') {
        banner.style.cssText = 'display:flex;align-items:center;gap:0.6rem;background:#dcfce7;border:1px solid #bbf7d0;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#166534;margin-bottom:1rem;width:100%;box-sizing:border-box;';
        banner.innerHTML = '<i class="bi bi-check-circle-fill"></i><div>' + message + '</div>';
    } else if (type === 'error') {
        banner.style.cssText = 'display:flex;align-items:center;gap:0.6rem;background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;margin-bottom:1rem;width:100%;box-sizing:border-box;';
        banner.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i><div>' + message + '</div>';
    }

    // Insert banner at the very top of db-card-body (above sidebar and content)
    const cardBody = document.querySelector('.db-card-body');
    if (cardBody) {
        cardBody.insertBefore(banner, cardBody.firstChild);
    }

    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (banner && banner.parentNode) {
            banner.remove();
        }
    }, 5000);
}

// Load metadata and settings on page load
async function initializePage() {
    await loadMetadata();
    await loadSettings();
}

initializePage();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Projects\palabapay\resources\views/super/settings/platform.blade.php ENDPATH**/ ?>