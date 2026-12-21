{{--
    <x-ryr::menu.item href="/perfil" icon="user">Mi perfil</x-ryr::menu.item>, or a button (type="submit" inside a
    form for «Cerrar sesión»). variant="danger" for a destructive action; :current="true" marks the page you are on.
    data-keep-open keeps the menu open after a click (a switch or a filter inside it).
--}}
@props(['href' => null, 'icon' => null, 'type' => 'button', 'variant' => null, 'current' => false])

@php
    if ($variant !== null && $variant !== 'danger') {
        throw new InvalidArgumentException("Unknown menu item variant [{$variant}]: use danger or leave it out.");
    }
    $attrs = $attributes->class(['ryr-menu__item', 'ryr-menu__item--danger' => $variant === 'danger']);
@endphp

@if (filled($href))
<a {{ $attrs->merge(['href' => $href, 'aria-current' => $current ? 'page' : null]) }}>@if ($icon){!! \Ryr\Ui\Support\Icons::svg($icon, 18) !!}@endif<span>{{ $slot }}</span></a>
@else
<button {{ $attrs->merge(['type' => $type, 'aria-current' => $current ? 'true' : null]) }}>@if ($icon){!! \Ryr\Ui\Support\Icons::svg($icon, 18) !!}@endif<span>{{ $slot }}</span></button>
@endif
