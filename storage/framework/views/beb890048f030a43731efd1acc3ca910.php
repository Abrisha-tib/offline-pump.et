<?php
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
?>


<?php if(auth()->check() && auth()->user()->hasRole('super-admin')): ?>
    <?php $__currentLoopData = $superAdminLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
           href="<?php echo e(route($link['route'])); ?>">
            <i class="bi <?php echo e($link['icon']); ?>"></i>
            <span class="sidebar-label"><?php echo e($link['label']); ?></span>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <?php if(!empty($managementLinks)): ?>
        <button class="sidebar-submenu-toggle <?php echo e(request()->routeIs('billers.*') || request()->routeIs('users.*') || request()->routeIs('roles.*') ? 'open' : ''); ?>"
                id="managementToggle">
            <div class="toggle-left">
                <i class="bi bi-gear"></i>
                <span class="sidebar-label">Management</span>
            </div>
            <i class="bi bi-chevron-down chevron"></i>
        </button>
        <div class="sidebar-submenu <?php echo e(request()->routeIs('billers.*') || request()->routeIs('users.*') || request()->routeIs('roles.*') ? 'open' : ''); ?>"
             id="managementSubmenu">
            <?php $__currentLoopData = $managementLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
                   href="<?php echo e(route($link['route'])); ?>">
                    <i class="bi <?php echo e($link['icon']); ?>"></i>
                    <span class="sidebar-label"><?php echo e($link['label']); ?></span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    
    <?php if(!empty($settingsLinks)): ?>
        <button class="sidebar-submenu-toggle <?php echo e(request()->routeIs('super.settings.*') ? 'open' : ''); ?>"
                id="settingsToggle">
            <div class="toggle-left">
                <i class="bi bi-sliders"></i>
                <span class="sidebar-label">Platform Settings</span>
            </div>
            <i class="bi bi-chevron-down chevron"></i>
        </button>
        <div class="sidebar-submenu <?php echo e(request()->routeIs('super.settings.*') ? 'open' : ''); ?>"
             id="settingsSubmenu">
            <?php $__currentLoopData = $settingsLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
                   href="<?php echo e(route($link['route'])); ?>">
                    <i class="bi <?php echo e($link['icon']); ?>"></i>
                    <span class="sidebar-label"><?php echo e($link['label']); ?></span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    
    <?php $__currentLoopData = $superAuditLinks ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a class="nav-link <?php echo e(request()->routeIs('super.audits.*') ? 'active' : ''); ?>"
           href="<?php echo e(route($link['route'])); ?>">
            <i class="bi <?php echo e($link['icon']); ?>"></i>
            <span class="sidebar-label"><?php echo e($link['label']); ?></span>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>


<?php $__currentLoopData = $standaloneLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($link['route'] === 'dashboard'): ?>
        <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
           href="<?php echo e(route($link['route'])); ?>">
            <i class="bi <?php echo e($link['icon']); ?>"></i>
            <span class="sidebar-label"><?php echo e($link['label']); ?></span>
        </a>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>


<?php if(!empty($clientServicesLinks)): ?>
    <button class="sidebar-submenu-toggle <?php echo e(request()->routeIs('customers.*') || request()->routeIs('meter-readings.*') ? 'open' : ''); ?>"
            id="clientServicesToggle">
        <div class="toggle-left">
            <i class="bi bi-headset"></i>
            <span class="sidebar-label"><?php echo e(__('app.nav.client_services')); ?></span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu <?php echo e(request()->routeIs('customers.*') || request()->routeIs('meter-readings.*') ? 'open' : ''); ?>"
         id="clientServicesSubmenu">
        <?php $__currentLoopData = $clientServicesLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
               href="<?php echo e(route($link['route'])); ?>">
                <i class="bi <?php echo e($link['icon']); ?>"></i>
                <span class="sidebar-label"><?php echo e($link['label']); ?></span>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>


<?php if(!empty($billingLinks)): ?>
    <button class="sidebar-submenu-toggle <?php echo e(request()->routeIs('bills.*') || request()->routeIs('payments.*') || request()->routeIs('misc-charges.*') ? 'open' : ''); ?>"
            id="billingToggle">
        <div class="toggle-left">
            <i class="bi bi-receipt-cutoff"></i>
            <span class="sidebar-label"><?php echo e(__('app.nav.billing')); ?></span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu <?php echo e(request()->routeIs('bills.*') || request()->routeIs('payments.*') || request()->routeIs('misc-charges.*') ? 'open' : ''); ?>"
         id="billingSubmenu">
        <?php $__currentLoopData = $billingLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
               href="<?php echo e(route($link['route'])); ?>">
                <i class="bi <?php echo e($link['icon']); ?>"></i>
                <span class="sidebar-label"><?php echo e($link['label']); ?></span>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>


<?php if(!empty($propertiesLinks)): ?>
    <button class="sidebar-submenu-toggle <?php echo e(request()->routeIs('inventory.*') || request()->routeIs('properties.*') || request()->routeIs('meters.*') || request()->routeIs('zones.*') || request()->routeIs('infrastructure.*') ? 'open' : ''); ?>"
            id="propertiesToggle">
        <div class="toggle-left">
            <i class="bi bi-building"></i>
            <span class="sidebar-label"><?php echo e(__('app.nav.properties')); ?></span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu <?php echo e(request()->routeIs('inventory.*') || request()->routeIs('properties.*') || request()->routeIs('meters.*') || request()->routeIs('zones.*') || request()->routeIs('infrastructure.*') ? 'open' : ''); ?>"
         id="propertiesSubmenu">
        <?php $__currentLoopData = $propertiesLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
               href="<?php echo e(route($link['route'])); ?>">
                <i class="bi <?php echo e($link['icon']); ?>"></i>
                <span class="sidebar-label"><?php echo e($link['label']); ?></span>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>


<?php if(!empty($hrPayrollLinks)): ?>
    <button class="sidebar-submenu-toggle <?php echo e(request()->routeIs('employees.*') || request()->routeIs('payroll.*') || request()->routeIs('departments.*') || request()->routeIs('attendance.*') || request()->routeIs('leave.*') ? 'open' : ''); ?>"
            id="hrPayrollToggle">
        <div class="toggle-left">
            <i class="bi bi-people"></i>
            <span class="sidebar-label">HR & Payroll</span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu <?php echo e(request()->routeIs('employees.*') || request()->routeIs('payroll.*') || request()->routeIs('departments.*') || request()->routeIs('attendance.*') || request()->routeIs('leave.*') ? 'open' : ''); ?>"
         id="hrPayrollSubmenu">
        <?php $__currentLoopData = $hrPayrollLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
               href="<?php echo e(route($link['route'])); ?>">
                <i class="bi <?php echo e($link['icon']); ?>"></i>
                <span class="sidebar-label"><?php echo e($link['label']); ?></span>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>


<?php if(!empty($financeLinks)): ?>
    <button class="sidebar-submenu-toggle <?php echo e(request()->routeIs('journal-entries.*') || request()->routeIs('financial-statements.*') ? 'open' : ''); ?>"
            id="financeToggle">
        <div class="toggle-left">
            <i class="bi bi-currency-dollar"></i>
            <span class="sidebar-label"><?php echo e(__('app.nav.finance')); ?></span>
        </div>
        <i class="bi bi-chevron-down chevron"></i>
    </button>
    <div class="sidebar-submenu <?php echo e(request()->routeIs('journal-entries.*') || request()->routeIs('financial-statements.*') ? 'open' : ''); ?>"
         id="financeSubmenu">
        <?php $__currentLoopData = $financeLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
               href="<?php echo e(route($link['route'])); ?>">
                <i class="bi <?php echo e($link['icon']); ?>"></i>
                <span class="sidebar-label"><?php echo e($link['label']); ?></span>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>


<?php $__currentLoopData = $standaloneLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($link['route'] === 'reports.index'): ?>
        <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
           href="<?php echo e(route($link['route'])); ?>">
            <i class="bi <?php echo e($link['icon']); ?>"></i>
            <span class="sidebar-label"><?php echo e($link['label']); ?></span>
        </a>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>


<?php $__currentLoopData = $standaloneLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($link['route'] === 'settings.edit'): ?>
        <a class="nav-link <?php echo e(request()->routeIs($link['route']) || request()->routeIs($link['route'] . '.*') ? 'active' : ''); ?>"
           href="<?php echo e(route($link['route'])); ?>">
            <i class="bi <?php echo e($link['icon']); ?>"></i>
            <span class="sidebar-label"><?php echo e($link['label']); ?></span>
        </a>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>


<?php $__currentLoopData = $standaloneLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($link['route'] === 'audits.index'): ?>
        <a class="nav-link <?php echo e(request()->routeIs('audits.*') ? 'active' : ''); ?>"
           href="<?php echo e(route($link['route'])); ?>">
            <i class="bi <?php echo e($link['icon']); ?>"></i>
            <span class="sidebar-label"><?php echo e($link['label']); ?></span>
        </a>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php /**PATH C:\Projects\palabapay\resources\views/layouts/_sidebar.blade.php ENDPATH**/ ?>