{{--
    <x-ryr::textarea name="notes" label="Observaciones" hint="Opcional" rows="4" />
    Same shortcut, error and old-input rules as <x-ryr::input>.
--}}
@props(['name' => null, 'label' => null, 'hint' => null, 'description' => null, 'error' => null, 'value' => null, 'id' => null])

@use('Ryr\Ui\Support\Field')
@php
    $key = $name !== null ? Field::key($name) : null;
    $id ??= $name !== null ? Field::id($name) : null;
    $hint ??= $description;
    $message = $error === false ? null : (is_string($error) ? $error : Field::error($errors ?? null, $key));
    $value = Field::old($key, $value ?? ($slot->isEmpty() ? null : (string) $slot));
    $hintId = filled($hint) && $id ? "{$id}-hint" : null;
    $errorId = filled($message) && $id ? "{$id}-error" : null;

    $control = $attributes->except(['aria-describedby'])->class('ryr-input')->merge([
        'id' => $id,
        'name' => $name,
        'aria-invalid' => filled($message) ? 'true' : null,
        'aria-describedby' => Field::describedBy([$attributes->get('aria-describedby'), $hintId, $errorId]),
    ]);
@endphp

@if (filled($label))
<div class="ryr-field" @if (filled($message)) data-error @endif>
    <label class="ryr-label" for="{{ $id }}">{{ $label }}</label>
    <textarea {{ $control }}>{{ $value }}</textarea>
    @if ($hintId)
    <p class="ryr-hint" id="{{ $hintId }}">{{ $hint }}</p>
    @endif
    @if (filled($message))
    <p class="ryr-error" id="{{ $errorId }}">{!! \Ryr\Ui\Support\Icons::svg('alert', 16) !!}<span><span class="ryr-sr-only">Error: </span>{{ $message }}</span></p>
    @endif
</div>
@else
<textarea {{ $control }}>{{ $value }}</textarea>
@endif
