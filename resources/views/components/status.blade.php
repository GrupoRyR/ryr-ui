{{--
    <x-ryr::status variant="paid">Pagada</x-ryr::status>: status = icon + word, never colour alone.
    Variants: pending (warn, clock), scheduled (info, clock), paid (ok, check), returned (crit, x),
    ok, warn, crit, info. The slot is the word; without it a neutral default word is used.
--}}
@props(['variant' => 'info', 'icon' => null])

@php
    $map = [
        'pending' => ['warn', 'clock', 'Pendiente'],
        'scheduled' => ['info', 'clock', 'Programado'],
        'paid' => ['ok', 'check', 'Pagado'],
        'returned' => ['crit', 'x', 'Devuelto'],
        'ok' => ['ok', 'check', 'Listo'],
        'warn' => ['warn', 'alert', 'Atención'],
        'crit' => ['crit', 'x', 'Error'],
        'info' => ['info', 'clock', 'Información'],
    ];
    if (! isset($map[$variant])) {
        throw new InvalidArgumentException("Unknown status variant [{$variant}]: use ".implode(', ', array_keys($map)).'.');
    }
    [$tone, $defaultIcon, $word] = $map[$variant];
@endphp

<span {{ $attributes->class(['ryr-status', "ryr-status--{$tone}"])->merge(['data-status' => $variant]) }}>{!! \Ryr\Ui\Support\Icons::svg($icon ?? $defaultIcon, 14) !!}<span>{{ $slot->isEmpty() ? $word : $slot }}</span></span>
