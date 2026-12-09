{{-- <x-ryr::label for="email">Correo</x-ryr::label> --}}
@props(['for' => null])
<label {{ $attributes->class('ryr-label')->merge(['for' => $for]) }}>{{ $slot }}</label>
