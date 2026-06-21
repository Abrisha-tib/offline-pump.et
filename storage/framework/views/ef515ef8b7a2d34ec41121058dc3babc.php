<?php $__env->startSection('title', __('customers.title')); ?>
<?php $__env->startSection('page-title'); ?>
    <div class="d-flex justify-content-between align-items-center w-100">
        <span><?php echo e(__('customers.title')); ?></span>
        <div class="d-flex gap-2 d-md-none">
            <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#printQrModal" title="<?php echo e(__('customers.qr.bulk_print')); ?>">
                <i class="bi bi-qr-code"></i>
            </button>
            <a href="<?php echo e(route('customers.import')); ?>" class="btn btn-sm btn-outline-secondary" title="<?php echo e(__('customers.import.button')); ?>">
                <i class="bi bi-upload"></i>
            </a>
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="csv"><i class="bi bi-filetype-csv me-2"></i><?php echo e(__('customers.export.csv')); ?></a></li>
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="xlsx"><i class="bi bi-filetype-xlsx me-2"></i><?php echo e(__('customers.export.excel')); ?></a></li>
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="pdf"><i class="bi bi-filetype-pdf me-2"></i><?php echo e(__('customers.export.pdf')); ?></a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="print"><i class="bi bi-printer me-2"></i><?php echo e(__('customers.qr.print')); ?></a></li>
                </ul>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('breadcrumb'); ?>
<div class="breadcrumb">
    <a href="<?php echo e(route('dashboard')); ?>"><?php echo e(__('app.nav.dashboard')); ?></a>
    <span class="separator">/</span>
    <span class="active"><?php echo e(__('app.nav.customers')); ?></span>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('actions'); ?>
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create_customers')): ?>
    <a href="<?php echo e(route('customers.create')); ?>" class="btn btn-primary" title="<?php echo e(__('customers.add_new')); ?>">
        <span class="d-none d-sm-inline"><?php echo e(__('customers.add_new')); ?></span>
        <i class="bi bi-plus-lg d-sm-none"></i>
    </a>
    <?php endif; ?>
    <button type="button" class="btn btn-outline-info d-none d-md-inline" data-bs-toggle="modal" data-bs-target="#printQrModal" title="<?php echo e(__('customers.qr.bulk_print')); ?>">
        <span class="d-none d-sm-inline"><?php echo e(__('customers.qr.bulk_print')); ?></span>
        <i class="bi bi-qr-code d-sm-none"></i>
    </button>
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create_customers')): ?>
    <a href="<?php echo e(route('customers.import')); ?>" class="btn btn-outline-secondary d-none d-md-inline" title="<?php echo e(__('customers.import.button')); ?>">
        <span class="d-none d-sm-inline"><?php echo e(__('customers.import.button')); ?></span>
        <i class="bi bi-upload d-sm-none"></i>
    </a>
    <?php endif; ?>
    <div class="btn-group d-none d-md-inline">
        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="d-none d-sm-inline"><?php echo e(__('customers.export.button')); ?></span>
            <i class="bi bi-download d-sm-none"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="csv"><i class="bi bi-filetype-csv me-2"></i><?php echo e(__('customers.export.csv')); ?></a></li>
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="xlsx"><i class="bi bi-filetype-xlsx me-2"></i><?php echo e(__('customers.export.excel')); ?></a></li>
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="pdf"><i class="bi bi-filetype-pdf me-2"></i><?php echo e(__('customers.export.pdf')); ?></a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="print"><i class="bi bi-printer me-2"></i><?php echo e(__('customers.qr.print')); ?></a></li>
        </ul>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<style>
    .cu-index-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .cu-index-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.1rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fafbfc;
        border-radius: 10px 10px 0 0;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .cu-index-filters {
        display: flex;
        align-items: flex-end;
        gap: 1rem;
        padding: 0.9rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
        flex-wrap: wrap;
    }
    .cu-filter-group { display: flex; flex-direction: column; gap: 0.25rem; }
    .cu-filter-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
    }
    .cu-filter-group .form-control,
    .cu-filter-group .form-select {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.85rem;
        padding: 0.35rem 0.65rem;
        background: #fff;
        min-width: 140px;
    }
    .cu-filter-group .form-control:focus,
    .cu-filter-group .form-select:focus {
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    .cu-apply-btn { background:#0f4c81; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; cursor:pointer; transition:background 0.15s; white-space:nowrap; text-decoration:none; display:inline-flex;align-items:center; }
    .cu-apply-btn:hover { background:#0d3d6b; }
    .cu-reset-btn { background:#fff; color:#64748b; border:1px solid #e2e8f0; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; text-decoration:none; display:inline-flex;align-items:center; }
    .cu-reset-btn:hover { border-color:#0f4c81; color:#0f4c81; }
    .cu-table { width: 100%; border-collapse: collapse; }
    .cu-table th {
        padding: 0.6rem 1rem;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .cu-table td {
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #374151;
        vertical-align: middle;
    }
    .cu-table tr:last-child td { border-bottom: none; }
    .cu-table tr:hover td { background: #fafbff; }
    .cu-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .cu-badge-active { background: #dcfce7; color: #166534; }
    .cu-badge-inactive { background: #f1f5f9; color: #64748b; }
    .cu-action-btn {
        background: none;
        border: none;
        padding: 0.3rem 0.4rem;
        border-radius: 5px;
        cursor: pointer;
        font-size: 1rem;
        transition: background 0.12s, color 0.12s;
        color: #94a3b8;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }
    .cu-action-btn:hover { background: #f1f5f9; }
    .cu-action-btn.view:hover  { color: #0f4c81; }
    .cu-action-btn.edit:hover  { color: #d97706; }
    .cu-action-btn.qr:hover   { color: #0f4c81; }
    .cu-action-btn.del:hover   { color: #dc2626; }
    .cu-index-footer {
        padding: 0.75rem 1.5rem;
        border-top: 1px solid #f1f5f9;
        background: #f8fafc;
        border-radius: 0 0 10px 10px;
    }
    .copy-btn { 
        background: none; 
        border: none; 
        padding: 0.2rem; 
        cursor: pointer; 
        color: #94a3b8; 
        transition: color 0.15s; 
        display: inline-flex;
        align-items: center;
    }
    .copy-btn:hover { color: #0f4c81; }
    .bulk-checkbox {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: #0f4c81;
    }
    .bulk-actions-bar {
        display: none;
        padding: 0.75rem 1.5rem;
        background: #eff6ff;
        border-bottom: 1px solid #dbeafe;
        align-items: center;
        gap: 1rem;
    }
    .bulk-actions-bar.show { display: flex; }
    .bulk-selected-count {
        font-size: 0.85rem;
        font-weight: 600;
        color: #1e40af;
    }
    /* Prevent dropdown clipping in table-responsive */
    .table-responsive {
        overflow: visible !important;
    }
    @media (max-width: 992px) {
        .table-responsive {
            overflow-x: auto !important;
        }
        .cu-index-topbar { flex-wrap: wrap; gap: 0.75rem; padding: 0.9rem 1rem; }
        .cu-index-topbar .d-flex { width: 100%; }
        .cu-index-filters { gap: 0.6rem; padding: 0.75rem 1rem; }
        .cu-filter-group .form-control,
        .cu-filter-group .form-select { min-width: 100%; }
        .cu-filter-group { width: 100%; }
        .cu-index-filters .d-flex { width: 100%; }
        .cu-table th:nth-child(2),
        .cu-table td:nth-child(2) { display: none; }
    }
    @media (max-width: 576px) {
        .cu-table th:nth-child(3),
        .cu-table td:nth-child(3),
        .cu-table th:nth-child(5),
        .cu-table td:nth-child(5),
        .cu-table th:nth-child(6),
        .cu-table td:nth-child(6) { display: none; }
    }
    @media (min-width:992px) {
        .filter-collapse-mobile { display: block !important; }
    }
</style>

<div style="display:flex; justify-content:flex-start; padding:0.5rem 0;">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapseCustomers">
        <i class="bi bi-funnel me-1"></i><?php echo e(__('meter_readings.filters.filter')); ?>

    </button>
</div>


<form method="GET" action="<?php echo e(route('customers.index')); ?>" id="perPageForm">
    <?php $__currentLoopData = $filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if($value && !in_array($key, ['_token', '_method', 'page', 'per_page'])): ?>
            <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="cu-index-card">
        <div class="cu-index-topbar">
            <span class="al-card-title"><i class="bi bi-people me-1"></i><?php echo e(__('customers.title')); ?></span>
        </div>
        <div class="collapse filter-collapse-mobile <?php echo e(!empty(array_filter($filters)) ? 'show' : ''); ?>" id="filterCollapseCustomers">
            <div class="cu-index-filters">
                <div class="cu-filter-group" style="flex:2;min-width:200px;">
                    <span class="cu-filter-label"><?php echo e(__('customers.search.search')); ?></span>
                    <input type="text" name="q" value="<?php echo e($filters['q'] ?? ''); ?>" class="form-control" placeholder="<?php echo e(__('customers.search.placeholder')); ?>">
                </div>
                <div class="cu-filter-group" style="flex:1;min-width:140px;">
                    <span class="cu-filter-label"><?php echo e(__('customers.filters.status')); ?></span>
                    <select name="status" class="form-select">
                        <option value=""><?php echo e(__('customers.filters.all')); ?></option>
                        <?php $__currentLoopData = ['active' => __('customers.status.active'), 'inactive' => __('customers.status.inactive')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($key); ?>" <?php if((string)($filters['status'] ?? '') === (string)$key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div style="display:flex;gap:0.5rem;padding-top:1.1rem;">
                    <button type="submit" class="cu-apply-btn"><i class="bi bi-search me-1"></i><?php echo e(__('customers.search.filter')); ?></button>
                    <a href="<?php echo e(route('customers.index')); ?>" class="cu-reset-btn"><?php echo e(__('customers.search.reset')); ?></a>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <div class="bulk-actions-bar" id="bulkActionsBar">
                <span class="bulk-selected-count">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    <span id="selectedCount">0</span> <?php echo e(__('customers.bulk_delete.selected')); ?>

                </span>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-danger" id="bulkDeleteBtn" data-bs-toggle="modal" data-bs-target="#bulkDeleteModal">
                        <i class="bi bi-trash me-1"></i><?php echo e(__('customers.bulk_delete.delete_selected')); ?>

                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearSelectionBtn">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
            <table class="cu-table">
                <thead>
                    <tr>
                        <th style="width: 1%;">
                            <input type="checkbox" class="bulk-checkbox" id="selectAllCheckbox">
                        </th>
                        <th style="width: 1%;"><?php echo e(__('customers.table.number')); ?></th>
                        <th><?php echo e(__('customers.table.reference')); ?></th>
                        <th><?php echo e(__('customers.table.name')); ?></th>
                        <th><?php echo e(__('customers.table.meter')); ?></th>
                        <th><?php echo e(__('customers.table.phone')); ?></th>
                        <th><?php echo e(__('customers.table.status')); ?></th>
                        <th class="text-center"><?php echo e(__('customers.table.actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr style="cursor: pointer;" onclick="window.location='<?php echo e(route('customers.show', $customer)); ?>'">
                            <td onclick="event.stopPropagation()">
                                <input type="checkbox" class="bulk-checkbox row-checkbox" value="<?php echo e($customer->id); ?>" data-name="<?php echo e($customer->name); ?>">
                            </td>
                            <td class="text-muted">
                                <?php echo e(($customers->currentPage() - 1) * $customers->perPage() + $loop->iteration); ?>

                            </td>
                            <td>
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span><?php echo e($customer->reference_code); ?></span>
                                    <button type="button" class="btn btn-sm btn-link p-0 text-secondary copy-btn" 
                                            data-copy="<?php echo e($customer->reference_code); ?>" 
                                            title="Copy reference code"
                                            style="text-decoration: none; line-height: 1;">
                                        <svg class="copy-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                                            <path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1v-1z"/>
                                            <path d="M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5h3zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3z"/>
                                        </svg>
                                    </button>
                                </span>
                            </td>
                            <td><?php echo e($customer->name); ?></td>
                            <td><?php echo e($customer->meter_no); ?></td>
                            <td><?php echo e($customer->phone); ?></td>
                            <td onclick="event.stopPropagation()">
                                <?php if($customer->status === 'active'): ?>
                                    <span class="cu-badge cu-badge-active"><i class="bi bi-check-circle"></i><?php echo e(__('customers.status.active')); ?></span>
                                <?php else: ?>
                                    <span class="cu-badge cu-badge-inactive"><i class="bi bi-x-circle"></i><?php echo e(__('customers.status.inactive')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" onclick="event.stopPropagation()">
                                <!-- Desktop: Inline buttons -->
                                <div class="d-none d-md-inline">
                                    <a href="<?php echo e(route('customers.show', $customer)); ?>" class="cu-action-btn view" title="<?php echo e(__('customers.modal.view')); ?>">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('edit_customers')): ?>
                                    <a href="<?php echo e(route('customers.edit', $customer)); ?>" class="cu-action-btn edit" title="<?php echo e(__('customers.modal.edit')); ?>">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_customer_qr')): ?>
                                    <a href="<?php echo e(route('customers.qr', $customer)); ?>"
                                       download="qr-<?php echo e($customer->reference_code); ?>.png"
                                       class="cu-action-btn qr" title="<?php echo e(__('customers.qr.download')); ?>">
                                        <i class="bi bi-qr-code"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete_customers')): ?>
                                    <button type="button" class="cu-action-btn del" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo e($customer->id); ?>" title="<?php echo e(__('customers.modal.delete')); ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <!-- Mobile: Dropdown -->
                                <div class="dropdown d-md-none">
                                    <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="<?php echo e(route('customers.show', $customer)); ?>">
                                                <i class="bi bi-eye me-2"></i><?php echo e(__('customers.modal.view')); ?>

                                            </a>
                                        </li>
                                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('edit_customers')): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?php echo e(route('customers.edit', $customer)); ?>">
                                                <i class="bi bi-pencil me-2"></i><?php echo e(__('customers.modal.edit')); ?>

                                            </a>
                                        </li>
                                        <?php endif; ?>
                                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_customer_qr')): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?php echo e(route('customers.qr', $customer)); ?>" download="qr-<?php echo e($customer->reference_code); ?>.png">
                                                <i class="bi bi-qr-code me-2"></i><?php echo e(__('customers.qr.download')); ?>

                                            </a>
                                        </li>
                                        <?php endif; ?>
                                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete_customers')): ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo e($customer->id); ?>">
                                                <i class="bi bi-trash me-2"></i><?php echo e(__('customers.modal.delete')); ?>

                                            </button>
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted"><?php echo e(__('customers.search.no_results')); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="cu-index-footer">
            <?php echo e($customers->links('vendor.pagination.bootstrap-5-custom', ['perPage' => $perPage])); ?>

        </div>
    </div>
</form>


<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete_customers')): ?>
<?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="modal fade" id="deleteModal<?php echo e($customer->id); ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo e($customer->id); ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mx-3 mx-sm-auto" style="max-width: 400px;">
            <div class="modal-content">
                <div class="modal-header border-0" style="background: #fafbfc; border-bottom: 1px solid #f1f5f9;">
                    <h5 class="modal-title" id="deleteModalLabel<?php echo e($customer->id); ?>"><?php echo e(__('customers.modal.delete_title')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="text-danger" viewBox="0 0 16 16">
                            <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                        </svg>
                    </div>
                    <p class="mb-1 fw-semibold text-danger"><?php echo e(__('customers.modal.delete_confirm')); ?></p>
                    <p class="text-muted small mb-0">
                        <strong><?php echo e($customer->name); ?></strong> (<?php echo e($customer->reference_code); ?>)
                    </p>
                    <p class="text-danger small mt-2 mb-0 fw-bold">⚠️ <?php echo e(__('customers.modal.delete_warning')); ?></p>
                </div>
                <div class="modal-footer border-0" style="background: #f8fafc; border-top: 1px solid #f1f5f9;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('customers.modal.cancel')); ?></button>
                    <form method="POST" action="<?php echo e(route('customers.destroy', $customer)); ?>" class="d-inline">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="btn btn-danger"><?php echo e(__('customers.modal.delete')); ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>


<div class="modal fade" id="printQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-3 mx-sm-auto" style="max-width: 400px;">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:40px;height:40px;background:#dbeafe;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-qr-code text-primary fs-5"></i>
                    </div>
                    <h5 class="modal-title mb-0"><?php echo e(__('customers.qr.bulk_print')); ?></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="<?php echo e(route('customers.print-qr')); ?>" target="_blank">
                <div class="modal-body pt-3">
                    <p class="text-muted mb-3"><?php echo e(__('customers.qr.bulk_print_help')); ?></p>
                    <div class="row g-2">
                        <div class="col-6">
                            <label for="printFrom" class="form-label small text-muted"><?php echo e(__('customers.qr.from_row')); ?></label>
                            <input type="number" name="from" id="printFrom" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-6">
                            <label for="printTo" class="form-label small text-muted"><?php echo e(__('customers.qr.to_row')); ?></label>
                            <input type="number" name="to" id="printTo" class="form-control" min="1" value="20" required>
                        </div>
                    </div>
                    <?php if($filters['q'] ?? ''): ?>
                        <input type="hidden" name="q" value="<?php echo e($filters['q']); ?>">
                    <?php endif; ?>
                    <?php if($filters['status'] ?? ''): ?>
                        <input type="hidden" name="status" value="<?php echo e($filters['status']); ?>">
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo e(__('customers.modal.cancel')); ?></button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-printer me-1"></i><?php echo e(__('customers.qr.print')); ?>

                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="exportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-3 mx-sm-auto" style="max-width: 400px;">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:40px;height:40px;background:#d1fae5;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-file-earmark-arrow-down text-success fs-5"></i>
                    </div>
                    <h5 class="modal-title mb-0"><?php echo e(__('customers.export.button')); ?></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="<?php echo e(route('customers.export', 'csv')); ?>" id="exportForm">
                <div class="modal-body pt-3">
                    <p class="text-muted mb-3"><?php echo e(__('customers.export.help')); ?></p>

                    <div class="row g-2">
                        <div class="col-6">
                            <label for="exportFrom" class="form-label small text-muted"><?php echo e(__('customers.qr.from_row')); ?></label>
                            <input type="number" name="from" id="exportFrom" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-6">
                            <label for="exportTo" class="form-label small text-muted"><?php echo e(__('customers.qr.to_row')); ?></label>
                            <input type="number" name="to" id="exportTo" class="form-control" min="1" value="100" required>
                        </div>
                    </div>
                    <?php if($filters['q'] ?? ''): ?>
                        <input type="hidden" name="q" value="<?php echo e($filters['q']); ?>">
                    <?php endif; ?>
                    <?php if($filters['status'] ?? ''): ?>
                        <input type="hidden" name="status" value="<?php echo e($filters['status']); ?>">
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo e(__('customers.modal.cancel')); ?></button>
                    <button type="submit" class="btn btn-primary" id="exportSubmitBtn">
                        <i class="bi bi-download me-1"></i><?php echo e(__('customers.export.button')); ?>

                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="bulkDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-3 mx-sm-auto" style="max-width: 420px;">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:40px;height:40px;background:#fee2e2;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-trash text-danger fs-5"></i>
                    </div>
                    <h5 class="modal-title mb-0"><?php echo e(__('customers.bulk_delete.confirm_title')); ?></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?php echo e(route('customers.bulk-destroy')); ?>" id="bulkDeleteForm">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <div id="bulkDeleteIdsContainer"></div>
                <div class="modal-body pt-3">
                    <p class="text-muted mb-3">
                        <?php echo __('customers.bulk_delete.confirm_message', ['count' => '<span id="bulkDeleteCount">0</span>']); ?>

                    </p>
                    
                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:8px;padding:1rem;margin-bottom:1rem;">
                        <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;margin-bottom:0.5rem;"><?php echo e(__('customers.bulk_delete.customers_to_delete')); ?></div>
                        <ul id="bulkDeleteNames" style="margin:0;padding-left:1.2rem;font-size:0.85rem;color:#374151;"></ul>
                    </div>
                    
                    <div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;">
                        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                        <div><?php echo e(__('customers.bulk_delete.warning')); ?></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo e(__('customers.modal.cancel')); ?></button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i><?php echo e(__('customers.bulk_delete.delete_button')); ?>

                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
function initCustomerIndex() {
    // ── Copy button ──────────────────────────────────────────────
    const COPY_PATHS = `
        <path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1v-1z"/>
        <path d="M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5h3zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3z"/>`;
    const CHECK_PATHS = `
        <path d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z"/>`;

    function flash(btn) {
        const svg = btn.querySelector('svg');
        svg.innerHTML = CHECK_PATHS;
        svg.style.fill = '#198754';
        btn.disabled = true;
        setTimeout(() => {
            svg.innerHTML = COPY_PATHS;
            svg.style.fill = '';
            btn.disabled = false;
        }, 2000);
    }
    function copy(text, btn) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => flash(btn)).catch(() => fallback(text, btn));
        } else { fallback(text, btn); }
    }
    function fallback(text, btn) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;';
        document.body.appendChild(ta); ta.focus(); ta.select();
        try { document.execCommand('copy'); flash(btn); } catch (e) {}
        document.body.removeChild(ta);
    }
    document.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            copy(this.dataset.copy, this);
        });
    });

    // ── Status toggle ────────────────────────────────────────────
    const ACTIVE_COLOR   = '#198754';
    const INACTIVE_COLOR = '#d1d5db';
    const ACTIVE_LABEL   = '<?php echo e(__('customers.status.active')); ?>';
    const INACTIVE_LABEL = '<?php echo e(__('customers.status.inactive')); ?>';

    document.querySelectorAll('.status-toggle').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();

            const isActive = btn.dataset.status === 'active';
            const newActive = !isActive;
            const track = btn.querySelector('.toggle-track');
            const thumb = btn.querySelector('.toggle-thumb');
            const label = btn.querySelector('.toggle-label');

            // Optimistic update immediately
            setToggle(btn, track, thumb, label, newActive);
            btn.disabled = true;

            fetch(btn.dataset.url, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
                    'Accept': 'application/json',
                },
            })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
            .then(function (data) {
                btn.dataset.status = data.status;
            })
            .catch(function () {
                // Revert on failure
                setToggle(btn, track, thumb, label, isActive);
            })
            .finally(function () {
                btn.disabled = false;
            });
        });
    });

    function setToggle(btn, track, thumb, label, active) {
        track.style.background = active ? ACTIVE_COLOR : INACTIVE_COLOR;
        thumb.style.left       = active ? '16px' : '2px';
        label.textContent      = active ? ACTIVE_LABEL : INACTIVE_LABEL;
        btn.style.color        = active ? ACTIVE_COLOR : '#6b7280';
        btn.dataset.status     = active ? 'active' : 'inactive';
    }

    // Export modal — set format based on clicked dropdown item
    document.getElementById('exportModal').addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        const format = trigger && trigger.dataset.exportFormat ? trigger.dataset.exportFormat : 'csv';
        const form = document.getElementById('exportForm');
        const btn = document.getElementById('exportSubmitBtn');

        if (format === 'print') {
            form.setAttribute('action', '<?php echo e(route('customers.print')); ?>');
            btn.setAttribute('formtarget', '_blank');
            btn.innerHTML = '<i class="bi bi-printer me-1"></i><?php echo e(__('customers.qr.print')); ?>';
        } else {
            const baseAction = '<?php echo e(route('customers.export', 'csv')); ?>'.replace(/\/[^\/]+$/, '');
            form.setAttribute('action', baseAction + '/' + format);
            btn.removeAttribute('formtarget');
            btn.innerHTML = '<i class="bi bi-download me-1"></i><?php echo e(__('customers.export.button')); ?>';
        }
    });

    // ── Bulk selection ──────────────────────────────────────────────
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    const rowCheckboxes = document.querySelectorAll('.row-checkbox');
    const bulkActionsBar = document.getElementById('bulkActionsBar');
    const selectedCountSpan = document.getElementById('selectedCount');
    const clearSelectionBtn = document.getElementById('clearSelectionBtn');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');

    function updateBulkActions() {
        const selected = document.querySelectorAll('.row-checkbox:checked');
        const count = selected.length;
        
        selectedCountSpan.textContent = count;
        
        if (count > 0) {
            bulkActionsBar.classList.add('show');
            selectAllCheckbox.checked = count === rowCheckboxes.length;
        } else {
            bulkActionsBar.classList.remove('show');
            selectAllCheckbox.checked = false;
        }
    }

    selectAllCheckbox.addEventListener('change', function() {
        rowCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateBulkActions();
    });

    rowCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateBulkActions();
        });
    });

    clearSelectionBtn.addEventListener('click', function() {
        rowCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
        selectAllCheckbox.checked = false;
        updateBulkActions();
    });

    // Bulk delete modal - show selected customers
    document.getElementById('bulkDeleteModal').addEventListener('show.bs.modal', function() {
        console.log('Bulk delete modal opening...');
        const selected = document.querySelectorAll('.row-checkbox:checked');
        console.log('Selected checkboxes:', selected);
        const selectedIds = Array.from(selected).map(cb => cb.value);
        const selectedNames = Array.from(selected).map(cb => cb.dataset.name);
        console.log('Selected IDs:', selectedIds);
        console.log('Selected names:', selectedNames);
        
        // Clear previous hidden inputs
        const container = document.getElementById('bulkDeleteIdsContainer');
        container.innerHTML = '';
        
        // Create hidden inputs for each ID (FormData will convert to array)
        selectedIds.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            container.appendChild(input);
        });
        
        const countElement = document.getElementById('bulkDeleteCount');
        console.log('Count element:', countElement);
        countElement.textContent = selectedIds.length;
        console.log('Set count to:', selectedIds.length);
        
        const namesList = document.getElementById('bulkDeleteNames');
        namesList.innerHTML = selectedNames.slice(0, 3).map(name => `<li>${name}</li>`).join('');
        if (selectedNames.length > 3) {
            namesList.innerHTML += `<li class="text-muted">... and ${selectedNames.length - 3} more</li>`;
        }
    });

    // Handle bulk delete form submission
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');
    if (bulkDeleteForm) {
        window.formHandler.initAjax(bulkDeleteForm, {
            debounceMs: 500,
            loadingText: 'Deleting...',
            successMessage: 'Customers deleted successfully',
            onSuccess: (response) => {
                if (response.success) {
                    window.location.href = '<?php echo e(route('customers.index')); ?>';
                }
            }
        });
    }

    // Update status toggle to use httpClient
    document.querySelectorAll('.status-toggle').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();

            const isActive = btn.dataset.status === 'active';
            const newActive = !isActive;
            const track = btn.querySelector('.toggle-track');
            const thumb = btn.querySelector('.toggle-thumb');
            const label = btn.querySelector('.toggle-label');

            // Optimistic update immediately
            setToggle(btn, track, thumb, label, newActive);
            btn.disabled = true;

            window.http.patch(btn.dataset.url, {})
                .then(data => {
                    btn.dataset.status = data.status;
                })
                .catch(() => {
                    // Revert on failure
                    setToggle(btn, track, thumb, label, isActive);
                })
                .finally(() => {
                    btn.disabled = false;
                });
        });
    });
}

// Initialize on both standard load and turbo load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCustomerIndex);
} else {
    initCustomerIndex();
}
document.addEventListener('turbo:load', initCustomerIndex);
document.addEventListener('turbo:render', initCustomerIndex);
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Projects\palabapay\resources\views/admin/customers/index.blade.php ENDPATH**/ ?>