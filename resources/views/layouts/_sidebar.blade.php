@php
// Super Admin links
if (auth()->check() && auth()->user()->hasRole('super-admin')) {
    $superAdminLinks = [
        ['route' => 'super.dashboard', 'icon' => 'bi-shield-lock', 'label' => __('app.nav.super_dashboard')],
    ];

    $managementLinks = [
        ['route' => 'billers.index', 'icon' => 'bi-buildings', 'label' => __('app.nav.billers')],
        ['route' => 'users.index', 'icon' => 'bi-person-badge', 'label' => __('app.nav.users')],
        ['route' => 'roles.index', 'icon' => 'bi-key', 'label' => __('app.nav.roles')],
    ];

    $settingsLinks = [];
    if (auth()->user()->can('manage_platform_settings')) {
        $settingsLinks[] = ['route' => 'super.settings.platform.ui', 'icon' => 'bi-sliders', 'label' => 'Platform Settings'];
        $settingsLinks[] = ['route' => 'super.settings.tenant.ui', 'icon' => 'bi-building-gear', 'label' => 'Tenant Overrides'];
    }

    $superAuditLinks = [];
    if (auth()->user()->can('view_super_audits')) {
        $superAuditLinks[] = ['route' => 'super.audits.index', 'icon' => 'bi-shield-check', 'label' => __('app.nav.audits')];
    }
} else {
    $superAdminLinks = [];
    $managementLinks = [];
    $settingsLinks = [];
    $superAuditLinks = [];
}

// Tenant links
$standaloneLinks = [];
$clientServicesLinks = [];
$propertiesLinks = [];
$billingLinks = [];
$hrPayrollLinks = [];
$financeLinks = [];

if (auth()->check()) {
    if (auth()->user()->can('view_dashboard')) {
        $standaloneLinks[] = ['route' => 'dashboard', 'icon' => 'bi-speedometer2', 'label' => __('app.nav.dashboard')];
    }

    if (auth()->user()->can('view_customers')) {
        $clientServicesLinks[] = ['route' => 'customers.index', 'icon' => 'bi-people', 'label' => __('app.nav.customers')];
    }

    if (auth()->user()->can('view_meter_readings')) {
        $clientServicesLinks[] = ['route' => 'meter-readings.index', 'icon' => 'bi-speedometer', 'label' => __('app.nav.meter_readings')];
    }

    if (auth()->user()->can('view_inventory')) {
        $propertiesLinks[] = ['route' => 'inventory.index', 'icon' => 'bi-box-seam', 'label' => __('app.nav.inventory')];
    }
    if (auth()->user()->can('view_properties')) {
        $propertiesLinks[] = ['route' => 'properties.index', 'icon' => 'bi-building', 'label' => 'Properties'];
    }
    if (auth()->user()->can('view_meters')) {
        $propertiesLinks[] = ['route' => 'meters.index', 'icon' => 'bi-speedometer2', 'label' => 'Meters'];
    }
    if (auth()->user()->can('view_zones')) {
        $propertiesLinks[] = ['route' => 'zones.index', 'icon' => 'bi-map', 'label' => 'Zones'];
    }
    if (auth()->user()->can('view_infrastructure')) {
        $propertiesLinks[] = ['route' => 'infrastructure.index', 'icon' => 'bi-pip', 'label' => 'Infrastructure'];
    }

    if (auth()->user()->can('view_employees')) {
        $hrPayrollLinks[] = ['route' => 'employees.index', 'icon' => 'bi-person-workspace', 'label' => 'Employees'];
    }
    if (auth()->user()->can('view_payroll')) {
        $hrPayrollLinks[] = ['route' => 'payroll.index', 'icon' => 'bi-currency-dollar', 'label' => 'Payroll'];
    }
    if (auth()->user()->can('view_departments')) {
        $hrPayrollLinks[] = ['route' => 'departments.index', 'icon' => 'bi-diagram-3', 'label' => 'Departments'];
    }
    if (auth()->user()->can('view_attendance')) {
        $hrPayrollLinks[] = ['route' => 'attendance.index', 'icon' => 'bi-calendar-check', 'label' => 'Attendance'];
    }
    if (auth()->user()->can('view_leave')) {
        $hrPayrollLinks[] = ['route' => 'leave.index', 'icon' => 'bi-calendar-event', 'label' => 'Leave Management'];
    }

    if (auth()->user()->can('view_bills')) {
        $billingLinks[] = ['route' => 'bills.index', 'icon' => 'bi-receipt', 'label' => __('app.nav.bills')];
    }

    if (auth()->user()->can('view_payments')) {
        $billingLinks[] = ['route' => 'payments.index', 'icon' => 'bi-cash-stack', 'label' => __('app.nav.payments')];
    }

    if (auth()->user()->can('view_misc_charges')) {
        $billingLinks[] = ['route' => 'misc-charges.index', 'icon' => 'bi-wallet', 'label' => __('app.nav.misc_charges')];
    }


    if (auth()->user()->can('view_reports')) {
        $standaloneLinks[] = ['route' => 'reports.index', 'icon' => 'bi-graph-up', 'label' => __('app.nav.reports')];
    }

    if (auth()->user()->can('view_journal_entries')) {
        $financeLinks[] = ['route' => 'journal-entries.index', 'icon' => 'bi-journal-text', 'label' => __('app.nav.journal_entries')];
    }

    if (auth()->user()->can('view_financial_statements')) {
        $financeLinks[] = ['route' => 'financial-statements.index', 'icon' => 'bi-bank', 'label' => __('app.nav.financial_statements')];
    }

    if (auth()->user()->can('view_settings')) {
        $standaloneLinks[] = ['route' => 'settings.edit', 'icon' => 'bi-gear', 'label' => __('app.nav.settings')];
    }

    if (auth()->user()->can('manage_tenant_settings')) {
        $standaloneLinks[] = ['route' => 'tenant.settings.ui', 'icon' => 'bi-sliders2', 'label' => 'Tenant Settings'];
    }

    if (auth()->user()->can('view_audits')) {
        $standaloneLinks[] = ['route' => 'audits.index', 'icon' => 'bi-shield-check', 'label' => __('app.nav.audits')];
    }
}
@endphp

{{-- Super Admin Links --}}
@if (auth()->check() && auth()->user()->hasRole('super-admin'))
    @foreach ($superAdminLinks as $link)
        <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
           href="{{ route($link['route']) }}">
            <i class="bi {{ $link['icon'] }}"></i>
            <span class="sidebar-label">{{ $link['label'] }}</span>
        </a>
    @endforeach

    @if (!empty($managementLinks))
        <button class="sidebar-submenu-toggle {{ request()->routeIs('billers.*') || request()->routeIs('users.*') || request()->routeIs('roles.*') ? 'open' : '' }}"
                id="managementToggle">
            <div class="toggle-left">
                <i class="bi bi-gear"></i>
                <span class="sidebar-label">Management</span>
            </div>
            <i class="bi bi-chevron-down chevron"></i>
        </button>
        <div class="sidebar-submenu {{ request()->routeIs('billers.*') || request()->routeIs('users.*') || request()->routeIs('roles.*') ? 'open' : '' }}"
             id="managementSubmenu">
            @foreach ($managementLinks as $link)
                <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
                   href="{{ route($link['route']) }}">
                    <i class="bi {{ $link['icon'] }}"></i>
                    <span class="sidebar-label">{{ $link['label'] }}</span>
                </a>
            @endforeach
        </div>
    @endif

    {{-- Super Admin Settings --}}
    @if (!empty($settingsLinks))
        <button class="sidebar-submenu-toggle {{ request()->routeIs('super.settings.*') ? 'open' : '' }}"
                id="settingsToggle">
            <div class="toggle-left">
                <i class="bi bi-sliders"></i>
                <span class="sidebar-label">Platform Settings</span>
            </div>
            <i class="bi bi-chevron-down chevron"></i>
        </button>
        <div class="sidebar-submenu {{ request()->routeIs('super.settings.*') ? 'open' : '' }}"
             id="settingsSubmenu">
            @foreach ($settingsLinks as $link)
                <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
                   href="{{ route($link['route']) }}">
                    <i class="bi {{ $link['icon'] }}"></i>
                    <span class="sidebar-label">{{ $link['label'] }}</span>
                </a>
            @endforeach
        </div>
    @endif

    {{-- Super Admin Audit Logs --}}
    @foreach ($superAuditLinks ?? [] as $link)
        <a class="nav-link {{ request()->routeIs('super.audits.*') ? 'active' : '' }}"
           href="{{ route($link['route']) }}">
            <i class="bi {{ $link['icon'] }}"></i>
            <span class="sidebar-label">{{ $link['label'] }}</span>
        </a>
    @endforeach
@endif

{{-- Dashboard (Tenant) --}}
@foreach ($standaloneLinks as $link)
    @if($link['route'] === 'dashboard')
        <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
           href="{{ route($link['route']) }}">
            <i class="bi {{ $link['icon'] }}"></i>
            <span class="sidebar-label">{{ $link['label'] }}</span>
        </a>
    @endif
@endforeach

{{-- Client Services Submenu --}}
@if (!empty($clientServicesLinks))
    <button class="sidebar-submenu-toggle {{ request()->routeIs('customers.*') || request()->routeIs('meter-readings.*') ? 'open' : '' }}"
            id="clientServicesToggle">
        <div class="toggle-left">
            <i class="bi bi-headset"></i>
            <span class="sidebar-label">{{ __('app.nav.client_services') }}</span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu {{ request()->routeIs('customers.*') || request()->routeIs('meter-readings.*') ? 'open' : '' }}"
         id="clientServicesSubmenu">
        @foreach ($clientServicesLinks as $link)
            <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
               href="{{ route($link['route']) }}">
                <i class="bi {{ $link['icon'] }}"></i>
                <span class="sidebar-label">{{ $link['label'] }}</span>
            </a>
        @endforeach
    </div>
@endif

{{-- Billing Submenu --}}
@if (!empty($billingLinks))
    <button class="sidebar-submenu-toggle {{ request()->routeIs('bills.*') || request()->routeIs('payments.*') || request()->routeIs('misc-charges.*') ? 'open' : '' }}"
            id="billingToggle">
        <div class="toggle-left">
            <i class="bi bi-receipt-cutoff"></i>
            <span class="sidebar-label">{{ __('app.nav.billing') }}</span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu {{ request()->routeIs('bills.*') || request()->routeIs('payments.*') || request()->routeIs('misc-charges.*') ? 'open' : '' }}"
         id="billingSubmenu">
        @foreach ($billingLinks as $link)
            <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
               href="{{ route($link['route']) }}">
                <i class="bi {{ $link['icon'] }}"></i>
                <span class="sidebar-label">{{ $link['label'] }}</span>
            </a>
        @endforeach
    </div>
@endif

{{-- Properties Submenu --}}
@if (!empty($propertiesLinks))
    <button class="sidebar-submenu-toggle {{ request()->routeIs('inventory.*') || request()->routeIs('properties.*') || request()->routeIs('meters.*') || request()->routeIs('zones.*') || request()->routeIs('infrastructure.*') ? 'open' : '' }}"
            id="propertiesToggle">
        <div class="toggle-left">
            <i class="bi bi-building"></i>
            <span class="sidebar-label">{{ __('app.nav.properties') }}</span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu {{ request()->routeIs('inventory.*') || request()->routeIs('properties.*') || request()->routeIs('meters.*') || request()->routeIs('zones.*') || request()->routeIs('infrastructure.*') ? 'open' : '' }}"
         id="propertiesSubmenu">
        @foreach ($propertiesLinks as $link)
            <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
               href="{{ route($link['route']) }}">
                <i class="bi {{ $link['icon'] }}"></i>
                <span class="sidebar-label">{{ $link['label'] }}</span>
            </a>
        @endforeach
    </div>
@endif

{{-- HR & Payroll Submenu --}}
@if (!empty($hrPayrollLinks))
    <button class="sidebar-submenu-toggle {{ request()->routeIs('employees.*') || request()->routeIs('payroll.*') || request()->routeIs('departments.*') || request()->routeIs('attendance.*') || request()->routeIs('leave.*') ? 'open' : '' }}"
            id="hrPayrollToggle">
        <div class="toggle-left">
            <i class="bi bi-people"></i>
            <span class="sidebar-label">HR & Payroll</span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu {{ request()->routeIs('employees.*') || request()->routeIs('payroll.*') || request()->routeIs('departments.*') || request()->routeIs('attendance.*') || request()->routeIs('leave.*') ? 'open' : '' }}"
         id="hrPayrollSubmenu">
        @foreach ($hrPayrollLinks as $link)
            <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
               href="{{ route($link['route']) }}">
                <i class="bi {{ $link['icon'] }}"></i>
                <span class="sidebar-label">{{ $link['label'] }}</span>
            </a>
        @endforeach
    </div>
@endif

{{-- Finance Submenu --}}
@if (!empty($financeLinks))
    <button class="sidebar-submenu-toggle {{ request()->routeIs('journal-entries.*') || request()->routeIs('financial-statements.*') ? 'open' : '' }}"
            id="financeToggle">
        <div class="toggle-left">
            <i class="bi bi-currency-dollar"></i>
            <span class="sidebar-label">{{ __('app.nav.finance') }}</span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu {{ request()->routeIs('journal-entries.*') || request()->routeIs('financial-statements.*') ? 'open' : '' }}"
         id="financeSubmenu">
        @foreach ($financeLinks as $link)
            <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
               href="{{ route($link['route']) }}">
                <i class="bi {{ $link['icon'] }}"></i>
                <span class="sidebar-label">{{ $link['label'] }}</span>
            </a>
        @endforeach
    </div>
@endif

{{-- Reports --}}
@foreach ($standaloneLinks as $link)
    @if($link['route'] === 'reports.index')
        <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
           href="{{ route($link['route']) }}">
            <i class="bi {{ $link['icon'] }}"></i>
            <span class="sidebar-label">{{ $link['label'] }}</span>
        </a>
    @endif
@endforeach

{{-- Settings --}}
@foreach ($standaloneLinks as $link)
    @if($link['route'] === 'settings.edit')
        <a class="nav-link {{ request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : '' }}"
           href="{{ route($link['route']) }}">
            <i class="bi {{ $link['icon'] }}"></i>
            <span class="sidebar-label">{{ $link['label'] }}</span>
        </a>
    @endif
@endforeach

{{-- Audit Logs --}}
@foreach ($standaloneLinks as $link)
    @if($link['route'] === 'audits.index')
        <a class="nav-link {{ request()->routeIs('audits.*') ? 'active' : '' }}"
           href="{{ route($link['route']) }}">
            <i class="bi {{ $link['icon'] }}"></i>
            <span class="sidebar-label">{{ $link['label'] }}</span>
        </a>
    @endif
@endforeach
