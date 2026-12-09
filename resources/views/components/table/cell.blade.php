{{-- <x-ryr::table.cell label="Monto" align="end">…</x-ryr::table.cell>: label is the card-layout caption (else the column's). --}}
@props(['label' => null, 'align' => null])
<td {{ $attributes->merge(['role' => 'cell', 'data-label' => $label, 'data-align' => in_array($align, ['center', 'end'], true) ? $align : null]) }}>{{ $slot }}</td>
