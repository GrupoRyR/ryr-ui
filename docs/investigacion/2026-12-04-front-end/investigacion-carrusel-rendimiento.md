# Investigación: carrusel de fondo en el inicio de sesión y rendimiento (Laravel 13 + Livewire 4)

Fecha: 2026-12-04. Alcance: estándar front-end de ~12 apps internas (Blade/Livewire 4, CSS/JS vanilla, Helvetica/Arial, foto a pantalla completa con velo, paneles "liquid glass" con `backdrop-filter`). Usuarios en escritorio de oficina y Android de gama media con datos móviles.

Convenciones: cada afirmación lleva su URL. `[criterio]` = juicio propio. `[no verificado]` = no confirmado en fuente primaria.

---

## 1. Carrusel de fondo en el inicio de sesión

### 1.1 Accesibilidad

- **WCAG 2.2.2 (Pausar, detener, ocultar, nivel A)** aplica a contenido en movimiento que (1) empieza solo, (2) dura más de 5 s y (3) se presenta en paralelo con otro contenido; exige un mecanismo para pausarlo, detenerlo u ocultarlo. https://www.w3.org/WAI/WCAG22/Understanding/pause-stop-hide.html
- El criterio no exime el contenido decorativo: la nota 2 indica que todo el contenido de la página debe cumplirlo, se use o no para cumplir otros criterios. https://www.w3.org/WAI/WCAG22/Understanding/pause-stop-hide.html
- Excepciones: movimiento "esencial" y contenido que no se presenta en paralelo (p. ej. un precargador que es lo único en pantalla). Un fondo detrás de un formulario no encaja en ninguna. https://www.w3.org/WAI/WCAG22/Understanding/pause-stop-hide.html
- **Conclusión:** un carrusel de fondo que rota más de 5 s junto al formulario requiere un control de pausa visible, aunque las fotos sean decorativas. `[criterio]` La alternativa que evita el control es que la secuencia termine sola en ≤ 5 s (no es el caso de un carrusel continuo).
- **APG (W3C) carrusel:** botón nativo para detener/reanudar con etiqueta que describe la acción ("Detener rotación"/"Reanudar rotación"); detener al recibir foco o al pasar el ratón; `aria-live="off"` mientras rota. https://www.w3.org/WAI/ARIA/apg/patterns/carousel/
- **Si es decorativo:** las fotos van con `alt=""` y el contenedor con `aria-hidden="true"`; no aplican `aria-live`, roles de carrusel ni anuncio de diapositivas. `[criterio]` (deducido de que el patrón APG es para contenido informativo). El único control obligatorio es el botón de pausa (2.2.2), fuera del contenedor oculto, enfocable por teclado y con nombre accesible. `[criterio]`
- **Movimiento reducido:** con `prefers-reduced-motion: reduce` mostrar una sola imagen fija. https://developer.mozilla.org/en-US/docs/Web/CSS/@media/prefers-reduced-motion — el criterio relacionado es 2.3.3 (AAA). https://www.w3.org/WAI/WCAG22/Understanding/animation-from-interactions.html
- **Ahorro de datos:** `prefers-reduced-data` no es Baseline (soporte parcial, Firefox no lo implementa). https://developer.mozilla.org/en-US/docs/Web/CSS/@media/prefers-reduced-data — https://caniuse.com/mdn-css_at-rules_media_prefers-reduced-data
- `Save-Data` (cabecera) y `navigator.connection.saveData` funcionan en Chrome Android, Samsung Internet y Opera; no en Safari iOS ni Firefox. https://caniuse.com/mdn-http_headers_save-data — https://web.dev/articles/optimizing-content-efficiency-save-data
- **Conclusión:** detectar en JS `navigator.connection?.saveData`, `effectiveType` en `slow-2g/2g/3g` y `matchMedia('(prefers-reduced-data: reduce)')`; si alguno es cierto, no descargar más fotos. https://developer.mozilla.org/en-US/docs/Web/API/NetworkInformation/effectiveType `[criterio]` Battery Status API (`navigator.getBattery`) solo existe en Chromium; usarla como mejora opcional, nunca como requisito. https://developer.mozilla.org/en-US/docs/Web/API/Battery_Status_API

### 1.2 Técnica

- **Fundido cruzado:** capas apiladas (dos `<img>` absolutos) animando solo `opacity`; `cross-fade()` de CSS no es fiable entre navegadores. https://blog.openreplay.com/blend-images-css-cross-fade/ — web.dev pide evitar animaciones no compuestas en transiciones de carrusel. https://web.dev/articles/carousel-best-practices
- **Decodificar antes de mostrar:** `img.decode()` resuelve cuando la imagen está cargada y decodificada; evita mostrar imagen vacía y que la decodificación retrase otros pintados. https://developer.mozilla.org/en-US/docs/Web/API/HTMLImageElement/decode
- **Pestaña oculta:** pausar el temporizador con la Page Visibility API (`visibilitychange`, `document.hidden`). https://developer.mozilla.org/en-US/docs/Web/API/Page_Visibility_API
- **Intervalo y duración:** web.dev no fija segundos y desaconseja el autoplay en general; si se usa, pausar al pasar el ratón. https://web.dev/articles/carousel-best-practices — Recomendación `[criterio]`: intervalo 8 s (7–10 s), fundido 800 ms (600–1000 ms) con `ease-in-out`.
- **`will-change`:** solo en la capa que va a animar y retirarlo al terminar; su uso permanente consume memoria de GPU. https://developer.mozilla.org/en-US/docs/Web/CSS/will-change

### 1.3 Rendimiento (LCP)

- La primera foto será probablemente el elemento LCP. `fetchpriority="high"` en la imagen LCP: en Google Flights LCP bajó de 2,6 s a 1,9 s. En carruseles, solo la primera visible en `high`, el resto en `low`. https://web.dev/articles/fetch-priority
- Nunca `loading="lazy"` en la imagen LCP. https://web.dev/articles/optimize-lcp
- Las imágenes de fondo CSS no se descubren en el HTML: requieren `<link rel="preload">` (con `fetchpriority="high"`). https://web.dev/articles/fetch-priority — **Por eso se recomienda `<img>` con `object-fit: cover`** en lugar de `background-image`: `srcset`, `sizes` y `fetchpriority` funcionan sin preload. `[criterio]`
- Si se usa CSS, `image-set()` es Baseline (desde sept. 2023) y admite `type("image/avif")` con respaldo JPEG. https://developer.mozilla.org/en-US/docs/Web/CSS/image/image-set
- Poner la primera diapositiva en el HTML; inyectar diapositivas por JS es el error de rendimiento más común. Todas las fotos con el mismo tamaño intrínseco para que una posterior no se convierta en nuevo candidato LCP. https://web.dev/articles/carousel-best-practices
- **Formatos:** AVIF ≈ 50 % más pequeño que JPEG y WebP ≈ 31 % (mediana, misma calidad DSSIM). https://www.ctrl.blog/entry/webp-avif-comparison/ — Cloudinary estima AVIF 30–50 % menor que JPEG. https://cloudinary.com/guides/image-formats/avif-vs-jpeg
- **Peso objetivo** `[criterio]`: como la foto va velada y desenfocada parcialmente, admite compresión alta. AVIF ≤ 80 KB a 960 px (móvil), ≤ 180 KB a 1920 px (escritorio), ≤ 250 KB a 2560 px.

### 1.4 Costo del fundido bajo `backdrop-filter`

- El desenfoque se ejecuta en GPU con un shader; su costo crece con el radio y con el tamaño de la capa. Paint Flashing de DevTools no lo muestra porque el costo está en composición. https://developer.chrome.com/blog/animated-blur
- Firefox tuvo un error en el que `backdrop-filter` anulaba la caché de imágenes y obligaba a repintar toda la página en cada desplazamiento. https://bugzilla.mozilla.org/show_bug.cgi?id=1732817
- Probar siempre en móvil; las GPU de escritorio engañan. https://developer.chrome.com/blog/animated-blur
- **Mecánica** `[criterio]`: mientras dura el fundido, el contenido detrás de cada panel de vidrio cambia en cada fotograma, así que cada capa con `backdrop-filter` (y la lente SVG de desplazamiento en Chromium) se recalcula unas 48 veces en 800 ms. Con la foto estática, el desenfoque no se recalcula.
- **Mitigaciones** `[criterio]`:
  1. En el inicio de sesión, una sola capa de vidrio (la tarjeta); sin barras flotantes de vidrio.
  2. Radio de desenfoque moderado (≤ 16–20 px) y sin lente SVG en la tarjeta de login en táctiles.
  3. Fundido corto (600–1000 ms) e intervalos largos (≥ 8 s): el 90 % del tiempo no hay recálculo.
  4. Nunca animar el valor de `blur()`.
  5. En `(hover: none) and (pointer: coarse)` o `navigator.deviceMemory <= 4`, no rotar: foto fija. https://developer.mozilla.org/en-US/docs/Web/API/Navigator/deviceMemory
  6. `will-change: opacity` solo en la imagen entrante durante el fundido.

### 1.5 Especificación recomendada `[criterio]`

| Parámetro | Valor |
|---|---|
| Fotos | 4 (máx. 5); misma relación de aspecto y tamaño intrínseco |
| Intervalo | 8 s por foto |
| Fundido | 800 ms `opacity`, `ease-in-out`, dos `<img>` apilados |
| Primera foto | `<img>` en el HTML, `fetchpriority="high"`, sin `lazy`, `decoding="async"`, `alt=""` |
| Resto | Descargar tras `load` + `requestIdleCallback`, una a una, `decode()` antes de mostrar |
| Anchos `srcset` | 640, 960, 1280, 1920, 2560; `sizes="100vw"` |
| Formatos | AVIF → WebP → JPEG con `<picture>` |
| Peso | ≤ 80 KB (960 AVIF), ≤ 180 KB (1920 AVIF) |
| Control | Botón "Pausar fondo" fuera del contenedor `aria-hidden`, teclado, estado `aria-pressed` |
| Se detiene | pestaña oculta, foco en el formulario `[criterio]`, ratón sobre la tarjeta |
| Foto fija si | `prefers-reduced-motion`, Save-Data, `prefers-reduced-data`, conexión 2g/3g, táctil gama baja, JS deshabilitado |
| Respaldo | color sólido del velo bajo la imagen para que el texto sea legible antes de cargar |

---

## 2. Lista de optimización (móvil primero)

### 2.1 Metas y presupuesto

- Core Web Vitals "buenos": LCP ≤ 2,5 s, INP ≤ 200 ms, CLS ≤ 0,1, medidos en el percentil 75, por separado móvil y escritorio. https://web.dev/articles/vitals
- Desglose ideal de LCP: TTFB ~40 %, retraso de carga < 10 %, duración de carga ~40 %, retraso de render < 10 %. https://web.dev/articles/optimize-lcp
- Referencias de mercado: mediana de JS en móvil 558 KB (Web Almanac 2024). https://almanac.httparchive.org/en/2024/javascript — Alex Russell proponía 130–170 KB de recursos críticos comprimidos. https://infrequently.org/2017/10/can-you-afford-it-real-world-web-performance-budgets
- **Presupuesto propuesto por página** `[criterio]`, comprimido: HTML ≤ 30 KB; CSS ≤ 50 KB (crítico en línea ≤ 14 KB); JS propio ≤ 30 KB + Livewire/Alpine (~50 KB br `[no verificado]`); imágenes sobre el pliegue ≤ 200 KB móvil; total primera visita ≤ 500 KB; peticiones ≤ 25.

### 2.2 Imágenes

- AVIF/WebP con `<picture>`, `srcset`/`sizes`, `width`/`height` explícitos (evita CLS), `loading="lazy"` salvo la LCP, `fetchpriority="high"` solo en la LCP, `decoding="async"`. https://web.dev/articles/fetch-priority — https://web.dev/articles/optimize-lcp
- **R2 + Cloudflare Images:** transformaciones vía URL para imágenes fuera de Images (como R2); hay que habilitarlo por zona y permitir orígenes. https://developers.cloudflare.com/images/transform-images/transform-via-url/ — `format=auto` sirve el formato más eficiente que soporta el navegador; calidad por defecto 85. https://developers.cloudflare.com/images/optimization/features/
- Plan gratuito: 5 000 transformaciones únicas/mes; al exceder, las nuevas fallan (error 9422) sin cobro; pago: $0,50 por 1 000 adicionales. https://developers.cloudflare.com/images/pricing/
- `[criterio]`: con ~12 apps y fotos fijas, **pre-generar tamaños** (5 anchos × 3 formatos) en el despliegue y subirlos a R2 es más predecible que las transformaciones; usar transformaciones solo para contenido subido por usuarios.
- Caché: archivos con hash en el nombre → `Cache-Control: public, max-age=31536000, immutable`. https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Cache-Control

### 2.3 CSS/JS y transporte

- Vite genera nombres con hash y un manifiesto que `@vite` usa; `@vite` añade `data-navigate-track` para que `wire:navigate` recargue si cambia la versión. https://laravel.com/docs/13.x/vite — https://livewire.laravel.com/docs/4.x/navigate
- CSS crítico en línea para la cabecera y el vidrio; resto con `<link>` normal. JS con `defer` o `type="module"`. `[criterio]`
- **Coolify (Traefik):** middleware `compress` soporta gzip, Brotli y Zstandard; por defecto `gzip, br, zstd`; comprime respuestas > 1024 bytes. Se activa con etiquetas Docker. https://doc.traefik.io/traefik/reference/routing-configuration/http/middlewares/compress/ — La forma exacta en la UI de Coolify `[no verificado]`.
- **cPanel:** `mod_brotli` vía EasyApache 4 (Apache 2.4, HTTPS); aplica a todos los vhosts; si `mod_deflate` va antes en la config, se prefiere gzip. https://docs.cpanel.net/ea4/apache/apache-module-brotli/ — https://httpd.apache.org/docs/2.4/mod/mod_brotli.html
- **103 Early Hints (Cloudflare):** guarda los `Link: preload/preconnect` de la respuesta 200 y los envía como 103 en las siguientes peticiones durante el "think time" del origen; Safari solo usa `preconnect`. Advertencia: visitantes no autenticados pueden recibir el 103 antes de un 403. https://developers.cloudflare.com/cache/advanced-configuration/early-hints/ — https://techdocs.akamai.com/delivery-mgr-rules/docs/early-hints
- `preconnect` al dominio de R2 si las fotos se sirven desde otro host. `[criterio]`

### 2.4 `backdrop-filter` en móvil

- Costo proporcional a radio y área; nunca animar el desenfoque; probar en móvil real. https://developer.chrome.com/blog/animated-blur — Motion lo clasifica entre las propiedades que crean capa y son costosas. https://motion.dev/blog/web-animation-performance-tier-list
- web.dev recomienda como respaldo una imagen/color, no un polyfill. https://web.dev/articles/backdrop-filter
- Reglas `[criterio]`: máx. 3 capas de vidrio visibles a la vez en móvil (barra superior, panel, barra inferior); radio ≤ 12 px en táctil y ≤ 20 px en escritorio; lente SVG solo en `(hover: hover)`; nada de vidrio dentro de filas de tablas ni tarjetas repetidas; con `prefers-reduced-transparency` o gama baja, fondo sólido semitransparente.
- `content-visibility: auto` + `contain-intrinsic-size` para listas largas fuera de pantalla. https://web.dev/articles/content-visibility

### 2.5 Livewire 4 y Laravel

- `wire:navigate`: obtiene la página, cambia `<body>`/título/URL sin recarga; prefetch por defecto en `mousedown`; `.hover` prefetch tras 60 ms (más carga de servidor); barra de progreso a los 150 ms; `@persist` mantiene elementos entre páginas; usar `livewire:navigated` en vez de `DOMContentLoaded`. https://livewire.laravel.com/docs/4.x/navigate
- Componentes diferidos: `#[Lazy]` (al entrar en viewport), `#[Defer]` (tras cargar la página), `bundle: true` para agrupar ~5+ componentes en una petición, `placeholder()`; también `->lazy()` por ruta. https://livewire.laravel.com/docs/4.x/lazy
- Islas (`@island`, incluso `lazy: true`) re-renderizan regiones sin crear componentes hijos. https://livewire.laravel.com/docs/4.x/islands
- `wire:poll`: se ralentiza en pestaña oculta (≈5 % de las peticiones) salvo `.keep-alive`; `.visible` solo sondea en viewport; intervalo explícito (≥ 10–30 s para tableros `[criterio]`). https://livewire.laravel.com/docs/polling
- Carga útil: menos propiedades públicas, pasar IDs y no colecciones completas, `#[Computed]`. https://fly.io/laravel-bytes/offloading-data-baggage/ `[criterio]`
- Laravel: `php artisan optimize` en el despliegue (config, eventos, rutas, vistas). https://laravel.com/docs/13.x/deployment — OPcache activo con `opcache.validate_timestamps=0` en producción y reinicio de PHP-FPM en cada despliegue. https://www.php.net/manual/en/opcache.configuration.php `[criterio]`
- N+1: `Model::preventLazyLoading(! app()->isProduction())` y `with()`. https://laravel.com/docs/13.x/eloquent-relationships#preventing-lazy-loading
- **Octane:** elimina el arranque del framework por petición (~60 ms → ~10 ms en una medición); con < 500 req/min la diferencia es imperceptible; exige código seguro para procesos de larga vida. https://deploynix.io/blog/php-fpm-vs-laravel-octane-on-deploynix-real-world-performance-comparison — https://ma.ttias.be/laravel-octane-vs-php-fpm-lessons-learned/ `[criterio]`: no vale la pena para apps internas de bajo tráfico; sí OPcache + caches.

### 2.6 Medición

- Lighthouse móvil: CPU 4×, Slow 4G (~1,6 Mbps, 150 ms RTT), Moto G Power como referencia. https://raw.githubusercontent.com/GoogleChrome/lighthouse/HEAD/docs/throttling.md — Pesos: TBT 30 %, LCP 25 %, CLS 25 %, FCP 10 %, SI 10 %; 90–100 = bueno. https://developer.chrome.com/docs/lighthouse/performance/performance-scoring
- Apps internas detrás de login no tienen datos CrUX suficientes `[criterio]`: medir en campo con la librería `web-vitals` (`onLCP`, `onINP`, `onCLS`, build `attribution` ≈ +600 B), enviando con `sendBeacon` a un endpoint propio. https://github.com/GoogleChrome/web-vitals
- Meta: Lighthouse móvil ≥ 90 en login y página principal; prueba manual en un Android de gama media real con datos móviles. `[criterio]`

### 2.7 Técnicas recientes (2025–2026)

- **Speculation Rules:** prefetch/prerender de documentos; niveles `conservative` (pointerdown), `moderate` (200 ms hover), `eager`, `immediate`; límites FIFO de 2 prerenders. https://developer.chrome.com/docs/web-platform/prerender-pages — MDN indica que tiene sentido para MPA, no SPA. https://developer.mozilla.org/en-US/docs/Web/API/Speculation_Rules_API
- **Conflicto con `wire:navigate`** `[criterio]`: `wire:navigate` intercepta el clic y hace `fetch`, así que un prerender del documento no se activa y se desperdicia (doble descarga). Elegir uno: `wire:navigate` en las apps; Speculation Rules solo en enlaces sin `wire:navigate`. No se encontró documentación oficial de Livewire sobre esto `[no verificado]`.
- **bfcache:** principales bloqueos: `unload`, `Cache-Control: no-store`, conexiones abiertas, `window.opener`; usar `pagehide`/`pageshow`. https://web.dev/articles/bfcache — Chrome permite bfcache con `no-store` desde 2025 con límites (expulsa si cambian cookies o si un fetch/XHR responde `no-store`; caduca a 3 min); otros navegadores siguen bloqueando. https://developer.chrome.com/docs/web-platform/bfcache-ccns
- `[criterio]`: no enviar `no-store` en páginas autenticadas salvo datos sensibles; usar `private, no-cache`. Con `wire:navigate` el retroceso lo maneja Livewire (evento con `detail.cached`), no el bfcache. https://livewire.laravel.com/docs/4.x/navigate
- **View Transitions entre documentos:** bloquean el render entre la captura y la respuesta (riesgo INP); un análisis mide ~70 ms de LCP extra, peor en CPU lentas; Chrome las omite si la navegación tarda > 4 s. https://www.corewebvitals.io/pagespeed/view-transition-web-performance — https://shopify.dev/docs/storefronts/themes/best-practices/performance/cancel-view-transitions-on-interaction — https://developer.chrome.com/docs/web-platform/view-transitions/cross-document — `[criterio]`: no usarlas en móvil o desactivarlas con `prefers-reduced-motion`; no aportan nada sobre `wire:navigate`.

---

## 3. Top 10 por impacto/esfuerzo para este stack `[criterio]`

| # | Optimización | Impacto | Esfuerzo |
|---|---|---|---|
| 1 | Foto de fondo como `<img>`/`<picture>` AVIF con `srcset`, `fetchpriority="high"`, sin `lazy` | Alto (LCP) | Bajo |
| 2 | Pre-generar 5 anchos × AVIF/WebP/JPEG en R2 con nombre hash e `immutable` | Alto (bytes, repetición) | Bajo |
| 3 | Brotli/gzip activo (Traefik `compress` / `mod_brotli`) | Alto (HTML, CSS, JS) | Bajo |
| 4 | `php artisan optimize` + OPcache sin validación de timestamps | Medio-alto (TTFB) | Bajo |
| 5 | `wire:navigate` en el menú (prefetch en mousedown; `.hover` solo en enlaces frecuentes) | Alto (navegación percibida) | Bajo |
| 6 | Limitar vidrio: ≤ 3 capas, radio ≤ 12 px en táctil, lente SVG solo escritorio, nunca animar blur | Alto (INP, fluidez, batería) | Bajo |
| 7 | Carrusel con la especificación 1.5 (foto fija en móvil gama baja/Save-Data/reduced motion) | Medio | Bajo |
| 8 | Eliminar N+1 (`preventLazyLoading`, `with()`) y `#[Lazy]/#[Defer]` en widgets pesados | Alto (TTFB) | Medio |
| 9 | `wire:poll` con `.visible`, intervalos ≥ 10–30 s, nada de `.keep-alive` sin motivo | Medio (servidor, batería) | Bajo |
| 10 | Medición de campo con `web-vitals` + Lighthouse móvil ≥ 90 en CI | Medio (evita regresiones) | Medio |

Descartados por ahora: Octane (poco tráfico), Speculation Rules (duplica `wire:navigate`), View Transitions entre documentos (costo en móvil), Early Hints (útil solo si Cloudflare hace de proxy del HTML; opcional).
