<?php $__env->startSection('title', 'Billers'); ?>
<?php $__env->startSection('page-title', 'Billers'); ?>



<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('billers.create')); ?>" class="btn btn-sm btn-primary">New Biller</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<style>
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
</style>
    <!-- Filter Tabs -->
    <div class="mb-3">
        <ul class="nav nav-tabs">
            <li class="nav-item">
                <a class="nav-link <?php echo e($filter === 'active' ? 'active' : ''); ?>" href="<?php echo e(route('billers.index', ['filter' => 'active'])); ?>">
                    Active Billers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo e($filter === 'trashed' ? 'active' : ''); ?>" href="<?php echo e(route('billers.index', ['filter' => 'trashed'])); ?>">
                    Trash
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo e($filter === 'all' ? 'active' : ''); ?>" href="<?php echo e(route('billers.index', ['filter' => 'all'])); ?>">
                    All Billers
                </a>
            </li>
        </ul>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="<?php echo e(route('billers.index')); ?>" class="row g-3">
                <input type="hidden" name="filter" value="<?php echo e($filter); ?>">
                
                <div class="col-md-6">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" class="form-control" id="search" name="search" value="<?php echo e(request('search')); ?>" placeholder="Name, code, or merchant ID...">
                </div>
                
                <div class="col-md-3">
                    <label for="active_filter" class="form-label">Status</label>
                    <select class="form-select" id="active_filter" name="active_filter">
                        <option value="">All Statuses</option>
                        <option value="1" <?php echo e(request('active_filter') === '1' ? 'selected' : ''); ?>>Active</option>
                        <option value="0" <?php echo e(request('active_filter') === '0' ? 'selected' : ''); ?>>Inactive</option>
                    </select>
                </div>
                
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-1" viewBox="0 0 16 16">
                            <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                        </svg>
                        Filter
                    </button>
                    <?php if(request()->hasAny(['search', 'active_filter'])): ?>
                        <a href="<?php echo e(route('billers.index', ['filter' => $filter])); ?>" class="btn btn-secondary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-1" viewBox="0 0 16 16">
                                <path d="M2.146 2.854a.5.5 0 1 1 .708-.708L8 7.293l5.146-5.147a.5.5 0 0 1 .708.708L8.707 8l5.147 5.146a.5.5 0 0 1-.708.708L8 8.707l-5.146 5.147a.5.5 0 0 1-.708-.708L7.293 8 2.146 2.854Z"/>
                            </svg>
                            Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Mass Actions Bar -->
    <div class="bulk-actions-bar" id="massActionsBar">
        <span class="bulk-selected-count">
            <i class="bi bi-check-circle-fill me-1"></i>
            <span id="selectedCount">0</span> biller(s) selected
        </span>
        <div class="btn-group">
            <?php if($filter === 'trashed'): ?>
                <button type="button" class="btn btn-sm btn-success" onclick="massRestore()">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Restore
                </button>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#massForceDeleteModal">
                    <i class="bi bi-trash me-1"></i>Delete Permanently
                </button>
            <?php else: ?>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#massDeleteModal">
                    <i class="bi bi-trash me-1"></i>Move to Trash
                </button>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearSelection()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 40px;">
                                <input type="checkbox" id="selectAll" class="form-check-input" onchange="toggleSelectAll(this)">
                            </th>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Merchant</th>
                            <th>Active</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $billers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $biller): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="<?php echo e($biller->trashed() ? 'table-secondary' : ''); ?>">
                                <td>
                                    <input type="checkbox" class="form-check-input biller-checkbox" value="<?php echo e($biller->id); ?>" data-name="<?php echo e($biller->name); ?>" onchange="updateSelection()">
                                </td>
                                <td>
                                    <?php echo e($biller->name); ?>

                                    <?php if($biller->trashed()): ?>
                                        <span class="badge bg-secondary ms-1">Trashed</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo e($biller->biller_code); ?></td>
                                <td><?php echo e($biller->merchant_id ?? '—'); ?></td>
                                <td>
                                    <span class="badge text-bg-<?php echo e($biller->active ? 'success' : 'secondary'); ?>"><?php echo e($biller->active ? 'Yes' : 'No'); ?></span>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                                <path d="M9.5 13a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/>
                                            </svg>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <?php if($biller->trashed()): ?>
                                                <li>
                                                    <form method="POST" action="<?php echo e(route('billers.restore', $biller->id)); ?>" class="d-inline">
                                                        <?php echo csrf_field(); ?>
                                                        <button type="submit" class="dropdown-item text-success">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-2" viewBox="0 0 16 16">
                                                                <path d="M8 3a5 5 0 1 0 4.546 2.914.5.5 0 0 1 .908-.417A6 6 0 1 1 8 2v1z"/>
                                                                <path d="M8 4.466V.534a.25.25 0 0 1 .41-.192l2.36 1.966c.12.1.12.284 0 .384L8.41 4.658A.25.25 0 0 1 8 4.466z"/>
                                                            </svg>
                                                            Restore
                                                        </button>
                                                    </form>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#forceDeleteModal<?php echo e($biller->id); ?>">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-2" viewBox="0 0 16 16">
                                                            <path d="M2.5 1a1 1 0 0 0-1 1v1a1 1 0 0 0 1 1H3v9a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V4h.5a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H10a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1H2.5zm3 4a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 .5-.5zM8 5a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7A.5.5 0 0 1 8 5zm3 .5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 1 0z"/>
                                                        </svg>
                                                        Delete Permanently
                                                    </button>
                                                </li>
                                            <?php else: ?>
                                                <li>
                                                    <a class="dropdown-item" href="<?php echo e(route('billers.show', $biller)); ?>">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-2" viewBox="0 0 16 16">
                                                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                                                        </svg>
                                                        View
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="<?php echo e(route('billers.edit', $biller)); ?>">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-2" viewBox="0 0 16 16">
                                                            <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>
                                                        </svg>
                                                        Edit
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo e($biller->id); ?>">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="me-2" viewBox="0 0 16 16">
                                                            <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/>
                                                            <path fill-rule="evenodd" d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1v1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4H4.118zM2.5 3V2h11v1h-11z"/>
                                                        </svg>
                                                        Move to Trash
                                                    </button>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </td>
                            </tr>

                            <!-- Delete Confirmation Modal (Soft Delete) -->
                            <?php if(!$biller->trashed()): ?>
                            <div class="modal fade" id="deleteModal<?php echo e($biller->id); ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo e($biller->id); ?>" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header border-0">
                                            <h5 class="modal-title" id="deleteModalLabel<?php echo e($biller->id); ?>">Move to Trash</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="text-center mb-3">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="text-warning" viewBox="0 0 16 16">
                                                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                                                </svg>
                                            </div>
                                            <p class="mb-1 fw-semibold">Move this biller to trash?</p>
                                            <p class="text-muted small mb-0">
                                                <strong><?php echo e($biller->name); ?></strong> (<?php echo e($biller->biller_code); ?>)
                                            </p>
                                            <p class="text-muted small mt-2 mb-0">You can restore this biller later from the Trash tab.</p>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <form method="POST" action="<?php echo e(route('billers.destroy', $biller)); ?>" class="d-inline">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button type="submit" class="btn btn-warning">Move to Trash</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Force Delete Confirmation Modal (Permanent Delete) -->
                            <?php if($biller->trashed()): ?>
                            <div class="modal fade" id="forceDeleteModal<?php echo e($biller->id); ?>" tabindex="-1" aria-labelledby="forceDeleteModalLabel<?php echo e($biller->id); ?>" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header border-0">
                                            <h5 class="modal-title" id="forceDeleteModalLabel<?php echo e($biller->id); ?>">Permanently Delete Biller</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="text-center mb-3">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="text-danger" viewBox="0 0 16 16">
                                                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                                                </svg>
                                            </div>
                                            <p class="mb-1 fw-semibold text-danger">Permanently delete this biller?</p>
                                            <p class="text-muted small mb-0">
                                                <strong><?php echo e($biller->name); ?></strong> (<?php echo e($biller->biller_code); ?>)
                                            </p>
                                            <p class="text-danger small mt-2 mb-0 fw-bold">⚠️ This action CANNOT be undone!</p>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <form method="POST" action="<?php echo e(route('billers.force-destroy', $biller->id)); ?>" class="d-inline">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button type="submit" class="btn btn-danger">Delete Permanently</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No billers found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    
    <form method="GET" action="<?php echo e(route('billers.index')); ?>" id="perPageForm">
        <input type="hidden" name="filter" value="<?php echo e($filter); ?>">
        <?php if(request('search')): ?>
            <input type="hidden" name="search" value="<?php echo e(request('search')); ?>">
        <?php endif; ?>
        <?php if(request('active_filter') !== null && request('active_filter') !== ''): ?>
            <input type="hidden" name="active_filter" value="<?php echo e(request('active_filter')); ?>">
        <?php endif; ?>

        <div class="card shadow-sm mb-3">
            <div class="card-body p-3">
                <?php echo e($billers->links('vendor.pagination.bootstrap-5-custom', ['perPage' => $perPage])); ?>

            </div>
        </div>
    </form>

    <!-- Mass Delete Modal (Soft Delete) -->
    <div class="modal fade" id="massDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:40px;height:40px;background:#fef3c7;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                            <i class="bi bi-exclamation-triangle text-warning fs-5"></i>
                        </div>
                        <h5 class="modal-title mb-0">Move Billers to Trash</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?php echo e(route('billers.mass-destroy')); ?>" id="massDeleteForm">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <div id="massDeleteBillerIdsContainer"></div>
                    <div class="modal-body pt-3">
                        <p class="text-muted mb-3">
                            Are you sure you want to move <span id="massDeleteCount">0</span> biller(s) to trash? This action can be undone later.
                        </p>
                        
                        <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:8px;padding:1rem;margin-bottom:1rem;">
                            <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;margin-bottom:0.5rem;">Billers to Move to Trash</div>
                            <ul id="massDeleteNames" style="margin:0;padding-left:1.2rem;font-size:0.85rem;color:#374151;"></ul>
                        </div>
                        
                        <div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fffbeb;border:1px solid #fcd34d;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#92400e;">
                            <i class="bi bi-info-circle-fill mt-1"></i>
                            <div>You can restore these billers later from the Trash tab.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-trash me-1"></i>Move to Trash
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Mass Force Delete Modal (Permanent Delete) -->
    <div class="modal fade" id="massForceDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:40px;height:40px;background:#fee2e2;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                            <i class="bi bi-trash text-danger fs-5"></i>
                        </div>
                        <h5 class="modal-title mb-0">Permanently Delete Billers</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?php echo e(route('billers.mass-force-destroy')); ?>" id="massForceDeleteForm">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <div id="massForceDeleteBillerIdsContainer"></div>
                    <div class="modal-body pt-3">
                        <p class="text-muted mb-3">
                            Are you sure you want to permanently delete <span id="massForceDeleteCount">0</span> biller(s)? This action cannot be undone.
                        </p>
                        
                        <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:8px;padding:1rem;margin-bottom:1rem;">
                            <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;margin-bottom:0.5rem;">Billers to Delete Permanently</div>
                            <ul id="massForceDeleteNames" style="margin:0;padding-left:1.2rem;font-size:0.85rem;color:#374151;"></ul>
                        </div>
                        
                        <div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;">
                            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                            <div>This will permanently delete the selected billers. All associated data will also be deleted.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash me-1"></i>Delete Permanently
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <form id="massActionForm" method="POST" style="display: none;">
        <?php echo csrf_field(); ?>
        <div id="massActionBillerIdsContainer"></div>
    </form>

    <script>
        function updateSelection() {
            const checkboxes = document.querySelectorAll('.biller-checkbox:checked');
            const count = checkboxes.length;
            const massActionsBar = document.getElementById('massActionsBar');
            const selectedCount = document.getElementById('selectedCount');
            
            selectedCount.textContent = count;
            massActionsBar.classList.toggle('show', count > 0);
            
            // Update modal counts
            document.getElementById('massDeleteCount').textContent = count;
            document.getElementById('massForceDeleteCount').textContent = count;
            
            // Update select all checkbox
            const allCheckboxes = document.querySelectorAll('.biller-checkbox');
            const selectAllCheckbox = document.getElementById('selectAll');
            selectAllCheckbox.checked = allCheckboxes.length > 0 && count === allCheckboxes.length;
            selectAllCheckbox.indeterminate = count > 0 && count < allCheckboxes.length;
        }

        function toggleSelectAll(checkbox) {
            const checkboxes = document.querySelectorAll('.biller-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
            updateSelection();
        }

        function clearSelection() {
            const checkboxes = document.querySelectorAll('.biller-checkbox');
            checkboxes.forEach(cb => cb.checked = false);
            document.getElementById('selectAll').checked = false;
            updateSelection();
        }

        function getSelectedIds() {
            const checkboxes = document.querySelectorAll('.biller-checkbox:checked');
            return Array.from(checkboxes).map(cb => cb.value);
        }

        function getSelectedNames() {
            const checkboxes = document.querySelectorAll('.biller-checkbox:checked');
            return Array.from(checkboxes).map(cb => cb.dataset.name);
        }

        function populateFormWithIds(ids, containerId) {
            const container = document.getElementById(containerId);
            container.innerHTML = '';
            ids.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'biller_ids[]';
                input.value = id;
                container.appendChild(input);
            });
        }

        // Mass delete modal - show selected billers
        document.getElementById('massDeleteModal').addEventListener('show.bs.modal', function() {
            const selectedIds = getSelectedIds();
            const selectedNames = getSelectedNames();
            
            populateFormWithIds(selectedIds, 'massDeleteBillerIdsContainer');
            document.getElementById('massDeleteCount').textContent = selectedIds.length;
            
            const namesList = document.getElementById('massDeleteNames');
            namesList.innerHTML = selectedNames.slice(0, 5).map(name => `<li>${name}</li>`).join('');
            if (selectedNames.length > 5) {
                namesList.innerHTML += `<li class="text-muted">... and ${selectedNames.length - 5} more</li>`;
            }
        });

        // Mass force delete modal - show selected billers
        document.getElementById('massForceDeleteModal').addEventListener('show.bs.modal', function() {
            const selectedIds = getSelectedIds();
            const selectedNames = getSelectedNames();
            
            populateFormWithIds(selectedIds, 'massForceDeleteBillerIdsContainer');
            document.getElementById('massForceDeleteCount').textContent = selectedIds.length;
            
            const namesList = document.getElementById('massForceDeleteNames');
            namesList.innerHTML = selectedNames.slice(0, 5).map(name => `<li>${name}</li>`).join('');
            if (selectedNames.length > 5) {
                namesList.innerHTML += `<li class="text-muted">... and ${selectedNames.length - 5} more</li>`;
            }
        });

        function massRestore() {
            const form = document.getElementById('massActionForm');
            const ids = getSelectedIds();
            populateFormWithIds(ids, 'massActionBillerIdsContainer');
            form.action = '<?php echo e(route('billers.mass-restore')); ?>';
            form.submit();
        }
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Projects\palabapay\resources\views/super/billers/index.blade.php ENDPATH**/ ?>