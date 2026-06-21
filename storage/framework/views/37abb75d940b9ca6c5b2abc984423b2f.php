<?php $__env->startSection('title', 'Audit Logs'); ?>
<?php $__env->startSection('page-title', 'Audit Logs'); ?>



<?php $__env->startSection('content'); ?>
<style>
    .al-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 1.25rem;
    }
    .al-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 1.5rem;
        background: #fafbfc;
        border-bottom: 1px solid #f1f5f9;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    /* Stat cards */
    .al-stats { display: grid; grid-template-columns: repeat(4,1fr); gap: 1rem; margin-bottom: 1.25rem; }
    .al-stat {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem 1.25rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .al-stat-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #94a3b8; }
    .al-stat-value { font-size: 1.5rem; font-weight: 700; color: #1e293b; line-height: 1.2; margin-top: 0.2rem; }
    .al-stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
    /* Filter bar */
    .al-filter-bar {
        display: flex;
        align-items: flex-end;
        gap: 0.75rem;
        padding: 0.85rem 1.5rem;
        background: #f8fafc;
        border-bottom: 1px solid #f1f5f9;
        flex-wrap: wrap;
    }
    .al-filter-group { display: flex; flex-direction: column; gap: 0.2rem; }
    .al-filter-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #94a3b8; }
    .al-filter-group .form-control,
    .al-filter-group .form-select {
        border: 1px solid #e2e8f0; border-radius: 6px;
        font-size: 0.85rem; padding: 0.35rem 0.65rem;
        background: #fff; min-width: 130px;
    }
    .al-filter-group .form-control:focus,
    .al-filter-group .form-select:focus {
        border-color: #0f4c81; box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    /* Quick filter pills */
    .al-quick-filters { display: flex; flex-wrap: wrap; gap: 0.4rem; padding: 0.75rem 1.5rem; border-bottom: 1px solid #f1f5f9; background: #fff; }
    .al-pill {
        display: inline-flex; align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.78rem; font-weight: 600;
        border: 1px solid #e2e8f0;
        color: #64748b; background: #f8fafc;
        text-decoration: none;
        transition: all 0.15s;
    }
    .al-pill:hover { border-color: #0f4c81; color: #0f4c81; background: #eff6ff; }
    .al-pill.active { border-color: #0f4c81; color: #0f4c81; background: #eff6ff; }
    .al-pill.danger { border-color: #fee2e2; color: #dc2626; background: #fff5f5; }
    .al-pill.danger:hover, .al-pill.danger.active { border-color: #dc2626; background: #fee2e2; }
    .al-pill.warn { border-color: #fef3c7; color: #d97706; background: #fffbeb; }
    .al-pill.warn:hover, .al-pill.warn.active { border-color: #d97706; background: #fef3c7; }
    /* Table */
    .al-table { width: 100%; border-collapse: collapse; }
    .al-table th {
        padding: 0.55rem 0.75rem;
        font-size: 0.7rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.06em;
        color: #94a3b8; background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .al-table td {
        padding: 0.65rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem; color: #374151;
        vertical-align: middle;
    }
    .al-table tr:last-child td { border-bottom: none; }
    .al-table tr:hover td { background: #fafbff; }
    /* Action button */
    .al-view-btn {
        display: inline-flex; align-items: center; gap: 0.3rem;
        padding: 0.25rem 0.7rem;
        border: 1px solid #e2e8f0; border-radius: 6px;
        font-size: 0.78rem; font-weight: 600; color: #64748b;
        background: #f8fafc; text-decoration: none;
        transition: all 0.15s;
    }
    .al-view-btn:hover { border-color: #0f4c81; color: #0f4c81; background: #eff6ff; }
    /* Severity badges */
    .sev-critical { display:inline-flex;align-items:center;gap:0.3rem;padding:0.2rem 0.6rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#fee2e2;color:#dc2626; }
    .sev-high     { display:inline-flex;align-items:center;gap:0.3rem;padding:0.2rem 0.6rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#fef3c7;color:#d97706; }
    .sev-medium   { display:inline-flex;align-items:center;gap:0.3rem;padding:0.2rem 0.6rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#dbeafe;color:#2563eb; }
    .sev-low      { display:inline-flex;align-items:center;gap:0.3rem;padding:0.2rem 0.6rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#f1f5f9;color:#64748b; }
    .action-pill  { display:inline-block;padding:0.15rem 0.55rem;border-radius:5px;font-size:0.75rem;font-weight:600;background:#f1f5f9;color:#374151; }
    /* Section divider */
    .al-section-divider {
        display: flex; justify-content: space-between; align-items: center;
        padding: 0.5rem 0; margin: 0 0 0.5rem;
        border-bottom: 2px solid #e2e8f0;
    }
    .al-section-label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; }
    /* Collapsible advanced filters */
    .al-adv-body { padding: 1rem 1.5rem; background: #fff; }
    @media (max-width: 767px) {
        .al-stats { grid-template-columns: repeat(2,1fr); }
        .al-topbar { padding: 0.85rem 1rem; }
        .al-topbar a { width: 100%; text-align: center; }
        .al-filter-bar { padding: 0.75rem 1rem; }
        .al-filter-group { width: 100%; }
        .al-filter-group .form-control, .al-filter-group .form-select { min-width: 100%; }
        .al-quick-filters { padding: 0.6rem 1rem; }
        .al-table th:nth-child(4), .al-table td:nth-child(4),
        .al-table th:nth-child(6), .al-table td:nth-child(6),
        .al-table th:nth-child(7), .al-table td:nth-child(7) { display: none; }
        .al-adv-body { padding: 0.75rem 1rem; }
    }
</style>

<!-- Stat cards -->
<div class="al-stats">
    <div class="al-stat">
        <div>
            <div class="al-stat-label">Total Events</div>
            <div class="al-stat-value"><?php echo e(number_format($logs->total())); ?></div>
        </div>
        <div class="al-stat-icon" style="background:#eff6ff;color:#0f4c81;"><i class="bi bi-list-ul"></i></div>
    </div>
    <div class="al-stat">
        <div>
            <div class="al-stat-label">Critical</div>
            <div class="al-stat-value" style="color:#dc2626;"><?php echo e($logs->where('severity','critical')->count()); ?></div>
        </div>
        <div class="al-stat-icon" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-exclamation-octagon"></i></div>
    </div>
    <div class="al-stat">
        <div>
            <div class="al-stat-label">High Severity</div>
            <div class="al-stat-value" style="color:#d97706;"><?php echo e($logs->where('severity','high')->count()); ?></div>
        </div>
        <div class="al-stat-icon" style="background:#fef3c7;color:#d97706;"><i class="bi bi-exclamation-triangle"></i></div>
    </div>
    <div class="al-stat">
        <div>
            <div class="al-stat-label">This Page</div>
            <div class="al-stat-value"><?php echo e($logs->count()); ?></div>
        </div>
        <div class="al-stat-icon" style="background:#f1f5f9;color:#64748b;"><i class="bi bi-file-text"></i></div>
    </div>
</div>

<!-- Main card -->
<div class="al-card">

    <!-- Top bar -->
    <div class="al-topbar">
        <div>
            <div class="fw-bold" style="font-size:1.05rem;color:#1e293b;">Audit Logs</div>
            <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;margin-top:1px;">System activity and security event trail</div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportData('csv')"><i class="bi bi-filetype-csv me-1"></i>CSV</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportData('pdf')"><i class="bi bi-file-pdf me-1"></i>PDF</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportData('json')"><i class="bi bi-braces me-1"></i>JSON</button>
        </div>
    </div>

    <!-- Quick filter pills -->
    <div class="al-quick-filters">
        <a href="<?php echo e(route('super.audits.index', ['from' => now()->toDateString()])); ?>"
           class="al-pill <?php echo e(($filters['from'] ?? '') === now()->toDateString() && !isset($filters['to']) ? 'active' : ''); ?>">
            <i class="bi bi-calendar-day me-1"></i>Today
        </a>
        <a href="<?php echo e(route('super.audits.index', ['from' => now()->subDays(7)->toDateString()])); ?>"
           class="al-pill <?php echo e(($filters['from'] ?? '') === now()->subDays(7)->toDateString() ? 'active' : ''); ?>">
            <i class="bi bi-calendar-week me-1"></i>Last 7 Days
        </a>
        <a href="<?php echo e(route('super.audits.index', ['from' => now()->subDays(30)->toDateString()])); ?>"
           class="al-pill <?php echo e(($filters['from'] ?? '') === now()->subDays(30)->toDateString() ? 'active' : ''); ?>">
            <i class="bi bi-calendar-month me-1"></i>Last 30 Days
        </a>
        <a href="<?php echo e(route('super.audits.index', ['action' => 'auth.login_failed'])); ?>"
           class="al-pill danger <?php echo e(($filters['action'] ?? '') === 'auth.login_failed' ? 'active' : ''); ?>">
            <i class="bi bi-shield-x me-1"></i>Failed Logins
        </a>
        <a href="<?php echo e(route('super.audits.index', ['severity' => 'critical'])); ?>"
           class="al-pill danger <?php echo e(($filters['severity'] ?? '') === 'critical' ? 'active' : ''); ?>">
            <i class="bi bi-exclamation-octagon me-1"></i>Critical
        </a>
        <a href="<?php echo e(route('super.audits.index', ['severity' => 'high'])); ?>"
           class="al-pill warn <?php echo e(($filters['severity'] ?? '') === 'high' ? 'active' : ''); ?>">
            <i class="bi bi-exclamation-triangle me-1"></i>High
        </a>
        <?php if($savedFilters->isNotEmpty()): ?>
            <?php $__currentLoopData = $savedFilters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $savedFilter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('super.audits.index', $savedFilter->filters)); ?>" class="al-pill">
                <i class="bi bi-bookmark me-1"></i><?php echo e($savedFilter->name); ?><?php if($savedFilter->is_default): ?> <i class="bi bi-star-fill ms-1" style="font-size:0.65rem;"></i><?php endif; ?>
            </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
        <button type="button" class="al-pill" onclick="document.getElementById('advFilters').classList.toggle('d-none')" style="cursor:pointer;border:none;">
            <i class="bi bi-sliders me-1"></i>Filters
        </button>
        <button type="button" class="al-pill" onclick="saveCurrentFilter()" style="cursor:pointer;border:none;">
            <i class="bi bi-bookmark-plus me-1"></i>Save
        </button>
        <?php if(array_filter($filters)): ?>
        <a href="<?php echo e(route('super.audits.index')); ?>" class="al-pill danger"><i class="bi bi-x me-1"></i>Clear</a>
        <?php endif; ?>
    </div>

    <!-- Advanced filters (collapsed) -->
    <div id="advFilters" class="d-none">
        <form method="GET" action="<?php echo e(route('super.audits.index')); ?>">
            <div class="al-filter-bar">
                <div class="al-filter-group">
                    <span class="al-filter-label">Search</span>
                    <input type="text" name="q" value="<?php echo e($filters['q'] ?? ''); ?>" class="form-control" placeholder="user, action, ip...">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">User</span>
                    <select name="user_id" class="form-select">
                        <option value="">All</option>
                        <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($u->id); ?>" <?php if((string)($filters['user_id'] ?? '') === (string)$u->id): echo 'selected'; endif; ?>><?php echo e($u->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">Action</span>
                    <select name="action" class="form-select">
                        <option value="">All</option>
                        <?php $__currentLoopData = $actions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($key); ?>" <?php if((string)($filters['action'] ?? '') === (string)$key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">Severity</span>
                    <select name="severity" class="form-select">
                        <option value="">All</option>
                        <?php $__currentLoopData = $severities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($key); ?>" <?php if((string)($filters['severity'] ?? '') === (string)$key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">IP</span>
                    <input type="text" name="ip" value="<?php echo e($filters['ip'] ?? ''); ?>" class="form-control" placeholder="127.0.0.1">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">From</span>
                    <input type="date" name="from" value="<?php echo e($filters['from'] ?? ''); ?>" class="form-control">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">To</span>
                    <input type="date" name="to" value="<?php echo e($filters['to'] ?? ''); ?>" class="form-control">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">Resource Type</span>
                    <input type="text" name="auditable_type" value="<?php echo e($filters['auditable_type'] ?? ''); ?>" class="form-control" placeholder="App\Models\Bill">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">Resource ID</span>
                    <input type="number" name="auditable_id" value="<?php echo e($filters['auditable_id'] ?? ''); ?>" class="form-control" placeholder="123">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">Session ID</span>
                    <input type="text" name="session_id" value="<?php echo e($filters['session_id'] ?? ''); ?>" class="form-control" placeholder="abc123...">
                </div>
                <div class="d-flex gap-2 align-items-end" style="padding-bottom:1px;">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Apply</button>
                    <a href="<?php echo e(route('super.audits.index')); ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="table-responsive">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Severity</th>
                    <th>User</th>
                    <th>Biller</th>
                    <th>Action</th>
                    <th>Resource</th>
                    <th>IP</th>
                    <th style="text-align:right;"></th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td>
                            <span style="font-size:0.82rem;color:#1e293b;font-weight:500;"><?php echo e($log->created_at->format('M j, Y')); ?></span><br>
                            <span style="font-size:0.75rem;color:#94a3b8;"><?php echo e($log->created_at->format('H:i:s')); ?></span>
                        </td>
                        <td>
                            <?php $sev = $log->severity ?? 'low'; ?>
                            <span class="sev-<?php echo e($sev); ?>"><?php echo e(ucfirst($sev)); ?></span>
                        </td>
                        <td>
                            <span style="font-size:0.85rem;color:#1e293b;"><?php echo e($log->user->name ?? 'system'); ?></span>
                        </td>
                        <td style="color:#64748b;font-size:0.85rem;"><?php echo e($log->biller->name ?? '—'); ?></td>
                        <td><span class="action-pill"><?php echo e($log->action_label); ?></span></td>
                        <td>
                            <?php if($log->auditable_type): ?>
                                <span style="font-size:0.82rem;color:#374151;"><?php echo e(class_basename($log->auditable_type)); ?></span>
                                <?php if($log->auditable_id): ?>
                                    <span style="font-size:0.75rem;color:#94a3b8;"> #<?php echo e($log->auditable_id); ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color:#cbd5e1;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:0.8rem;color:#64748b;"><?php echo e($log->ip ?? '—'); ?></td>
                        <td style="text-align:right;">
                            <a href="<?php echo e(route('super.audits.show', $log)); ?>" class="al-view-btn">
                                <i class="bi bi-eye"></i> View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:3rem 1rem;color:#94a3b8;">
                            <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:0.5rem;"></i>
                            No audit logs found
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div style="padding:0.75rem 1.5rem;border-top:1px solid #f1f5f9;">
        <?php echo e($logs->links()); ?>

    </div>

</div>

<script>
function exportData(format) {
    const params = new URLSearchParams(window.location.search);
    params.set('format', format);
    window.location.href = '<?php echo e(route("super.audits.export")); ?>?' + params.toString();
}

function saveCurrentFilter() {
    const name = prompt('Enter a name for this filter:');
    if (!name) return;
    
    const params = new URLSearchParams(window.location.search);
    const filters = Object.fromEntries(params.entries());
    
    fetch('<?php echo e(route("super.audits.save-filter")); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
        },
        body: JSON.stringify({
            name: name,
            filters: filters,
            is_default: false
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Filter saved successfully!');
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to save filter');
    });
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Projects\palabapay\resources\views/super/audits/index.blade.php ENDPATH**/ ?>