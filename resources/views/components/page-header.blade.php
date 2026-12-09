{{--
    <x-ryr::page-header title="Solicitudes" context="Tesorería" description="36 solicitudes">
        <x-slot:actions><x-ryr::button variant="primary" icon="plus" href="…">Nueva solicitud</x-ryr::button></x-slot:actions>
    </x-ryr::page-header>
    The page's only <h1>. Framed by default (frame + backing: no text on the glass); :framed="false" when
    it already sits on a backing.
--}}
@props(['title', 'context' => null, 'description' => null, 'framed' => true])


@if ($framed)
<header {{ $attributes->class('ryr-panel') }}>
<div class="ryr-backing ryr-page-header">
@else
<header {{ $attributes->class('ryr-page-header') }}>
@endif
    <div class="ryr-page-header__text">
        @if (filled($context))
        <p class="ryr-page-header__context">{{ $context }}</p>
        @endif
        <h1>{{ $title }}</h1>
        @if (filled($description))
        <p class="ryr-page-header__description">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
    <div class="ryr-page-header__actions">{{ $actions }}</div>
    @endisset
@if ($framed)
</div>
</header>
@else
</header>
@endif
