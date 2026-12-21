{{--
    <x-ryr::timeline label="Historial de AP-1042" :rounds="$item->timeline()" />
    or, composed:
    <x-ryr::timeline label="Historial de AP-1042">
        <x-ryr::timeline.round :number="1" result="returned" meta="4 eventos · 2–3 dic">
            <x-ryr::timeline.event :at="$e->created_at" person="Andrea Ríos" action="Devolvió en la revisión contable"
                status="returned" reason="El valor no coincide con la orden de compra." />
        </x-ryr::timeline.round>
    </x-ryr::timeline>
    An ordered list of rounds (oldest first); each round is a native <details> with an ordered list of events
    (oldest first). The shortcut opens the newest round and counts events and dates by itself. Times print in
    Bogotá time («11 dic 2026, 3:42 p. m.») whatever the person's device says; timezone="…" changes it. No JS:
    with Livewire 4 every <details> carries wire:ignore.self, so a morph updates the events without closing the
    round the person opened.
--}}
@props(['label', 'rounds' => null, 'timezone' => \Ryr\Ui\Support\Timeline::TIMEZONE])

<ol {{ $attributes->class('ryr-timeline')->merge(['aria-label' => $label]) }}>
@if ($rounds !== null)
@foreach (\Ryr\Ui\Support\Timeline::rounds($rounds) as $round)
<x-ryr::timeline.round :number="$round['number']" :open="$loop->last" :result="$round['result']" :meta="\Ryr\Ui\Support\Timeline::meta($round['events'], $timezone)">
@foreach ($round['events'] as $e)
<x-ryr::timeline.event :at="$e['at']" :person="$e['person']" :on-behalf-of="$e['on_behalf_of']" :action="$e['action']" :status="$e['status']" :status-label="$e['status_label']" :reason="$e['reason']" :note="$e['note']" :rule="$e['rule']" :rule-version="$e['rule_version']" />
@endforeach
</x-ryr::timeline.round>
@endforeach
@else
{{ $slot }}
@endif
</ol>
