{{--
    <x-ryr::select name="cc" label="Centro de costo" :options="['bog' => 'Operaciones Bogotá']" placeholder="Elige uno" />
    Options from :options (value => label) or as <option> elements in the slot. The selected value is the
    old input, else value. Same shortcut and error rules as <x-ryr::input>.
--}}
@props(['name' => null, 'label' => null, 'hint' => null, 'description' => null, 'error' => null, 'value' => null, 'options' => [], 'placeholder' => null, 'id' => null])

@use('Ryr\Ui\Support\Field')
@php
    $key = $name !== null ? Field::key($name) : null;
    $id ??= $name !== null ? Field::id($name) : null;
    $hint ??= $description;
    $message = $error === false ? null : (is_string($error) ? $error : Field::error($errors ?? null, $key));
    $selected = Field::old($key, $value);
    $selected = $selected instanceof BackedEnum ? $selected->value : $selected;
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
@endif
    <select {{ $control }}>
        @if (filled($placeholder))
        <option value="" @selected($selected === null || $selected === '')>{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
        <option value="{{ $optionValue }}" @selected($selected !== null && (string) $selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
@if (filled($label))
    @if ($hintId)
    <p class="ryr-hint" id="{{ $hintId }}">{{ $hint }}</p>
    @endif
    @if (filled($message))
    <p class="ryr-error" id="{{ $errorId }}">{!! \Ryr\Ui\Support\Icons::svg('alert', 16) !!}<span><span class="ryr-sr-only">Error: </span>{{ $message }}</span></p>
    @endif
</div>
@endif
