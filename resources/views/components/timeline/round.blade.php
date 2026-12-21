{{--
    <x-ryr::timeline.round :number="2" result="returned" meta="7 eventos · 5–9 dic" :open="false">…events…</x-ryr::timeline.round>
    Inside <x-ryr::timeline>. result: approved, returned, rejected, withdrawn, or none / "pending" («En curso»).
    title replaces «Ronda N». The newest round comes open from the server.
--}}
@props(['number' => 1, 'open' => false, 'result' => null, 'meta' => null, 'title' => null])

@php [$tone, $icon, $word] = \Ryr\Ui\Support\Timeline::result($result); @endphp

<li {{ $attributes->class('ryr-timeline__round') }}>
    <details class="ryr-timeline__details" wire:ignore.self @if ($open) open @endif>
        <summary class="ryr-timeline__summary">{!! \Ryr\Ui\Support\Icons::svg('chevron-right', 16, null, 'ryr-icon ryr-timeline__chevron') !!}<span class="ryr-timeline__title">{{ $title ?? 'Ronda '.$number }}</span>@if (filled($meta))<span class="ryr-timeline__meta">{{ $meta }}</span>@endif<x-ryr::status :variant="$tone" :icon="$icon">{{ $word }}</x-ryr::status></summary>
        <ol class="ryr-timeline__events">{{ $slot }}</ol>
    </details>
</li>
