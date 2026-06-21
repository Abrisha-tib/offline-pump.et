@props([
    'value' => null,
    'name'  => 'meter_inch',
    'id'    => 'meter_inch',
    'required' => false,
])

@php
    $standard = [0.5, 0.75, 1.0, 1.5, 2.0, 3.0, 4.0];
    $labels   = [0.5 => '½"', 0.75 => '¾"', 1.0 => '1"', 1.5 => '1½"', 2.0 => '2"', 3.0 => '3"', 4.0 => '4"'];

    $current  = old($name, $value);
    $isCustom = $current !== null && $current !== '' && !in_array((float) $current, $standard);
    $selectVal = $isCustom ? 'custom' : ($current !== null && $current !== '' ? (float) $current : '');
@endphp

<div>
    <select id="{{ $id }}_select"
            class="form-select @error($name) is-invalid @enderror"
            onchange="meterInchToggle('{{ $id }}', this.value)"
            @if($required) required @endif>
        <option value="">— {{ __('customers.form.meter_inch_placeholder') }} —</option>
        @foreach($labels as $val => $label)
            <option value="{{ $val }}" @selected($selectVal == $val)>{{ $label }}</option>
        @endforeach
        <option value="custom" @selected($isCustom)>{{ __('customers.form.meter_inch_custom') }}</option>
    </select>

    {{-- Hidden input that always holds the real value --}}
    <input type="hidden" name="{{ $name }}" id="{{ $id }}_hidden"
           value="{{ $current !== null && $current !== '' ? $current : '' }}">

    {{-- Custom size input, shown only when "Other" is selected --}}
    <div id="{{ $id }}_custom_wrapper" class="mt-2" style="{{ $isCustom ? '' : 'display:none;' }}">
        <div class="input-group" style="max-width:180px;">
            <input type="number"
                   id="{{ $id }}_custom_input"
                   class="form-control"
                   step="0.01" min="0.1" max="24"
                   placeholder='e.g. 6'
                   value="{{ $isCustom ? $current : '' }}"
                   oninput="document.getElementById('{{ $id }}_hidden').value = this.value">
            <span class="input-group-text">"</span>
        </div>
        <small class="text-muted">{{ __('customers.form.meter_inch_custom_help') }}</small>
    </div>

    @error($name)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

@once
@push('scripts')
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
@endpush
@endonce
