{{--
    <x-ryr::alert variant="ok|warn|crit|info" title="Pago aplicado en SAP.">El comprobante ya está…</x-ryr::alert>
    Tinted background, ink text, the icon in the status colour. Static: add role="alert" yourself only
    when it appears after the page loaded.
--}}
@props(['variant' => 'info', 'title' => null, 'icon' => null])

@php
    $icons = ['ok' => 'check', 'warn' => 'alert', 'crit' => 'x', 'info' => 'clock'];
    if (! isset($icons[$variant])) {
        throw new InvalidArgumentException("Unknown alert variant [{$variant}]: use ok, warn, crit or info.");
    }
@endphp

<div {{ $attributes->class(['ryr-alert', "ryr-alert--{$variant}"]) }}>
    {!! \Ryr\Ui\Support\Icons::svg($icon ?? $icons[$variant], 20) !!}
    <div class="ryr-alert__body">
        @if (filled($title))
        <p class="ryr-alert__title">{{ $title }}</p>
        @endif
        @if ($slot->isNotEmpty())
        <div>{{ $slot }}</div>
        @endif
    </div>
</div>
