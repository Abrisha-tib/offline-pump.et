<?php if($paginator->hasPages()): ?>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
        
        <div class="d-flex align-items-center gap-2">
            <label for="perPage" class="form-label mb-0 text-muted small"><?php echo e(__('pagination.show')); ?></label>
            <select id="perPage" name="per_page" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <?php $__currentLoopData = [10, 20, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($option); ?>" <?php if($perPage == $option): echo 'selected'; endif; ?>><?php echo e($option); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <span class="text-muted small"><?php echo e(__('pagination.entries')); ?></span>
        </div>

        
        <div class="text-muted small">
            <?php echo __('pagination.showing', [
                'first' => $paginator->firstItem() ?? 0,
                'last' => $paginator->lastItem() ?? 0,
                'total' => $paginator->total()
            ]); ?>

        </div>

        
        <?php
            $current = $paginator->currentPage();
            $last = $paginator->lastPage();
        ?>
        <nav aria-label="<?php echo e(__('pagination.pagination')); ?>">
            <ul class="pagination pagination-sm mb-0">
                
                <?php if($paginator->onFirstPage()): ?>
                    <li class="page-item disabled"><span class="page-link">&lsaquo;</span></li>
                <?php else: ?>
                    <li class="page-item"><a class="page-link" href="<?php echo e($paginator->previousPageUrl()); ?>">&lsaquo;</a></li>
                <?php endif; ?>

                
                <?php if($current == 1): ?>
                    <li class="page-item active"><span class="page-link">1</span></li>
                <?php else: ?>
                    <li class="page-item"><a class="page-link" href="<?php echo e($paginator->url(1)); ?>">1</a></li>
                <?php endif; ?>

                
                <?php if($last >= 2): ?>
                    <?php if($current == 2): ?>
                        <li class="page-item active"><span class="page-link">2</span></li>
                    <?php else: ?>
                        <li class="page-item"><a class="page-link" href="<?php echo e($paginator->url(2)); ?>">2</a></li>
                    <?php endif; ?>
                <?php endif; ?>

                
                <?php if($last > 3): ?>
                    <li class="page-item disabled"><span class="page-link" style="letter-spacing:2px;">....</span></li>
                <?php elseif($last == 3): ?>
                    <?php if($current == 3): ?>
                        <li class="page-item active"><span class="page-link">3</span></li>
                    <?php else: ?>
                        <li class="page-item"><a class="page-link" href="<?php echo e($paginator->url(3)); ?>">3</a></li>
                    <?php endif; ?>
                <?php endif; ?>

                
                <?php if($last > 3): ?>
                    <?php if($current == $last): ?>
                        <li class="page-item active"><span class="page-link"><?php echo e($last); ?></span></li>
                    <?php else: ?>
                        <li class="page-item"><a class="page-link" href="<?php echo e($paginator->url($last)); ?>"><?php echo e($last); ?></a></li>
                    <?php endif; ?>
                <?php endif; ?>

                
                <?php if($paginator->hasMorePages()): ?>
                    <li class="page-item"><a class="page-link" href="<?php echo e($paginator->nextPageUrl()); ?>">&rsaquo;</a></li>
                <?php else: ?>
                    <li class="page-item disabled"><span class="page-link">&rsaquo;</span></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
<?php else: ?>
    
    <div class="d-flex justify-content-start align-items-center gap-2 mt-3">
        <label for="perPage" class="form-label mb-0 text-muted small"><?php echo e(__('pagination.show')); ?></label>
        <select id="perPage" name="per_page" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
            <?php $__currentLoopData = [10, 20, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($option); ?>" <?php if($perPage == $option): echo 'selected'; endif; ?>><?php echo e($option); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <span class="text-muted small"><?php echo e(__('pagination.entries')); ?></span>
    </div>
<?php endif; ?>
<?php /**PATH C:\Projects\palabapay\resources\views/vendor/pagination/bootstrap-5-custom.blade.php ENDPATH**/ ?>