{{-- <x-ryr::backing>: a dense surface inside a frame. :flush="true" for edge-to-edge content (tables). --}}
@props(['flush' => false])
<div {{ $attributes->class(['ryr-backing', 'ryr-backing--flush' => (bool) $flush]) }}>{{ $slot }}</div>
