{{-- <x-ryr::table.row :selected="true"> --}}
@props(['selected' => false])
<tr {{ $attributes->merge(['role' => 'row', 'aria-selected' => $selected ? 'true' : null]) }}>{{ $slot }}</tr>
