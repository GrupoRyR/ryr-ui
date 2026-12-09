{{--
    <x-ryr::empty title="Todavía no tienes solicitudes" description="Cuando envíes una, verás aquí en qué paso va.">
        <x-ryr::button variant="primary" href="…">Crear la primera</x-ryr::button>
    </x-ryr::empty>
    Icon 48 px, one sentence, one action (the slot).
--}}
@props(['title', 'description' => null, 'icon' => 'file', 'level' => 3])

@php $level = in_array((int) $level, [2, 3, 4], true) ? (int) $level : 3; @endphp

<div {{ $attributes->class('ryr-empty') }}>
    {!! \Ryr\Ui\Support\Icons::svg($icon, 48) !!}
    <h{{ $level }}>{{ $title }}</h{{ $level }}>
    @if (filled($description))
    <p class="ryr-empty__description">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
