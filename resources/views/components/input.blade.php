{{--
    <x-ryr::input name="email" label="Correo" hint="…" type="email" />
    With label: the shortcut, field + label + input + hint + error, linked with aria-describedby.
    Without label: only the <input> (long form inside <x-ryr::field>; give it an aria-label or a <label>).
    The error comes from $errors by name (clientes[0][email] -> clientes.0.email) unless :error is given;
    :error="false" hides it. Old input wins over value after a failed submit (never for passwords).
    Types: text, email, number, date, search, tel, url, password, time, month, datetime-local.
--}}
@props([
    'name' => null,
    'label' => null,
    'hint' => null,
    'description' => null,
    'error' => null,
    'type' => 'text',
    'value' => null,
    'id' => null,
])

@use('Ryr\Ui\Support\Field')
@php
    $types = ['text', 'email', 'number', 'date', 'search', 'tel', 'url', 'password', 'time', 'month', 'datetime-local'];
    if (! in_array($type, $types, true)) {
        throw new InvalidArgumentException("Unsupported input type [{$type}]: use ".implode(', ', $types).'. Checkboxes and switches have their own components.');
    }

    $key = $name !== null ? Field::key($name) : null;
    $id ??= $name !== null ? Field::id($name) : null;
    $hint ??= $description;
    $message = $error === false ? null : (is_string($error) ? $error : Field::error($errors ?? null, $key));
    $value = $type === 'password' ? null : Field::old($key, $value);
    $hintId = filled($hint) && $id ? "{$id}-hint" : null;
    $errorId = filled($message) && $id ? "{$id}-error" : null;

    $control = $attributes->except(['aria-describedby'])->class(['ryr-input', 'ryr-input--num' => $type === 'number'])->merge([
        'type' => $type,
        'id' => $id,
        'name' => $name,
        'value' => $value,
        'aria-invalid' => filled($message) ? 'true' : null,
        'aria-describedby' => Field::describedBy([$attributes->get('aria-describedby'), $hintId, $errorId]),
    ]);
@endphp

@if (filled($label))
<div class="ryr-field" @if (filled($message)) data-error @endif>
    <label class="ryr-label" for="{{ $id }}">{{ $label }}</label>
    <input {{ $control }}>
    @if ($hintId)
    <p class="ryr-hint" id="{{ $hintId }}">{{ $hint }}</p>
    @endif
    @if (filled($message))
    <p class="ryr-error" id="{{ $errorId }}">{!! \Ryr\Ui\Support\Icons::svg('alert', 16) !!}<span><span class="ryr-sr-only">Error: </span>{{ $message }}</span></p>
    @endif
</div>
@else
<input {{ $control }}>
@endif
