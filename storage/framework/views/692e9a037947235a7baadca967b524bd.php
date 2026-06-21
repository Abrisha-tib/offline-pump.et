

<?php $__env->startSection('title', __('customers.form.create_title')); ?>
<?php $__env->startSection('page-title', __('customers.form.create_title')); ?>

<?php $hideGlobalErrors = true; ?>

<?php $__env->startSection('content'); ?>
<style>
    .cu-form-wrap { max-width:800px; margin:0 auto; }
    .cu-form-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .cu-form-header { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .cu-form-title { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; }
    .cu-form-body { padding:1.25rem 1.5rem; }
    .cu-field { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
    .cu-field-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .cu-field-label .req { color:#dc2626; margin-left:0.15rem; }
    .cu-field .form-control, .cu-field .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.9rem; padding:0.45rem 0.75rem; background:#fff; }
    .cu-field .form-control:focus, .cu-field .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none; }
    .cu-field .invalid-feedback { font-size:0.78rem; color:#dc2626; margin-top:0.15rem; }
    .cu-form-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .cu-btn { padding:0.45rem 1rem; font-size:0.875rem; font-weight:500; border-radius:6px; text-decoration:none; display:inline-flex; align-items:center; gap:0.35rem; cursor:pointer; border:none; }
    .cu-btn-secondary { background:#fff; color:#64748b; border:1px solid #e2e8f0; }
    .cu-btn-secondary:hover { border-color:#0f4c81; color:#0f4c81; }
    .cu-btn-primary { background:#0f4c81; color:#fff; }
    .cu-btn-primary:hover { background:#0d3d6b; }
    .cu-alert { display:flex; align-items:flex-start; gap:0.6rem; border-radius:8px; padding:0.65rem 1rem; font-size:0.85rem; margin-bottom:1rem; }
    .cu-alert-warning { background:#fffbeb; border:1px solid #fde68a; color:#b45309; }
    .cu-duplicate-card { border:1px solid #fde68a; border-radius:8px; padding:1rem; margin-bottom:0.75rem; background:#fff; }
    @media (max-width:767px) { .cu-form-body { padding:1rem; } .cu-form-footer { padding:0.75rem 1rem; } .cu-form-footer .cu-btn { flex:1; justify-content:center; } }
</style>

<div class="cu-form-wrap">
    <div class="cu-form-card">
        <div class="cu-form-header">
            <div class="cu-form-title"><?php echo e(__('customers.form.create_title')); ?></div>
        </div>
        <div class="cu-form-body">
            <!-- Duplicate Warning Alert -->
            <?php if(session('warning_message')): ?>
                <div class="cu-alert cu-alert-warning">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div>
                        <strong><?php echo e(session('warning_message')); ?></strong>
                        <?php if(session('duplicates')): ?>
                            <div class="mt-1"><small>Found <?php echo e(count(session('duplicates'))); ?> potential duplicate(s). Please review below.</small></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Existing Duplicates Display -->
            <?php if(session('duplicates')): ?>
                <div style="margin-bottom:1rem;">
                    <div style="font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; margin-bottom:0.75rem;">
                        <i class="bi bi-people-fill me-1"></i><?php echo e(__('customers.duplicates.potential_duplicates')); ?>

                    </div>
                    <?php $__currentLoopData = session('duplicates'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $duplicate): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="cu-duplicate-card <?php echo e($duplicate['risk_level'] === 'critical' ? 'border-danger' : ($duplicate['risk_level'] === 'high' ? 'border-warning' : 'border-info')); ?>">
                            <div class="row align-items-center g-2">
                                <div class="col-md-8">
                                    <h6 class="mb-1" style="font-size:0.95rem; font-weight:600;"><?php echo e($duplicate['name']); ?></h6>
                                    <div style="font-size:0.8rem; color:#64748b;">
                                        <span class="badge bg-secondary me-1"><?php echo e($duplicate['reference_code']); ?></span>
                                        <?php if($duplicate['phone']): ?><span class="me-2"><i class="bi bi-telephone"></i> <?php echo e($duplicate['phone']); ?></span><?php endif; ?>
                                        <?php if($duplicate['address']): ?><span class="me-2"><i class="bi bi-geo-alt"></i> <?php echo e($duplicate['address']); ?></span><?php endif; ?>
                                        <?php if($duplicate['meter_no']): ?><span class="me-2"><i class="bi bi-speedometer"></i> <?php echo e($duplicate['meter_no']); ?></span><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <a href="<?php echo e(route('customers.show', $duplicate['id'])); ?>" class="cu-btn cu-btn-secondary" style="font-size:0.8rem; padding:0.3rem 0.75rem;" target="_blank">
                                        <i class="bi bi-eye"></i> <?php echo e(__('customers.duplicates.view_customer')); ?>

                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>

            <form id="customerCreateForm" method="POST" action="<?php echo e(route('customers.store')); ?>">
                <?php echo csrf_field(); ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.name')); ?><span class="req">*</span></label>
                            <input type="text" name="name" class="form-control <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('name')); ?>" required>
                            <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.reference_code')); ?><span class="req">*</span></label>
                            <div class="input-group">
                                <input type="text" name="reference_code" id="referenceCode" class="form-control <?php $__errorArgs = ['reference_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('reference_code', $referenceCode)); ?>" required readonly>
                                <button type="button" class="btn btn-outline-secondary" id="regenerateRef" data-turbo="false" title="<?php echo e(__('customers.form.regenerate_reference')); ?>">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </div>
                            <?php $__errorArgs = ['reference_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                    <?php if(auth()->user()->can('manage_inventory') && count($inventoryItems) > 0): ?>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="new_installation" id="newInstallation" value="1" <?php echo e(old('new_installation') ? 'checked' : ''); ?> onchange="toggleInventory(this)">
                                <label class="form-check-label" for="newInstallation"><?php echo e(__('inventory.assign_meter.new_installation')); ?></label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6" id="inventoryMeterSelect" style="<?php echo e(old('new_installation') ? '' : 'display:none;'); ?>">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('inventory.assign_meter.title')); ?></label>
                            <select name="inventory_item_id" class="form-select <?php $__errorArgs = ['inventory_item_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" onchange="autoFillFromItem(this)">
                                <option value=""><?php echo e(__('inventory.assign_meter.none')); ?></option>
                                <?php $__currentLoopData = $inventoryItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($invItem->id); ?>" data-serial="<?php echo e($invItem->availableSerials->first()?->serial_number ?? ''); ?>" data-inch="<?php echo e($invItem->category->name); ?>"><?php echo e($invItem->name); ?> (<?php echo e($invItem->current_stock); ?> <?php echo e($invItem->category->unit ?: 'pcs'); ?>)</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <?php $__errorArgs = ['inventory_item_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.meter_no')); ?></label>
                            <input type="text" name="meter_no" class="form-control <?php $__errorArgs = ['meter_no'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('meter_no')); ?>">
                            <?php $__errorArgs = ['meter_no'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.meter_inch')); ?><span class="req">*</span></label>
                            <?php if (isset($component)) { $__componentOriginal379ef6d2f349fa9da1df0311402d74fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal379ef6d2f349fa9da1df0311402d74fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.meter-inch-input','data' => ['name' => 'meter_inch','id' => 'meter_inch','required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('meter-inch-input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'meter_inch','id' => 'meter_inch','required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal379ef6d2f349fa9da1df0311402d74fe)): ?>
<?php $attributes = $__attributesOriginal379ef6d2f349fa9da1df0311402d74fe; ?>
<?php unset($__attributesOriginal379ef6d2f349fa9da1df0311402d74fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal379ef6d2f349fa9da1df0311402d74fe)): ?>
<?php $component = $__componentOriginal379ef6d2f349fa9da1df0311402d74fe; ?>
<?php unset($__componentOriginal379ef6d2f349fa9da1df0311402d74fe); ?>
<?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.phone')); ?></label>
                            <input type="text" name="phone" class="form-control <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('phone')); ?>">
                            <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.kebele')); ?></label>
                            <input type="text" name="kebele" class="form-control <?php $__errorArgs = ['kebele'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('kebele')); ?>">
                            <?php $__errorArgs = ['kebele'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.address')); ?></label>
                            <input type="text" name="address" class="form-control <?php $__errorArgs = ['address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('address')); ?>">
                            <?php $__errorArgs = ['address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.status')); ?></label>
                            <select name="status" class="form-select">
                                <option value="active" <?php if(old('status', 'active')==='active'): echo 'selected'; endif; ?>><?php echo e(__('customers.status.active')); ?></option>
                                <option value="inactive" <?php if(old('status')==='inactive'): echo 'selected'; endif; ?>><?php echo e(__('customers.status.inactive')); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="cu-field">
                            <label class="cu-field-label"><?php echo e(__('customers.form.customer_type')); ?><span class="req">*</span></label>
                            <select name="customer_type" class="form-select <?php $__errorArgs = ['customer_type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                                <option value="personnel" <?php if(old('customer_type', 'personnel')==='personnel'): echo 'selected'; endif; ?>><?php echo e(__('customers.customer_type.personnel')); ?></option>
                                <option value="company" <?php if(old('customer_type')==='company'): echo 'selected'; endif; ?>><?php echo e(__('customers.customer_type.company')); ?></option>
                                <option value="government" <?php if(old('customer_type')==='government'): echo 'selected'; endif; ?>><?php echo e(__('customers.customer_type.government')); ?></option>
                                <option value="industry" <?php if(old('customer_type')==='industry'): echo 'selected'; endif; ?>><?php echo e(__('customers.customer_type.industry')); ?></option>
                            </select>
                            <?php $__errorArgs = ['customer_type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                </div>

                <?php if(session('requires_confirmation')): ?>
                    <div class="form-check mb-3 mt-2">
                        <input type="checkbox" name="confirm_duplicate" class="form-check-input" id="confirmDuplicate" required>
                        <label class="form-check-label" for="confirmDuplicate">
                            <strong><?php echo e(__('customers.duplicates.confirmation_required')); ?></strong>
                        </label>
                    </div>
                <?php endif; ?>

                <div class="cu-form-footer">
                    <a href="<?php echo e(route('customers.index')); ?>" class="cu-btn cu-btn-secondary">
                        <i class="bi bi-x-lg"></i><?php echo e(__('customers.form.cancel')); ?>

                    </a>
                    <button type="submit" class="cu-btn cu-btn-primary">
                        <i class="bi bi-check-lg"></i><?php echo e(session('requires_confirmation') ? __('customers.duplicates.confirm_button') : __('customers.form.save')); ?>

                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let duplicateCheckTimeout;
let currentDuplicateData = null;

function checkDuplicates() {
    clearTimeout(duplicateCheckTimeout);
    duplicateCheckTimeout = setTimeout(() => {
        const name = document.getElementsByName('name')[0]?.value?.trim() || '';
        const phone = document.getElementsByName('phone')[0]?.value?.trim() || '';
        const address = document.getElementsByName('address')[0]?.value?.trim() || '';
        
        if (!name && !phone && !address) {
            hideDuplicateWarning();
            return;
        }
        
        const params = new URLSearchParams({
            name: name || '',
            phone: phone || '',
            address: address || ''
        });
        
        window.http.get(`/api/customers/check-duplicates?${params}`)
            .then(response => response.json())
            .then(data => {
                currentDuplicateData = data;
                displayDuplicateWarning(data);
            })
            .catch(error => {
                // Silently ignore — duplicate check is non-critical
                hideDuplicateWarning();
            });
    }, 500);
}

function displayDuplicateWarning(data) {
    let warningDiv = document.getElementById('duplicateWarning');
    
    if (!warningDiv) {
        warningDiv = document.createElement('div');
        warningDiv.id = 'duplicateWarning';
        warningDiv.className = 'alert alert-info alert-dismissible fade show mt-3';
        document.querySelector('.cu-form-body').insertBefore(warningDiv, document.querySelector('form'));
    }
    
    if (data.count === 0) {
        hideDuplicateWarning();
        return;
    }
    
    let html = `
        <div class="d-flex align-items-center">
            <i class="bi bi-info-circle-fill me-2"></i>
            <div>
                <strong>${data.warning_message}</strong>
                ${data.count > 0 ? `<div class="mt-2"><small>Found ${data.count} potential duplicate(s).</small></div>` : ''}
            </div>
        </div>
        <button type="button" class="btn-close" onclick="hideDuplicateWarning()"></button>
    `;
    
    warningDiv.innerHTML = html;
    warningDiv.className = `alert alert-${data.requires_confirmation ? 'warning' : 'info'} alert-dismissible fade show mt-3`;
}

function hideDuplicateWarning() {
    const warningDiv = document.getElementById('duplicateWarning');
    if (warningDiv) {
        warningDiv.remove();
    }
}

function toggleInventory(checkbox) {
    const selectDiv = document.getElementById('inventoryMeterSelect');
    if (!selectDiv) return;
    if (checkbox.checked) {
        selectDiv.style.display = '';
    } else {
        selectDiv.style.display = 'none';
        // Clear inventory selection
        const select = selectDiv.querySelector('select[name="inventory_item_id"]');
        if (select) select.value = '';
        // Clear meter_no auto-fill
        const meterNoInput = document.querySelector('input[name="meter_no"]');
        if (meterNoInput) meterNoInput.value = '';
    }
}

function autoFillFromItem(select) {
    const option = select.options[select.selectedIndex];
    const serialNumber = option.getAttribute('data-serial');
    const inchText = option.getAttribute('data-inch');

    // Fill meter_no with the next available serial number
    if (serialNumber) {
        const meterNoInput = document.querySelector('input[name="meter_no"]');
        if (meterNoInput) {
            meterNoInput.value = serialNumber;
        }
    }

    // Fill meter_inch from category name
    if (!inchText) return;
    const match = inchText.match(/(\d+(?:\.\d+)?)/);
    if (match) {
        const meterInchInput = document.querySelector('input[name="meter_inch"]') || document.querySelector('select[name="meter_inch"]');
        if (meterInchInput) {
            meterInchInput.value = match[1];
            if (meterInchInput.tagName === 'SELECT') {
                for (let opt of meterInchInput.options) {
                    if (opt.value === match[1] || parseFloat(opt.value) === parseFloat(match[1])) {
                        opt.selected = true;
                        break;
                    }
                }
            }
        }
    }
}

// Add event listeners for real-time checking
document.addEventListener('turbo:load', function() {
    const fields = ['name', 'phone', 'address'];

    fields.forEach(fieldName => {
        const field = document.getElementsByName(fieldName)[0];
        if (field) {
            field.addEventListener('input', checkDuplicates);
            field.addEventListener('blur', checkDuplicates);
        }
    });
});

// Regenerate reference code and form handler - run when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Regenerate reference code
    const regenerateBtn = document.getElementById('regenerateRef');
    const refInput = document.getElementById('referenceCode');
    
    if (regenerateBtn && refInput) {
        regenerateBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            regenerateBtn.disabled = true;
            regenerateBtn.querySelector('i').classList.add('bi-spin');
            
            // Use fetch directly to avoid httpClient timing issues
            fetch('<?php echo e(route('customers.generate-reference')); ?>', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.reference_code) {
                    refInput.value = data.reference_code;
                }
            })
            .catch(err => {
                console.error('Error generating reference:', err);
                alert('Failed to generate reference code. Please try again.');
            })
            .finally(() => {
                regenerateBtn.disabled = false;
                regenerateBtn.querySelector('i').classList.remove('bi-spin');
            });
        });
    }

    // Enterprise-grade form submission
    const customerCreateForm = document.getElementById('customerCreateForm');
    if (customerCreateForm) {
        window.formHandler.initAjax(customerCreateForm, {
            debounceMs: 500,
            loadingText: 'Creating customer...',
            successMessage: 'Customer created successfully'
        });
    }
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Projects\palabapay\resources\views/admin/customers/create.blade.php ENDPATH**/ ?>