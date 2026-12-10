{{--
    <x-ryr::bulk-progress :run="$envio" :per-minute="config('cobro.send_per_minute')"
        poll="{{ route('cobro.envios.estado', $envio) }}" retry="{{ route('cobro.envios.reintentar', $envio) }}" />
    Progress of a bulk mail run. run (array, Arrayable or object, snake_case): title, status (scheduled | sending |
    finished), started_at (the planned start while scheduled), finished_at, started_by, retries, counts {pending,
    sending, sent, bounced, failed, no_email, excluded}, failures [{client, email, reason, kind: failed | bounced}].
    The server render is complete from the run, so a reload or a second person sees the same view; the script only
    refreshes it. poll: JSON URL (same shape, Ryr\Ui\Support\BulkRun::from($envio)) read every interval seconds
    (default 5) while the run is open and the view is visible. retry: POST URL that queues the failed mails again;
    the form shows only with failed > 0 and works without JS. Livewire apps leave poll out and put
    wire:poll.5s.visible on their own wrapper. JS: Ryr.instance(el, 'bulk-progress').update(run), event
    ryr-bulk-progress-change. Times print in the app timezone. level is the title heading (default 3).
    An unknown status throws here (a programmer error); a polled or pushed one is ignored by the script, which keeps
    the last good view and stops polling. id defaults to a hash of title and started_at, stable across renders.
--}}
@props([
    'run',
    'perMinute' => null,
    'poll' => null,
    'retry' => null,
    'interval' => 5,
    'level' => 3,
    'id' => null,
])

@use('Ryr\Ui\Support\BulkRun')
@use('Ryr\Ui\Support\Icons')
@php
    $run = BulkRun::from($run);
    $timezone = config('app.timezone', 'UTC');
    $perMinute = max(0, (int) $perMinute);
    $t = BulkRun::totals($run);
    $text = BulkRun::texts($run, $perMinute, $timezone);
    // Stable across renders (a random id would churn every Livewire morph): pass id when one page shows two runs
    // with the same title and start.
    $id ??= 'ryr-bulk-'.substr(hash('xxh128', $run['title'].'|'.$run['started_at']), 0, 8);
    $level = max(2, min(5, (int) $level));
    $states = [
        'scheduled' => ['scheduled', 'clock', 'Programado'],
        'sending' => ['info', 'send', 'Enviando'],
        'finished-failed' => ['warn', 'alert', 'Terminado con fallidos'],
        'finished' => ['ok', 'check', 'Terminado'],
    ];
    $counters = [
        'pending' => ['clock', 'Pendientes'], 'sending' => ['send', 'Enviando'], 'sent' => ['check', 'Enviados'],
        'bounced' => ['bounce', 'Rebotados'], 'failed' => ['x', 'Fallidos'], 'no_email' => ['mail-off', 'Sin correo'],
        'excluded' => ['minus-circle', 'Excluidos'],
    ];
    $reason = fn (array $f) => implode(': ', array_filter([$f['email'], $f['reason']], 'strlen'));
@endphp

<div {{ $attributes->class('ryr-bulk')->merge([
    'id' => $id,
    'data-module' => 'ryr-bulk-progress',
    'data-run' => json_encode($run, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    'data-timezone' => $timezone,
    'data-per-minute' => $perMinute ?: null,
    'data-poll' => $poll,
    'data-interval' => filled($poll) ? max(1, (float) $interval) : null,
]) }}>
    <div class="ryr-bulk__head">
        <div>
            <h{{ $level }} class="ryr-bulk__title" id="{{ $id }}-title" tabindex="-1">{{ $run['title'] }}</h{{ $level }}>
            <p class="ryr-bulk__meta">{{ $text['meta'] }}</p>
        </div>
        <span class="ryr-bulk__state">
            @foreach ($states as $key => [$variant, $icon, $word])
            <x-ryr::status :variant="$variant" :icon="$icon" data-state="{{ $key }}" :hidden="$key !== $text['state']">{{ $word }}</x-ryr::status>
            @endforeach
        </span>
    </div>
    <x-ryr::alert variant="info" icon="user" class="ryr-bulk__notice" :hidden="blank($text['notice'])"><p class="ryr-bulk__notice-text">{{ $text['notice'] }}</p></x-ryr::alert>
    <div class="ryr-bulk__progress">
        <p class="ryr-bulk__line"><span><strong class="ryr-bulk__done">{{ BulkRun::number($t['done']) }}</strong> de <span class="ryr-bulk__to-send">{{ BulkRun::number($t['to_send']) }}</span> correos procesados</span><span class="ryr-bulk__left">{{ $text['left'] }}</span></p>
        <div class="ryr-progress ryr-bulk__bar" role="progressbar" aria-labelledby="{{ $id }}-title" aria-valuemin="0" aria-valuemax="{{ max(1, $t['to_send']) }}" aria-valuenow="{{ $t['done'] }}" aria-valuetext="{{ $text['value'] }}"><span style="transform: scaleX({{ round($t['ratio'], 4) }})"></span></div>
        <p class="ryr-bulk__out">{{ $text['out'] }}</p>
    </div>
    <ul class="ryr-bulk__counts" aria-label="Clientes por estado">
        @foreach ($counters as $key => [$icon, $word])
        <li class="ryr-bulk__count" data-count="{{ $key }}"><span class="ryr-bulk__label">{!! Icons::svg($icon, 16) !!}{{ $word }}</span><span class="ryr-bulk__n">{{ BulkRun::number($run['counts'][$key]) }}</span></li>
        @endforeach
    </ul>
    <div class="ryr-bulk__failures">
        <h{{ $level + 1 }} class="ryr-bulk__failures-title" id="{{ $id }}-failures">{{ $text['heading'] }}</h{{ $level + 1 }}>
        <div class="ryr-bulk__list-wrap" tabindex="0" role="region" aria-labelledby="{{ $id }}-failures">
            <ul class="ryr-bulk__list">
                @forelse ($run['failures'] as $failure)
                <li class="ryr-bulk__row" data-kind="{{ $failure['kind'] }}"><span class="ryr-bulk__client">{{ $failure['client'] }}</span>@if ($failure['kind'] === 'failed')<x-ryr::status variant="crit" icon="x">Fallido</x-ryr::status>@else<x-ryr::status variant="warn" icon="bounce">Rebotado</x-ryr::status>@endif<span class="ryr-bulk__reason">{{ $reason($failure) }}</span></li>
                @empty
                <li class="ryr-bulk__empty">{{ $text['empty'] }}</li>
                @endforelse
            </ul>
        </div>
        <template class="ryr-bulk__tpl">
            <li class="ryr-bulk__row" data-kind="failed"><span class="ryr-bulk__client"></span><x-ryr::status variant="crit" icon="x">Fallido</x-ryr::status><span class="ryr-bulk__reason"></span></li>
            <li class="ryr-bulk__row" data-kind="bounced"><span class="ryr-bulk__client"></span><x-ryr::status variant="warn" icon="bounce">Rebotado</x-ryr::status><span class="ryr-bulk__reason"></span></li>
        </template>
        <div class="ryr-bulk__foot">
            @if (filled($retry))
            <form method="POST" action="{{ $retry }}" class="ryr-bulk__retry" @if ($run['counts']['failed'] === 0) hidden @endif>
                @csrf
                <x-ryr::button type="submit" icon="rotate" loading="Reintentando…"><span class="ryr-bulk__retry-label">{{ $text['retry'] }}</span></x-ryr::button>
            </form>
            @endif
            <p class="ryr-bulk__note">Los rebotados y los sin correo no se reintentan desde aquí: corrige el correo en la ficha del cliente y saldrá en el próximo envío.</p>
        </div>
    </div>
    <p class="ryr-sr-only ryr-bulk__live" role="status" aria-live="polite"></p>
</div>
