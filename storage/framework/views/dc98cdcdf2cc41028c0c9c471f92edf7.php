<?php $__env->startSection('title', 'MFA Verification'); ?>
<?php $__env->startSection('page-title', 'MFA Verification'); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-body">
            <?php if($errors->any()): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    <?php echo e($errors->first()); ?>

                </div>
            <?php endif; ?>

            <?php if(session('error')): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    <?php echo e(session('error')); ?>

                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('super.mfa.verify.submit')); ?>">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label class="form-label">Authenticator / Recovery code</label>
                    <input name="code" class="form-control" autofocus required>
                </div>
                <button class="btn btn-primary">Verify</button>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Projects\palabapay\resources\views/super/mfa/verify.blade.php ENDPATH**/ ?>