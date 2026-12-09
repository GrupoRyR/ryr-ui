{{--
    <x-ryr::segmented label="Periodo" name="periodo" selected="semana">
        <x-ryr::segmented.option value="dia">Día</x-ryr::segmented.option> …
    </x-ryr::segmented>
    APG toolbar: one Tab stop, arrows, Home and End; the selected pill takes the company fill.
    mode="toggle" (default): buttons with aria-pressed; with name, a hidden input carries the value.
    mode="nav": links with aria-current="page" (the option whose value is selected, or :current="true").
    :glass="false" inside a bar that is already glass (top bar, tab bar): never glass on glass.
--}}
@props(['label', 'mode' => 'toggle', 'name' => null, 'selected' => null, 'glass' => true])

@php
    if (! in_array($mode, ['toggle', 'nav'], true)) {
        throw new InvalidArgumentException("Unknown segmented mode [{$mode}]: use toggle or nav.");
    }
    $attrs = $attributes->class(['ryr-seg', 'ryr-ctrl' => (bool) $glass])->merge([
        'data-module' => 'ryr-segmented',
        'data-mode' => $mode,
        'aria-label' => $label,
    ]);
@endphp

@if ($mode === 'nav')
<nav {{ $attrs }}>
    <span class="ryr-seg__ind" aria-hidden="true"></span>
    {{ $slot }}
</nav>
@else
<div {{ $attrs->merge(['role' => 'toolbar']) }}>
    <span class="ryr-seg__ind" aria-hidden="true"></span>
    @if ($name !== null)
    <input type="hidden" name="{{ $name }}" value="{{ $selected }}">
    @endif
    {{ $slot }}
</div>
@endif
