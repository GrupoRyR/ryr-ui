{{--
    <x-ryr::panel>…</x-ryr::panel>: the frame (the only glass of a component) with one dense backing that
    carries all the text. :backing="false" to lay out several <x-ryr::backing> (or a table) inside it.
    as="section|article|aside|form|div".
--}}
@props(['as' => 'div', 'backing' => true])

@php
    $tag = in_array($as, ['div', 'section', 'article', 'aside', 'form', 'header', 'footer'], true) ? $as : 'div';
@endphp

<{{ $tag }} {{ $attributes->class('ryr-panel') }}>
@if ($backing)
<div class="ryr-backing">{{ $slot }}</div>
@else
{{ $slot }}
@endif
</{{ $tag }}>
