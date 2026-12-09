{{-- <x-ryr::table.column align="start|center|end">Monto</x-ryr::table.column> --}}
@props(['align' => null])
<th {{ $attributes->merge(['scope' => 'col', 'role' => 'columnheader', 'data-align' => in_array($align, ['center', 'end'], true) ? $align : null]) }}>{{ $slot }}</th>
