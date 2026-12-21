{{--
    <x-ryr::timeline.event :at="$event->created_at" person="Andrea Ríos" on-behalf-of="Carlos Méndez"
        action="Aprobó la revisión contable" status="approved" reason="…" note="…" rule="Monto mayor a $ 20.000.000" :rule-version="3" />
    Inside <x-ryr::timeline.round>. status: received, resubmitted, step, approved, returned, rejected, withdrawn,
    delivered, retrying, failed (word, icon and tone); status-label changes only the word. The app requires the
    reason for returned and rejected. at is a date (Carbon, DateTime or an ISO string) shown in Bogotá time.
--}}
@aware(['timezone' => \Ryr\Ui\Support\Timeline::TIMEZONE])
@props(['at', 'action', 'status', 'person' => null, 'onBehalfOf' => null, 'statusLabel' => null, 'reason' => null, 'note' => null, 'rule' => null, 'ruleVersion' => null])

@php [$tone, $icon, $word] = \Ryr\Ui\Support\Timeline::status((string) $status); @endphp

<li {{ $attributes->class('ryr-timeline__event')->merge(['data-tone' => $tone, 'data-status' => $status]) }}>
    <span class="ryr-timeline__dot" aria-hidden="true"></span>
    <div class="ryr-timeline__body">
        <p class="ryr-timeline__row"><span class="ryr-timeline__action">{{ $action }}</span><x-ryr::status :variant="$tone" :icon="$icon">{{ filled($statusLabel) ? $statusLabel : $word }}</x-ryr::status></p>
        <p class="ryr-timeline__by">@if (filled($person))<span class="ryr-timeline__person">{{ $person }}</span>@if (filled($onBehalfOf)), en reemplazo de {{ $onBehalfOf }}@endif · @endif<time datetime="{{ \Ryr\Ui\Support\Timeline::iso($at, $timezone) }}">{{ \Ryr\Ui\Support\Timeline::dateTime($at, $timezone) }}</time></p>
        @if (filled($reason))
        <div class="ryr-timeline__reason"><span class="ryr-timeline__reason-label">Motivo</span>{{ $reason }}</div>
        @endif
        @if (filled($note))
        <p class="ryr-timeline__note">{{ $note }}</p>
        @endif
        @if (filled($rule))
        <p class="ryr-timeline__rule">Regla: {{ $rule }}@if (filled($ruleVersion)) · versión {{ $ruleVersion }}@endif</p>
        @endif
    </div>
</li>
