{{--
    <x-ryr::chip :pressed="true" value="pagadas">Pagadas</x-ryr::chip>: a filter toggle (aria-pressed).
    With href it is a link (filters in the query string), :current="true" marks the active one.
    Active = accent tint + accent ink. Fires "ryr-change" with { value, pressed } when toggled.
--}}
@props(['pressed' => false, 'current' => false, 'href' => null, 'value' => null, 'icon' => null])

@if (filled($href))
<a {{ $attributes->class('ryr-chip')->merge(['href' => $href, 'aria-current' => $current ? 'page' : null]) }}>@if ($icon){!! \Ryr\Ui\Support\Icons::svg($icon, 16) !!}@endif{{ $slot }}</a>
@else
<button {{ $attributes->class('ryr-chip')->merge(['type' => 'button', 'aria-pressed' => $pressed ? 'true' : 'false', 'data-value' => $value, 'data-module' => 'ryr-chip']) }}>@if ($icon){!! \Ryr\Ui\Support\Icons::svg($icon, 16) !!}@endif{{ $slot }}</button>
@endif
