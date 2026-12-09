{{--
    <x-ryr::switch name="teams" label="Avisarme por Teams" :checked="true" />
    role="switch" on a native checkbox: on = company fill, 150 ms. Other attributes go to the <input>.
--}}
@props(['name' => null, 'label', 'value' => '1', 'checked' => false, 'id' => null])

@use('Ryr\Ui\Support\Field')
@php
    $key = $name !== null ? Field::key($name) : null;
    $id ??= $name !== null ? Field::id($name) : null;
    if ($key !== null && Field::hasOldInput()) {
        $checked = (string) Field::old($key) === (string) $value;
    }
@endphp

<label class="ryr-switch" @if ($id) for="{{ $id }}" @endif>
    <input {{ $attributes->class('ryr-switch__input')->merge([
        'type' => 'checkbox',
        'role' => 'switch',
        'id' => $id,
        'name' => $name,
        'value' => $name !== null ? $value : null,
        'checked' => (bool) $checked,
    ]) }}>
    <span class="ryr-switch__track" aria-hidden="true"><span class="ryr-switch__knob"></span></span>
    <span class="ryr-switch__label">{{ $label }}</span>
</label>
