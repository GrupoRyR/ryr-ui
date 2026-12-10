{{--
    <x-ryr::dialog id="anular" title="¿Anular el pago a Transportes Sabana?">
        <p>El banco cancela la transferencia y no se puede deshacer.</p>
        <x-slot:footer>
            <x-ryr::button variant="ghost" data-ryr-close autofocus>Cancelar</x-ryr::button>
            <x-ryr::button variant="danger" data-ryr-close="anular">Anular pago</x-ryr::button>
        </x-slot:footer>
    </x-ryr::dialog>
    Native <dialog> (showModal), frame + backing, max 520 px. Open it with data-ryr-open="anular" on any
    button, or :open="true" (after a validation error). Esc and the backdrop close it; focus returns to
    the opener. Confirm only irreversible actions; everything else is undone from a toast.
--}}
@props(['id', 'title', 'description' => null, 'open' => false, 'closable' => true, 'dismissible' => true])

<dialog {{ $attributes->class('ryr-dialog')->merge([
    'id' => $id,
    'aria-labelledby' => "{$id}-title",
    'aria-describedby' => filled($description) ? "{$id}-description" : null,
    'data-module' => 'ryr-dialog',
    'data-open' => $open ? true : null,
    'data-dismissible' => $dismissible ? null : 'false',
]) }}>
    <div class="ryr-backing">
        <header class="ryr-dialog__head">
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            @if ($closable)
            <button type="button" class="ryr-btn ryr-btn--ghost ryr-btn--icon" data-ryr-close aria-label="Cerrar">{!! \Ryr\Ui\Support\Icons::svg('close', 18) !!}</button>
            @endif
        </header>
        <div class="ryr-dialog__body">
            @if (filled($description))
            <p class="ryr-muted" id="{{ $id }}-description">{{ $description }}</p>
            @endif
            {{ $slot }}
        </div>
        @isset($footer)
        <div {{ $footer->attributes->class('ryr-dialog__foot') }}>{{ $footer }}</div>
        @endisset
    </div>
</dialog>
