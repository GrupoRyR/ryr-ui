{{--
    <x-ryr::checkbox name="clientes[]" value="42" label="Transportes Sabana" hint="…" :checked="true" />
    After a failed submit the state comes from old input (a missing key means unchecked).
    The id comes from name and value, so every box of a list gets its own.
--}}
@props(['name' => null, 'label', 'value' => '1', 'checked' => false, 'hint' => null, 'description' => null, 'error' => null, 'id' => null])

@use('Ryr\Ui\Support\Field')
@php
    $value = (string) ($value instanceof BackedEnum ? $value->value : $value);
    $key = $name !== null ? Field::key($name) : null;
    $id ??= $name !== null ? Field::id($name, str_ends_with($name, '[]') ? $value : null) : null;
    $hint ??= $description;
    if ($key !== null && Field::hasOldInput()) {
        $old = Field::old($key);
        $checked = is_array($old) ? in_array($value, array_map('strval', $old), true) : ($old !== null && (string) $old === $value);
    }
    $message = $error === false ? null : (is_string($error) ? $error : Field::error($errors ?? null, $key));
    $hintId = filled($hint) && $id ? "{$id}-hint" : null;
    $errorId = filled($message) && $id ? "{$id}-error" : null;
@endphp

<div class="ryr-check" @if (filled($message)) data-error @endif>
    <input {{ $attributes->except(['aria-describedby'])->class('ryr-check__input')->merge([
        'type' => 'checkbox',
        'id' => $id,
        'name' => $name,
        'value' => $value,
        'checked' => (bool) $checked,
        'aria-invalid' => filled($message) ? 'true' : null,
        'aria-describedby' => Field::describedBy([$attributes->get('aria-describedby'), $hintId, $errorId]),
    ]) }}>
    <label class="ryr-check__label" for="{{ $id }}">{{ $label }}</label>
    @if ($hintId)
    <p class="ryr-hint" id="{{ $hintId }}">{{ $hint }}</p>
    @endif
    @if (filled($message))
    <p class="ryr-error" id="{{ $errorId }}">{!! \Ryr\Ui\Support\Icons::svg('alert', 16) !!}<span><span class="ryr-sr-only">Error: </span>{{ $message }}</span></p>
    @endif
</div>
