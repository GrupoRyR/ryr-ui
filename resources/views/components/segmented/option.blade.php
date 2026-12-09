{{--
    <x-ryr::segmented.option value="semana" icon="clock">Semana</x-ryr::segmented.option>
    Inside <x-ryr::segmented>. Selected when its value equals the group's selected value, or with
    :pressed="true" (toggle) / :current="true" (nav). In nav mode it needs an href.
--}}
@aware(['mode' => 'toggle', 'selected' => null])
@props(['value' => null, 'href' => null, 'icon' => null, 'pressed' => null, 'current' => null])

@php
    $on = (bool) ($pressed ?? $current ?? ($value !== null && $selected !== null && (string) $value === (string) $selected));
    $attrs = $attributes->class('ryr-seg__opt')->merge(['data-value' => $value]);
@endphp

@if ($mode === 'nav')
<a {{ $attrs->merge(['href' => $href, 'aria-current' => $on ? 'page' : null]) }}>@if ($icon){!! \Ryr\Ui\Support\Icons::svg($icon, 18) !!}@endif<span>{{ $slot }}</span></a>
@else
<button {{ $attrs->merge(['type' => 'button', 'aria-pressed' => $on ? 'true' : 'false']) }}>@if ($icon){!! \Ryr\Ui\Support\Icons::svg($icon, 18) !!}@endif<span>{{ $slot }}</span></button>
@endif
