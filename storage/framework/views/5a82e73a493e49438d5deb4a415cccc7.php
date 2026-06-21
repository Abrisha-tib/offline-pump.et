<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'value' => null,
    'name'  => 'meter_inch',
    'id'    => 'meter_inch',
    'required' => false,
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'value' => null,
    'name'  => 'meter_inch',
    'id'    => 'meter_inch',
    'required' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $standard = [0.5, 0.75, 1.0, 1.5, 2.0, 3.0, 4.0];
    $labels   = [0.5 => '½"', 0.75 => '¾"', 1.0 => '1"', 1.5 => '1½"', 2.0 => '2"', 3.0 => '3"', 4.0 => '4"'];

    $current  = old($name, $value);
    $isCustom = $current !== null && $current !== '' && !in_array((float) $current, $standard);
    $selectVal = $isCustom ? 'custom' : ($current !== null && $current !== '' ? (float) $current : '');
?>

<div>
    <select id="<?php echo e($id); ?>_select"
            class="form-select <?php $__errorArgs = [$name];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
            onchange="meterInchToggle('<?php echo e($id); ?>', this.value)"
            <?php if($required): ?> required <?php endif; ?>>
        <option value="">— <?php echo e(__('customers.form.meter_inch_placeholder')); ?> —</option>
        <?php $__currentLoopData = $labels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($val); ?>" <?php if($selectVal == $val): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <option value="custom" <?php if($isCustom): echo 'selected'; endif; ?>><?php echo e(__('customers.form.meter_inch_custom')); ?></option>
    </select>

    
    <input type="hidden" name="<?php echo e($name); ?>" id="<?php echo e($id); ?>_hidden"
           value="<?php echo e($current !== null && $current !== '' ? $current : ''); ?>">

    
    <div id="<?php echo e($id); ?>_custom_wrapper" class="mt-2" style="<?php echo e($isCustom ? '' : 'display:none;'); ?>">
        <div class="input-group" style="max-width:180px;">
            <input type="number"
                   id="<?php echo e($id); ?>_custom_input"
                   class="form-control"
                   step="0.01" min="0.1" max="24"
                   placeholder='e.g. 6'
                   value="<?php echo e($isCustom ? $current : ''); ?>"
                   oninput="document.getElementById('<?php echo e($id); ?>_hidden').value = this.value">
            <span class="input-group-text">"</span>
        </div>
        <small class="text-muted"><?php echo e(__('customers.form.meter_inch_custom_help')); ?></small>
    </div>

    <?php $__errorArgs = [$name];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>

<?php if (! $__env->hasRenderedOnce('d64d6382-f84d-45ad-a87a-eadf73ac95c0')): $__env->markAsRenderedOnce('d64d6382-f84d-45ad-a87a-eadf73ac95c0'); ?>
<?php $__env->startPush('scripts'); ?>
<script>
function meterInchToggle(id, val) {
    const hidden  = document.getElementById(id + '_hidden');
    const wrapper = document.getElementById(id + '_custom_wrapper');
    const custom  = document.getElementById(id + '_custom_input');

    if (val === 'custom') {
        wrapper.style.display = '';
        hidden.value = custom.value;
    } else {
        wrapper.style.display = 'none';
        hidden.value = val;
        custom.value = '';
    }
}
</script>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\Projects\palabapay\resources\views/components/meter-inch-input.blade.php ENDPATH**/ ?>