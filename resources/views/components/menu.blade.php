{{--
    <x-ryr::button icon="user" label="Cuenta" popovertarget="cuenta" />
    <x-ryr::menu id="cuenta" label="Cuenta">
        <x-ryr::menu.heading>Laura Gómez</x-ryr::menu.heading>
        <x-ryr::menu.item href="/perfil" icon="user">Mi perfil</x-ryr::menu.item>
        <x-ryr::menu.separator />
        <form method="POST" action="/salir">@csrf<x-ryr::menu.item type="submit" icon="logout">Cerrar sesión</x-ryr::menu.item></form>
    </x-ryr::menu>
    Native popover (frame + one backing). Any button with popovertarget="<id>" opens it; Esc and a click outside
    close it and focus returns to that button, all without JS. The browser gives the button aria-expanded. It is a
    labelled group of links and buttons in the Tab order, not an ARIA menu (no arrow keys), so the button needs no
    aria-haspopup. With JS it opens next to its button; placement="end" (default, right edges aligned), "start" or
    "up" (above the button: the phone tab bar's «Más»). Choosing an item closes it.
--}}
@props(['id', 'label', 'placement' => 'end'])

@php
    if (! in_array($placement, ['end', 'start', 'up'], true)) {
        throw new InvalidArgumentException("Unknown menu placement [{$placement}]: use end, start or up.");
    }
@endphp

<div {{ $attributes->class(['ryr-menu', 'ryr-panel', 'ryr-menu--start' => $placement === 'start', 'ryr-menu--up' => $placement === 'up'])->merge([
    'popover' => 'auto',
    'id' => $id,
    'role' => 'group',
    'aria-label' => $label,
    'data-module' => 'ryr-menu',
    'data-placement' => $placement,
]) }}>
    <div class="ryr-backing">{{ $slot }}</div>
</div>
