{{--
    <x-ryr::shell photo="{{ asset('img/fondo-segurex-1-1280.webp') }}">
        <x-slot:topbar>logo, <x-ryr::segmented mode="nav" :glass="false" class="ryr-topbar__nav">…, avatar</x-slot:topbar>
        <x-slot:tabbar><x-ryr::segmented mode="nav" :glass="false" label="Secciones">…</x-ryr::segmented></x-slot:tabbar>
        … page …
    </x-ryr::shell>
    Inside <body>: canvas (photo + veil), lens filter, skip link, top bar (.ryr-ctrl), main, phone tab bar
    (< 700 px) and the toast region. Put @ryrHtmlAttributes on <html>, @ryrStyles in <head>, @ryrScripts
    before </body>. The photo is a real <img> (LCP: fetchpriority high, never lazy); a <picture> with AVIF
    and srcset goes in the canvas slot instead.
--}}
@props(['photo' => null, 'photoSrcset' => null, 'photoWidth' => 1600, 'photoHeight' => 900, 'mainId' => 'main', 'skipLabel' => 'Saltar al contenido'])

<div class="ryr-canvas" aria-hidden="true">
    <div class="ryr-canvas__photos">
        @isset($canvas)
        {{ $canvas }}
        @elseif (filled($photo))
        <img src="{{ $photo }}" @if ($photoSrcset) srcset="{{ $photoSrcset }}" sizes="100vw" @endif width="{{ $photoWidth }}" height="{{ $photoHeight }}" alt="" fetchpriority="high">
        @endisset
    </div>
</div>
<svg class="ryr-lens-svg" width="0" height="0" aria-hidden="true" focusable="false"><filter id="ryr-lens" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB"><feTurbulence type="fractalNoise" baseFrequency="0.008 0.011" numOctaves="2" seed="11" result="noise"/><feGaussianBlur in="noise" stdDeviation="2.4" result="soft"/><feDisplacementMap in="SourceGraphic" in2="soft" scale="42" xChannelSelector="R" yChannelSelector="G"/></filter></svg>
<a class="ryr-skip" href="#{{ $mainId }}">{{ $skipLabel }}</a>
<div {{ $attributes->class('ryr-shell') }}>
    @isset($topbar)
    <header {{ $topbar->attributes->class('ryr-topbar ryr-ctrl') }}>{{ $topbar }}</header>
    @endisset
    <main id="{{ $mainId }}" class="ryr-main" tabindex="-1">{{ $slot }}</main>
    @isset($tabbar)
    <div {{ $tabbar->attributes->class('ryr-tabbar ryr-ctrl') }}>{{ $tabbar }}</div>
    @endisset
</div>
<x-ryr::toast />
