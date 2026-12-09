{{--
    <x-ryr::table caption="Solicitudes de pago">
        <x-slot:head>
            <x-ryr::table.column>Proveedor</x-ryr::table.column>
            <x-ryr::table.column align="end">Monto</x-ryr::table.column>
        </x-slot:head>
        @foreach ($rows as $row)
        <x-ryr::table.row>
            <x-ryr::table.cell>{{ $row->proveedor }}</x-ryr::table.cell>
            <x-ryr::table.cell align="end">{{ $row->monto }}</x-ryr::table.cell>
        </x-ryr::table.row>
        @endforeach
    </x-ryr::table>
    Sticky header (no blur inside a frame), density compact|normal|comfortable, and cards under 600 px of
    its own width (container query). The card layout drops table semantics, so every part carries its
    ARIA role; cells get data-label from their column (JS fills any that is missing).
    The caption is visually hidden unless :show-caption="true". Put it inside <x-ryr::panel :backing="false">.
--}}
@props(['caption', 'showCaption' => false, 'density' => 'normal', 'backing' => true])

@php
    if (! in_array($density, ['compact', 'normal', 'comfortable'], true)) {
        throw new InvalidArgumentException("Unknown table density [{$density}]: use compact, normal or comfortable.");
    }
@endphp

<div {{ $attributes->class(['ryr-table-wrap', 'ryr-backing ryr-backing--flush' => (bool) $backing])->merge([
    'role' => 'region',
    'aria-label' => $caption,
    'tabindex' => '0',
    'data-density' => $density,
    'data-module' => 'ryr-table',
]) }}>
    <table class="ryr-table" role="table">
        <caption @class(['ryr-sr-only' => ! $showCaption])>{{ $caption }}</caption>
        @isset($head)
        <thead role="rowgroup"><tr role="row">{{ $head }}</tr></thead>
        @endisset
        <tbody role="rowgroup">{{ $slot }}</tbody>
    </table>
    @isset($empty)
    {{ $empty }}
    @endisset
</div>
