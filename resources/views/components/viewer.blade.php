{{--
    <x-ryr::viewer :files="$soporte->archivos" label="Archivos del soporte #1041"
        summary="Ferretería El Ejemplo S.A.S. · $ 7.599.750 · pagado el 4 dic 2026" :fullscreen="true" />
    Viewer of the files of one payment support: photos (zoom, fit, fit width, rotate 90°, drag, pinch, Ctrl + wheel,
    double click) and PDFs inline with the browser's own viewer (<object>, download link when it cannot show it).
    files: [['url' => …, 'name' => 'recibo.jpg', 'type' => 'image'|'pdf', 'label' => 'Foto del comprobante', 'download' => …]],
    normalised by Ryr\Ui\Support\ViewerFiles (type inferred from the extension, entries without a URL left out).
    summary is the subtitle in full screen (a native modal <dialog>; the same node moves in and back, so zoom and
    rotation persist). Keys act only with focus inside: ← → files, + − zoom, 0 whole file, W width, R rotate,
    Shift + arrows pan. Without JS the first file shows and every file has a link. JS: el.ryrViewer.go(i) or
    Ryr.instance(el, 'viewer').go(i); event ryr-viewer-change { index, name }. The URLs are the app's signed URLs:
    its CSP must allow their host in img-src and object-src (and frame-src for Chromium's PDF viewer).
--}}
@props([
    'files' => [],
    'label' => 'Archivos',
    'summary' => null,
    'fullscreen' => true,
    'id' => null,
])

@use('Ryr\Ui\Support\Icons')
@use('Ryr\Ui\Support\ViewerFiles')
@php
    $files = ViewerFiles::from($files);
    $count = count($files);
    $first = $files[0] ?? null;
    $isPdf = ($first['type'] ?? null) === 'pdf';
    $id ??= 'ryr-viewer-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
    $tools = [
        ['out', 'zoom-out', 'Alejar', '-'],
        null, // the zoom figure sits between «Alejar» and «Acercar»
        ['in', 'zoom-in', 'Acercar', '+'],
        ['fit', 'fit', 'Ver completo', '0'],
        ['width', 'fit-width', 'Ajustar al ancho', 'W'],
        ['rotate', 'rotate', 'Rotar 90 grados', 'R'],
    ];
@endphp

<div {{ $attributes->class('ryr-viewer')->merge([
    'id' => $id,
    'role' => 'region',
    'aria-label' => $label,
    'data-module' => $count ? 'ryr-viewer' : null,
    'data-files' => $count ? json_encode($files, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
    'data-summary' => filled($summary) ? $summary : null,
    'data-fullscreen' => $fullscreen ? null : 'false',
]) }}>
@if ($first === null)
    <p class="ryr-viewer__empty">No hay archivos para mostrar.</p>
@else
    <div class="ryr-viewer__nav">
        @if ($count > 1)
        <button type="button" class="ryr-btn ryr-btn--ghost ryr-btn--icon" data-action="prev" aria-label="Archivo anterior" aria-keyshortcuts="ArrowLeft" aria-disabled="true" data-js hidden>{!! Icons::svg('chevron-left', 18) !!}</button>
        @endif
        <p class="ryr-viewer__name"><span class="ryr-viewer__file" title="{{ $first['name'] }}">{{ $first['name'] }}</span><span class="ryr-viewer__count">1 de {{ $count }}</span></p>
        @if ($count > 1)
        <button type="button" class="ryr-btn ryr-btn--ghost ryr-btn--icon" data-action="next" aria-label="Archivo siguiente" aria-keyshortcuts="ArrowRight" aria-disabled="false" data-js hidden>{!! Icons::svg('chevron-right', 18) !!}</button>
        @endif
        @if ($fullscreen)
        <button type="button" class="ryr-btn ryr-btn--ghost ryr-btn--icon" data-action="fullscreen" aria-label="Pantalla completa" data-js hidden>{!! Icons::svg('expand', 18, null, 'ryr-icon ryr-viewer__expand') !!}{!! Icons::svg('collapse', 18, null, 'ryr-icon ryr-viewer__collapse') !!}</button>
        @endif
    </div>
    <div class="ryr-viewer__stage" tabindex="0" role="group" aria-label="Archivo 1 de {{ $count }}: {{ $first['name'] }}" aria-describedby="{{ $id }}-help" data-type="{{ $first['type'] }}">
        @if ($isPdf)
        <object data="{{ $first['url'] }}" type="application/pdf" aria-label="{{ $first['label'] }}" data-index="0"><p class="ryr-viewer__fallback">Este navegador no muestra el PDF dentro de la página. <a href="{{ $first['download'] }}" download="{{ $first['name'] }}">Descárgalo</a> para verlo.</p></object>
        @else
        <img src="{{ $first['url'] }}" alt="{{ $first['label'] }} ({{ $first['name'] }})" decoding="async" loading="lazy" draggable="false" data-index="0">
        @endif
    </div>
    <div class="ryr-viewer__tools">
        <span class="ryr-viewer__img-tools" data-js hidden>
            @foreach ($tools as $tool)
            @if ($tool === null)
            <span class="ryr-viewer__zoom" aria-hidden="true">100 %</span>
            @else
            <button type="button" class="ryr-btn ryr-btn--ghost ryr-btn--icon" data-action="{{ $tool[0] }}" aria-label="{{ $tool[2] }}" aria-keyshortcuts="{{ $tool[3] }}">{!! Icons::svg($tool[1], 18) !!}</button>
            @endif
            @endforeach
        </span>
        <p class="ryr-viewer__note" @unless ($isPdf) hidden @endunless>El PDF trae sus propios controles de páginas y zoom.</p>
        <a class="ryr-btn ryr-btn--ghost ryr-viewer__download" href="{{ $first['download'] }}" download="{{ $first['name'] }}" aria-label="Descargar original: {{ $first['name'] }}">{!! Icons::svg('download', 18) !!}Descargar original</a>
    </div>
    @if ($count > 1)
    <ul class="ryr-viewer__list" aria-label="Todos los archivos">
        @foreach ($files as $file)
        <li><a href="{{ $file['url'] }}">{{ $file['name'] }}</a></li>
        @endforeach
    </ul>
    @endif
    <p class="ryr-sr-only" id="{{ $id }}-help">Flechas izquierda y derecha: archivo anterior o siguiente. Más y menos: acercar o alejar. Cero: ver completo. W: ajustar al ancho. R: rotar. Mayúscula y flechas: mover la imagen ampliada.</p>
    <p class="ryr-sr-only ryr-viewer__live" role="status" aria-live="polite"></p>
@endif
</div>
