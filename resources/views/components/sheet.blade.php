{{--
    <x-ryr::sheet id="item" :title="$item?->code" :subtitle="$item?->origin" deep-link="item" :open="$item !== null"
        :close-url="request()->fullUrlWithoutQuery('item')" tall>
        …status, data, <x-ryr::viewer>, <x-ryr::timeline>…
        <x-slot:footer>
            <x-ryr::button data-ryr-open="devolver">Devolver</x-ryr::button>
            <x-ryr::button variant="primary" wire:click="approve">Aprobar</x-ryr::button>
        </x-slot:footer>
    </x-ryr::sheet>
    Side panel from the right on desktop (600 px, width="720" changes it), bottom sheet on phones (up to 92 % of the
    height; tall = always that height). Header with the title and «Cerrar», free content, and a footer slot that
    sticks to the bottom for the decision buttons. Native <dialog>: Esc and «Cerrar» close it, a tap outside closes
    the modal one, focus moves to the title and returns to what opened it. modal="always" (default: focus stays
    inside) or "auto" (desktop: non-modal, the list stays usable; phones are always modal).
    Open it from a row with data-ryr-open="item" data-ryr-item="AP-1042" (a link keeps Ctrl + click), or with
    el.ryrSheet.open('AP-1042', opener). deep-link="item": the open item lives in the address (?item=AP-1042,
    written with replaceState) and leaves it on close. Without JS the server renders it open (:open) and «Cerrar»
    is a link to close-url. A <x-ryr::dialog> (the reason to return) can open on top. Livewire 4: the <dialog>
    carries wire:ignore.self, so a morph keeps it open while its content updates. Events: ryr-sheet-open { id },
    ryr-sheet-close (cancelable: preventDefault keeps focus where the app put it) and ryr-sheet-missing { id }.
--}}
@props(['id', 'title' => '', 'subtitle' => null, 'deepLink' => null, 'open' => false, 'closeUrl' => null, 'width' => null, 'modal' => 'always', 'tall' => false, 'closeLabel' => 'Cerrar'])

@php
    if (! in_array($modal, ['always', 'auto'], true)) {
        throw new InvalidArgumentException("Unknown sheet modal [{$modal}]: use always or auto.");
    }
    if ($width !== null && (! is_numeric($width) || (int) $width < 320 || (int) $width > 1200)) {
        throw new InvalidArgumentException("Sheet width [{$width}] must be a number of pixels between 320 and 1200.");
    }
    if ($deepLink !== null && preg_match('/\A[A-Za-z][A-Za-z0-9_-]*\z/', (string) $deepLink) !== 1) {
        throw new InvalidArgumentException("Sheet deep-link [{$deepLink}] must be a query parameter name.");
    }
    $close = \Ryr\Ui\Support\Icons::svg('close', 18);
@endphp

<dialog {{ $attributes->class(['ryr-sheet', 'ryr-sheet--tall' => (bool) $tall])->merge([
    'id' => $id,
    'aria-labelledby' => "{$id}-title",
    'aria-describedby' => filled($subtitle) ? "{$id}-subtitle" : null,
    'data-module' => 'ryr-sheet',
    'data-modal' => $modal,
    'data-deep-link' => $deepLink,
    'data-open' => $open ? true : null,
    'open' => $open ? true : null,
    'style' => $width !== null ? '--ryr-sheet-width: '.(int) $width.'px' : null,
    'wire:ignore.self' => true,
]) }}>
    <div class="ryr-sheet__body ryr-backing">
        <span class="ryr-sheet__handle" aria-hidden="true"></span>
        <header class="ryr-sheet__head">
            <div class="ryr-sheet__title">
                <h2 id="{{ $id }}-title" tabindex="-1">{{ $title }}</h2>
                @if (filled($subtitle))
                <p class="ryr-sheet__subtitle" id="{{ $id }}-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @if (filled($closeUrl))
            <a href="{{ $closeUrl }}" class="ryr-btn ryr-btn--ghost ryr-btn--icon ryr-sheet__close" data-ryr-close aria-label="{{ $closeLabel }}">{!! $close !!}</a>
            @else
            <button type="button" class="ryr-btn ryr-btn--ghost ryr-btn--icon ryr-sheet__close" data-ryr-close aria-label="{{ $closeLabel }}">{!! $close !!}</button>
            @endif
        </header>
        <div class="ryr-sheet__content">{{ $slot }}</div>
        @isset($footer)
        <div {{ $footer->attributes->class('ryr-sheet__foot') }}>{{ $footer }}</div>
        @endisset
    </div>
</dialog>
