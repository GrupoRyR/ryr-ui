{{--
    <x-ryr::toast />: the toast region, once per layout (the shell already has it).
    Prints the toasts of the session flash "ryr-toast" (a string, or ['message' => …, 'variant' => …],
    or a list of them) and any given in :messages. From JS: Ryr.toast({ message, variant, undo }).
    From Livewire: $this->dispatch('ryr-toast', message: 'Guardado').
--}}
@props(['messages' => null])

@php
    $icons = ['ok' => 'check', 'warn' => 'alert', 'crit' => 'x', 'info' => 'clock'];
    $flash = $messages;
    if ($flash === null && app()->bound('request') && request()->hasSession()) {
        $flash = request()->session()->get('ryr-toast');
    }
    $list = collect(is_array($flash) && (isset($flash['message']) || ! array_is_list($flash)) ? [$flash] : (array) $flash)
        ->map(fn ($t) => is_string($t) ? ['message' => $t] : (array) $t)
        ->filter(fn ($t) => filled($t['message'] ?? null))
        ->values();
@endphp

<div {{ $attributes->class('ryr-toasts')->merge(['role' => 'status', 'aria-live' => 'polite', 'data-module' => 'ryr-toasts', 'data-ryr-toasts' => true]) }}>
    @foreach ($list as $toast)
    @php $variant = isset($icons[$toast['variant'] ?? null]) ? $toast['variant'] : 'ok'; @endphp
    <div class="ryr-toast ryr-toast--{{ $variant }} ryr-ctrl">{!! \Ryr\Ui\Support\Icons::svg($icons[$variant], 20) !!}<span class="ryr-toast__msg">{{ $toast['message'] }}</span></div>
    @endforeach
</div>
