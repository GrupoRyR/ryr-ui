{{-- <x-ryr::transparency-toggle />: the app's «Transparencia» switch (off = solid surfaces), saved per browser. --}}
@props(['label' => 'Transparencia', 'id' => 'ryr-transparencia'])
<x-ryr::switch :label="$label" :id="$id" :checked="true" data-module="ryr-transparency" {{ $attributes }} />
