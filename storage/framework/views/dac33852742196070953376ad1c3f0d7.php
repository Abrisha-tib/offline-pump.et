<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startSection('page-title', 'Dashboard'); ?>



<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('billers.create')); ?>" class="btn btn-sm btn-outline-primary">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-1" viewBox="0 0 16 16">
            <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
        </svg>
        New Biller
    </a>
    <a href="<?php echo e(route('users.create')); ?>" class="btn btn-sm btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-1" viewBox="0 0 16 16">
            <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
        </svg>
        New User
    </a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<style>
    /* Corporate Professional Dashboard - Microsoft 365 / SAP Style */
    :root {
        --corporate-primary: #0078d4;
        --corporate-secondary: #106ebe;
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
    }

    /* Stats Cards - Clean and Minimal */
    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .stat-box {
        background: white;
        border: 1px solid var(--neutral-200);
        padding: 1.25rem 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: border-color 0.2s;
    }

    .stat-box:hover {
        border-color: var(--corporate-primary);
    }

    .stat-box-icon {
        width: 48px;
        height: 48px;
        background: var(--neutral-100);
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--neutral-600);
        flex-shrink: 0;
    }

    .stat-box-content {
        flex: 1;
        min-width: 0;
    }

    .stat-box-label {
        font-size: 0.813rem;
        color: var(--neutral-600);
        margin-bottom: 0.25rem;
        font-weight: 400;
    }

    .stat-box-value {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--neutral-900);
        line-height: 1;
        margin-bottom: 0.25rem;
    }

    .stat-box-meta {
        font-size: 0.75rem;
        color: var(--neutral-500);
    }

    /* Content Cards */
    .content-card {
        background: white;
        border: 1px solid var(--neutral-200);
        margin-bottom: 1.5rem;
    }

    .content-card-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--neutral-200);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .content-card-title {
        font-size: 1rem;
        font-weight: 600;
        color: var(--neutral-900);
        margin: 0;
    }

    .content-card-body {
        padding: 1.5rem;
    }

    .content-card-body.no-padding {
        padding: 0;
    }

    /* Professional Table */
    .professional-table {
        width: 100%;
        border-collapse: collapse;
    }

    .professional-table thead th {
        text-align: left;
        padding: 0.875rem 1.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--neutral-600);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background: var(--neutral-50);
        border-bottom: 1px solid var(--neutral-200);
    }

    .professional-table tbody td {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--neutral-100);
        color: var(--neutral-700);
        font-size: 0.875rem;
    }

    .professional-table tbody tr:hover {
        background: var(--neutral-50);
    }

    .professional-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Company Badge */
    .company-badge {
        width: 40px;
        height: 40px;
        background: var(--corporate-primary);
        color: white;
        border-radius: 2px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.875rem;
        flex-shrink: 0;
    }

    .company-info {
        flex: 1;
        min-width: 0;
    }

    .company-name {
        font-weight: 600;
        color: var(--neutral-900);
        margin-bottom: 0.125rem;
    }

    .company-code {
        font-size: 0.813rem;
        color: var(--neutral-500);
    }

    /* Status Indicator */
    .status-indicator {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        font-size: 0.813rem;
        font-weight: 500;
    }

    .status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
    }

    .status-indicator.active .status-dot {
        background: #107c10;
    }

    .status-indicator.active {
        color: #107c10;
    }

    .status-indicator.inactive .status-dot {
        background: var(--neutral-400);
    }

    .status-indicator.inactive {
        color: var(--neutral-500);
    }

    /* Progress Indicator */
    .progress-indicator {
        width: 100%;
        height: 4px;
        background: var(--neutral-200);
        border-radius: 2px;
        overflow: hidden;
    }

    .progress-indicator-fill {
        height: 100%;
        background: var(--corporate-primary);
        border-radius: 2px;
    }

    /* Info Panel */
    .info-panel-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 0;
        border-bottom: 1px solid var(--neutral-200);
    }

    .info-panel-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .info-panel-row:first-child {
        padding-top: 0;
    }

    .info-panel-label {
        font-size: 0.875rem;
        color: var(--neutral-600);
    }

    .info-panel-value {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--neutral-900);
    }

    /* Security Badge */
    .security-badge {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--neutral-50);
        border: 1px solid var(--neutral-200);
        margin-bottom: 1rem;
    }

    .security-badge-icon {
        width: 40px;
        height: 40px;
        border-radius: 2px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .security-badge.enabled .security-badge-icon {
        background: #107c10;
        color: white;
    }

    .security-badge.disabled .security-badge-icon {
        background: #d13438;
        color: white;
    }

    .security-badge-content {
        flex: 1;
    }

    .security-badge-title {
        font-weight: 600;
        color: var(--neutral-900);
        margin-bottom: 0.125rem;
        font-size: 0.875rem;
    }

    .security-badge-subtitle {
        font-size: 0.75rem;
        color: var(--neutral-600);
    }

    /* Buttons */
    .btn-corporate {
        background: var(--corporate-primary);
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        font-weight: 500;
        border-radius: 2px;
        cursor: pointer;
        transition: background 0.2s;
    }

    .btn-corporate:hover {
        background: var(--corporate-secondary);
        color: white;
    }

    .btn-corporate-outline {
        background: white;
        color: var(--corporate-primary);
        border: 1px solid var(--corporate-primary);
        padding: 0.5rem 1rem;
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

    /* Chart Container */
    .chart-container {
        height: 280px;
        position: relative;
    }
</style>


<div class="dashboard-stats">
    <div class="stat-box">
        <div class="stat-box-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                <path d="M2.5 3.5a.5.5 0 0 1 0-1h11a.5.5 0 0 1 0 1h-11zm2-2a.5.5 0 0 1 0-1h7a.5.5 0 0 1 0 1h-7zM0 13a1.5 1.5 0 0 0 1.5 1.5h13A1.5 1.5 0 0 0 16 13V6a1.5 1.5 0 0 0-1.5-1.5h-13A1.5 1.5 0 0 0 0 6v7zm1.5.5A.5.5 0 0 1 1 13V6a.5.5 0 0 1 .5-.5h13a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5h-13z"/>
            </svg>
        </div>
        <div class="stat-box-content">
            <div class="stat-box-label">Total Billers</div>
            <div class="stat-box-value"><?php echo e(number_format($billersTotal ?? 0)); ?></div>
            <div class="stat-box-meta"><?php echo e($billersActive ?? 0); ?> active</div>
        </div>
    </div>

    <div class="stat-box">
        <div class="stat-box-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                <path d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1H7Zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-5.784 6A2.238 2.238 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.325 6.325 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1h4.216ZM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/>
            </svg>
        </div>
        <div class="stat-box-content">
            <div class="stat-box-label">Total Users</div>
            <div class="stat-box-value"><?php echo e(number_format($usersTotal ?? 0)); ?></div>
            <div class="stat-box-meta"><?php echo e($usersActive ?? 0); ?> active</div>
        </div>
    </div>

    <div class="stat-box">
        <div class="stat-box-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                <path d="M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/>
                <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
            </svg>
        </div>
        <div class="stat-box-content">
            <div class="stat-box-label">Total Bills</div>
            <div class="stat-box-value"><?php echo e(number_format($totalBills ?? 0)); ?></div>
            <div class="stat-box-meta">System-wide</div>
        </div>
    </div>

    <div class="stat-box">
        <div class="stat-box-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                <path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V4zm2.5 1a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h2a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-2zm0 3a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1h-5z"/>
            </svg>
        </div>
        <div class="stat-box-content">
            <div class="stat-box-label">Total Payments</div>
            <div class="stat-box-value"><?php echo e(number_format($totalPayments ?? 0)); ?></div>
            <div class="stat-box-meta">All time</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        
        <div class="content-card">
            <div class="content-card-header">
                <h2 class="content-card-title">Activity Trend</h2>
                <span style="font-size: 0.813rem; color: var(--neutral-500);">Last 7 days</span>
            </div>
            <div class="content-card-body">
                <div class="chart-container">
                    <canvas id="activityChart"></canvas>
                </div>
            </div>
        </div>

        
        <div class="content-card">
            <div class="content-card-header">
                <h2 class="content-card-title">Top Billers</h2>
                <a href="<?php echo e(route('billers.index')); ?>" class="btn-corporate-outline btn-sm">View all</a>
            </div>
            <div class="content-card-body no-padding">
                <table class="professional-table">
                    <thead>
                        <tr>
                            <th>Organization</th>
                            <th>Status</th>
                            <th>Bills</th>
                            <th>Users</th>
                            <th style="width: 120px;">Volume</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = ($topBillers ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $biller): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="company-badge"><?php echo e(strtoupper(substr($biller->name, 0, 2))); ?></div>
                                        <div class="company-info">
                                            <div class="company-name"><?php echo e($biller->name); ?></div>
                                            <div class="company-code"><?php echo e($biller->biller_code); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-indicator <?php echo e($biller->active ? 'active' : 'inactive'); ?>">
                                        <span class="status-dot"></span>
                                        <?php echo e($biller->active ? 'Active' : 'Inactive'); ?>

                                    </span>
                                </td>
                                <td><strong><?php echo e(number_format($biller->bills_count)); ?></strong></td>
                                <td><?php echo e(number_format($biller->users_count)); ?></td>
                                <td>
                                    <div class="progress-indicator">
                                        <div class="progress-indicator-fill" style="width: <?php echo e(min(100, ($biller->bills_count / max(1, $totalBills ?? 1)) * 100)); ?>%"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="5" class="text-center" style="padding: 2rem; color: var(--neutral-500);">
                                    No billers available
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        
        <div class="content-card">
            <div class="content-card-header">
                <h2 class="content-card-title">System Metrics</h2>
            </div>
            <div class="content-card-body">
                <div class="info-panel-row">
                    <span class="info-panel-label">Logins (24h)</span>
                    <span class="info-panel-value"><?php echo e(number_format($recentLogins ?? 0)); ?></span>
                </div>
                <div class="info-panel-row">
                    <span class="info-panel-label">Active Sessions</span>
                    <span class="info-panel-value"><?php echo e(number_format($usersActive ?? 0)); ?></span>
                </div>
                <div class="info-panel-row">
                    <span class="info-panel-label">Total Records</span>
                    <span class="info-panel-value"><?php echo e(number_format(($totalBills ?? 0) + ($totalPayments ?? 0))); ?></span>
                </div>
            </div>
        </div>

        
        <div class="content-card">
            <div class="content-card-header">
                <h2 class="content-card-title">Security</h2>
            </div>
            <div class="content-card-body">
                <div class="security-badge <?php echo e(($mfaEnabled ?? false) ? 'enabled' : 'disabled'); ?>">
                    <div class="security-badge-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M5.338 1.59a61.44 61.44 0 0 0-2.837.856.481.481 0 0 0-.328.39c-.554 4.157.726 7.19 2.253 9.188a10.725 10.725 0 0 0 2.287 2.233c.346.244.652.42.893.533.12.057.218.095.293.118a.55.55 0 0 0 .101.025.615.615 0 0 0 .1-.025c.076-.023.174-.061.294-.118.24-.113.547-.29.893-.533a10.726 10.726 0 0 0 2.287-2.233c1.527-1.997 2.807-5.031 2.253-9.188a.48.48 0 0 0-.328-.39c-.651-.213-1.75-.56-2.837-.855C9.552 1.29 8.531 1.067 8 1.067c-.53 0-1.552.223-2.662.524z"/>
                        </svg>
                    </div>
                    <div class="security-badge-content">
                        <div class="security-badge-title">Multi-Factor Authentication</div>
                        <div class="security-badge-subtitle">
                            <?php if($mfaEnabled ?? false): ?>
                                Enabled • Confirmed <?php echo e(\Carbon\Carbon::parse($mfaConfirmedAt)->format('M d, Y')); ?>

                            <?php else: ?>
                                Not enabled
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <a href="<?php echo e(route('super.mfa.setup')); ?>" class="btn-corporate w-100 text-center d-block text-decoration-none">
                    <?php echo e(($mfaEnabled ?? false) ? 'Manage MFA' : 'Enable MFA'); ?>

                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    // Corporate Chart Styling
    Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
    Chart.defaults.color = '#737373';

    const activityData = <?php echo json_encode($activityTrend ?? [], 15, 512) ?>;
    const activityLabels = Object.keys(activityData);
    const activityValues = Object.values(activityData);

    const ctx = document.getElementById('activityChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: activityLabels.map(date => {
                    const d = new Date(date);
                    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                }),
                datasets: [{
                    label: 'Activity',
                    data: activityValues,
                    borderColor: '#0078d4',
                    backgroundColor: 'rgba(0, 120, 212, 0.05)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.1,
                    pointRadius: 4,
                    pointBackgroundColor: '#0078d4',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#262626',
                        padding: 12,
                        cornerRadius: 4,
                        titleFont: { size: 13, weight: '600' },
                        bodyFont: { size: 13 },
                        displayColors: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            font: { size: 11 },
                            color: '#a3a3a3'
                        },
                        grid: {
                            color: '#f5f5f5',
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: '#a3a3a3'
                        },
                        grid: { display: false },
                        border: { display: false }
                    }
                }
            }
        });
    }
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Projects\palabapay\resources\views/super/dashboard.blade.php ENDPATH**/ ?>