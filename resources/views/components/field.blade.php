{{-- <x-ryr::field>: the long form. Wraps a label, a control, a hint and an error. --}}
@props(['error' => false])
<div {{ $attributes->class('ryr-field')->merge(['data-error' => $error ? '' : null]) }}>{{ $slot }}</div>
