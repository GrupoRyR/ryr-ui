# Investigación 2 para marca-ryr 2.0 (Liquid Glass web)

Fecha: 2026-12-04. Alcance: retroalimentación al presionar, brillo especular que sigue al puntero, novedades CSS 2025-2026 y paquete compartido para ~12 apps Laravel 13 + Livewire 4.
Convenciones: cada afirmación lleva su URL. `[criterio]` = juicio propio. `[no verificado]` = no confirmado en fuente primaria.

---

## 1. Retroalimentación al presionar (press feedback)

### Qué dicen las fuentes

| Fuente | Qué recomienda | URL |
|---|---|---|
| Apple HIG, Buttons (act. 16-dic-2025) | "Always include a press state for a custom button". Área táctil mínima 44x44 pt. No fija valor de escala. | https://developer.apple.com/design/human-interface-guidelines/buttons |
| Apple, Adopting Liquid Glass | Los controles "come to life when a person interacts with them"; el pulgar del slider/toggle se vuelve vidrio durante la interacción; los botones se transforman en menús/popovers. | https://developer.apple.com/documentation/technologyoverviews/adopting-liquid-glass |
| Apple, Applying Liquid Glass to custom views | `.interactive()` hace que el vidrio "react to touch and pointer interactions" con las mismas reacciones que el estilo `.glass` de los botones estándar. No documenta el valor de escala. | https://developer.apple.com/documentation/swiftui/applying-liquid-glass-to-custom-views |
| WWDC25 "Meet Liquid Glass" | Al tocar, el material "illuminates from within", el brillo empieza bajo el dedo y se extiende al elemento; flexión tipo gel. Reduce Motion "disables any elastic properties". | https://developer.apple.com/videos/play/wwdc2025/219/ |
| Chrome, Modern web guidance "Natural interactions" | `button:active { scale: 0.97; }` (marcado como valor de ejemplo), transición `150ms ease-out`, `:focus-visible` visible; animaciones con muelle solo dentro de `prefers-reduced-motion: no-preference`. | https://developer.chrome.com/docs/modern-web-guidance/guides/user-experience/natural-interactions |
| Emil Kowalski (Vercel/Linear, práctica de "design engineering") | "A scale of 0.97 on the :active pseudo-class should do the job"; animaciones de UI bajo 300 ms. | https://emilkowal.ski/ui/7-practical-animation-tips |
| Material 3 Expressive | Sistema de "motion physics" con tokens y morfología de forma (shape morph) como pilar; en Compose 1.5 el morph de forma al presionar es opcional. Escala típica en implementaciones: ~0.95. | https://codelabs.developers.google.com/codelabs/mdc-102-objc ; https://android-developers.googleblog.com/2025/08/introducing-material-3-expressive-for-wear-os.html ; https://dev.to/hyuwah/spice-up-your-compose-button-23i5 |
| IBM Carbon | El estado activo cambia el color de fondo (`$background-active`); movimiento "productive" para feedback, curva `cubic-bezier(0.2, 0, 0.38, 0.9)`. Sin escala. | https://carbondesignsystem.com/components/button/style ; https://carbondesignsystem.com/elements/motion/overview/ |
| Fluent 2 | Movimiento funcional, limitado al elemento en foco, sin movimientos bruscos. No encontré spec de escala al presionar `[no verificado]`. | https://fluent2.microsoft.design/motion |
| NN/g | El estado presionado debe verse en 100-150 ms para sentirse instantáneo. | https://www.nngroup.com/articles/button-states-communicate-interaction/ |

Lectura: Apple, Chrome y la práctica tipo Linear/Vercel usan reducción leve de escala; Carbon y Fluent usan solo color. Nadie publica un estándar formal: 0.97 es convención, no norma.

### Riesgos de accesibilidad y técnicos

1. **Movimiento reducido.** WCAG 2.3.3 (AAA, fuera de la meta AA) cubre animación no esencial disparada por interacción; técnica suficiente C39: `prefers-reduced-motion`. https://www.w3.org/WAI/WCAG22/Understanding/animation-from-interactions . Algunas guías tratan el feedback de presión como esencial y solo lo acortan. https://dcs.colorado.gov/ids/digital-guidelines/design-tokens/motion-interaction
2. **Desplazamiento de layout.** `transform`/`scale` no afecta el layout ni el CLS `[criterio]`: se compone en GPU y no mueve vecinos.
3. **Clic perdido en el borde.** Un `:active` que encoge o mueve el elemento puede dejar el puntero fuera al soltar, y entonces no se dispara `click`. Está documentado en bugs de WebKit, Firefox y design systems. https://bugs.webkit.org/show_bug.cgi?id=174564 ; https://github.com/ppy/osu/issues/28232 . Con 0.97 en un botón de 40 px el borde se mueve ~0.6 px, así que el riesgo es mínimo pero no cero `[criterio]`.
4. **Tamaño de objetivo (WCAG 2.5.8 AA, 24x24 CSS px).** La escala dura solo mientras se presiona y el objetivo se evalúa en reposo, así que no hay incumplimiento `[criterio]`.
5. **Costo sobre vidrio.** Escalar un elemento que tiene `backdrop-filter` obliga a recomponer el filtro en cada fotograma de la transición `[criterio]`. Por eso conviene que la escala esté en el botón interno, no en la barra de vidrio, lo que coincide con "no vidrio sobre vidrio".

### Recomendación (`[criterio]`)

**Mantener la escala, con ajustes.** Reemplaza la regla v1.9 "los botones no se mueven" por "los botones no cambian de lugar; se permite una compresión ≤3 % al presionar".

- Valor: `scale: .97` para botones de texto y `.96` solo para iconos ≥40 px. Nunca menos de .95.
- Tiempos: entrada inmediata al presionar (≤80 ms, o `0ms`); salida `150ms` `cubic-bezier(.2,0,0,1)` o `ease-out`. Usar la propiedad individual `scale` (no `transform`) para no pisar otros transforms.
- Aplicar en `:active` sobre `.btn`, chips y pestañas. **No** aplicarla a la barra flotante ni a la superficie de vidrio.
- Contra el clic perdido: animar un `::before` (fondo/forma) en lugar del elemento con hit-test, o aceptar 0.97 sobre el elemento si mide ≥32 px.
- Con `prefers-reduced-motion: reduce`: quitar la escala y dejar el cambio de color/opacidad del fondo (estilo Carbon), que sigue cumpliendo "Always include a press state".
- Complemento coherente con Apple: un brillo interno breve en el punto de contacto al presionar (ver 2.3).

---

## 2. Brillo especular que sigue al puntero

### Cómo reacciona Liquid Glass según Apple

- La identidad visual es el **lensing**: el material "dynamically bends, shapes, and concentrates light". https://developer.apple.com/videos/play/wwdc2025/219/
- Los reflejos especulares responden a la geometría y a fuentes de luz del entorno. Se mueven en interacciones del sistema (bloquear/desbloquear) y "in some cases" con el **movimiento del dispositivo**, no con el puntero. Misma URL.
- Al tocar, el vidrio "illuminates from within" desde el dedo y la luz se extiende al elemento y a vidrios cercanos: es un **destello por contacto**, no un seguimiento continuo del cursor. Misma URL.
- Reduce Motion "decreases the intensity of some effects" y quita la elasticidad. Reduce Transparency vuelve el vidrio más esmerilado. Increase Contrast pone bordes contrastantes. Misma URL.
- Apple pide usar el efecto "sparingly" y limitar los efectos simultáneos en pantalla por rendimiento. https://developer.apple.com/design/human-interface-guidelines/materials ; https://developer.apple.com/documentation/swiftui/applying-liquid-glass-to-custom-views
- No encontré en documentación de Apple un comportamiento de "highlight sigue al cursor" en macOS `[no verificado]`.

### Costo en web

- `backdrop-filter` es costoso, sobre todo cuando el contenido de detrás cambia (scroll) y en GPUs móviles débiles: Firefox Android muestra jank y los desarrolladores de Mozilla lo califican de "very resource intensive". https://bugzilla.mozilla.org/show_bug.cgi?id=1732817
- Efectos guiados por el mouse que obligan a re-renderizar el blur en cada `mousemove` degradan el rendimiento; se recomienda limitar la frecuencia. Mismo hilo de Bugzilla y https://bugzilla.mozilla.org/show_bug.cgi?id=1769944
- Chrome recomienda probar en móvil porque las GPU de escritorio engañan. https://developer.chrome.com/blog/animated-blur
- Sobre INP: `pointermove` no es una interacción que mida INP (INP mide click, tap y teclado) `[criterio]`. El riesgo real es que los fotogramas caros retrasen el siguiente toque o clic y suban la latencia de presentación. Si el gradiente se actualiza vía custom property en el **mismo** elemento que tiene `backdrop-filter`, cada movimiento repinta esa capa `[criterio]`.

### Riesgos de distracción y vestibulares

- WCAG 2.3.3 (AAA) incluye animación disparada por interacción, incluida la indirecta (hover). https://www.w3.org/WAI/WCAG22/Understanding/pause-stop-hide . El borrador del grupo sugería como umbral "sincronizado con acción del usuario y >1/3 del viewport" (no normativo). https://www.w3.org/WAI/GL/wiki/Animation_caused_by_user_interaction
- Un brillo pequeño y de bajo contraste en barras finas no es parallax ni movimiento de gran área, así que el riesgo vestibular es bajo. El riesgo de distracción en apps densas de trabajo es moderado `[criterio]`.

### Recomendación (`[criterio]`)

**Reemplazar el seguimiento continuo por especular estático + destello por contacto.** Es más fiel a Apple: luz fija del entorno y brillo que nace donde tocas. También es más barato.

1. **Especular estático (siempre):** borde superior/izquierdo con `inset box-shadow` + gradiente fijo en un `::after` sin filtro. No cuesta nada por fotograma.
2. **Destello al presionar (todas las plataformas):** en `pointerdown`, fijar `--px/--py` una sola vez y animar la opacidad de un `::after` con `radial-gradient` durante 250-350 ms, solo con `opacity`. Así funciona también en Android táctil, donde no hay hover.
3. **Opcional en escritorio:** si se conserva el seguimiento, que sea solo bajo `@media (hover: hover) and (pointer: fine)` y `prefers-reduced-motion: no-preference`, solo mientras el puntero está sobre la barra o tab bar (nunca a nivel `document`), con actualizaciones agrupadas en `requestAnimationFrame` y moviendo una capa hija con `translate` en lugar de reescribir el gradiente de la capa con `backdrop-filter`.
4. Con `prefers-reduced-motion: reduce` o `prefers-reduced-transparency: reduce` (solo Chromium): sin destello ni seguimiento, solo especular estático.

---

## 3. Ideas nuevas 2025-2026 (máx. 8, solo Baseline o con degradación limpia)

| # | Idea | Valor | Costo | Soporte (dic-2026) | Fuente |
|---|---|---|---|---|---|
| 1 | **Anchor positioning** para menús, tooltips, popovers de acciones masivas y selects | Quita JS de posicionamiento (Floating UI) y se integra con `popover` | Bajo | Baseline Newly available ene-2026: Chrome 125, Safari 26, Firefox 147 | https://web.dev/blog/web-platform-01-2026 ; https://caniuse.com/css-anchor-positioning |
| 2 | **Borde de scroll tipo Apple** (scroll edge effect): banda bajo la barra flotante con `backdrop-filter` + `mask-image: linear-gradient` para que el blur se desvanezca | Legibilidad del contenido que pasa bajo la barra; es la técnica que Apple aplica a barras propias | Bajo | `mask-image` sin prefijo y `backdrop-filter` Baseline 2024. Mostrarla solo con scroll vía scroll-driven animations (Baseline con Firefox 159, oct-2026); `scroll-state(stuck)` solo en Chromium | https://developer.apple.com/documentation/technologyoverviews/adopting-liquid-glass ; https://developer.chrome.com/docs/modern-web-guidance/guides/visual-design/soft-edge-content-fade ; https://web.dev/blog/web-platform-10-2026 ; https://caniuse.com/wf-container-scroll-state-queries |
| 3 | **`corner-shape: squircle`** con `@supports` | Esquinas continuas como Apple; degrada a `border-radius` | Muy bajo | Chrome/Edge 139+. Safari 27.3 lo lista en notas de versión `[no verificado]` su alcance. Firefox no | https://squircle.js.org/blog/squircles-in-css ; https://developer.apple.com/documentation/safari-release-notes/safari-27_3-release-notes ; https://www.smashingmagazine.com/2026/03/beyond-border-radius-css-corner-shape-property-ui/ |
| 4 | **`field-sizing: content`** en textareas e inputs de filtro | Autoajuste sin JS | Muy bajo | Baseline Newly available jun-2026 (Chrome 123, Safari 26.2, Firefox 152) | https://web.dev/blog/web-platform-06-2026 |
| 5 | **`@property`** para animar gradientes (`<color>`, `<angle>`, `<percentage>`) del rim especular y del destello | Transiciones suaves de gradiente sin JS; tipado de tokens | Bajo | Baseline Newly available jul-2024 | https://web.dev/blog/at-property-baseline |
| 6 | **`<select>` personalizable** (`appearance: base-select`, `::picker()`, `::checkmark`) | Selects con el mismo vidrio y tokens que los menús, sin librería | Bajo | Chrome 135+, Safari 27. Firefox no por defecto. Degrada al select nativo | https://developer.chrome.com/blog/a-customizable-select ; https://webkit.org/blog/17967/news-from-wwdc26-webkit-in-saf ; https://webkit.org/blog/18117/the-golden-rule-of-customizable-select/ |
| 7 | **View Transitions entre documentos** (`@view-transition { navigation: auto }`) para navegación MPA sin `wire:navigate` | Continuidad visual de la barra flotante entre páginas | Bajo | Chrome 126+, Safari 18.2+. Firefox parcial; no es Baseline. Degrada a navegación normal | https://caniuse.com/cross-document-view-transitions ; https://developer.chrome.com/docs/web-platform/view-transitions/cross-document |
| 8 | **`interpolate-size: allow-keywords`** para acordeones y paneles a `height:auto` | Expansión animada sin JS | Muy bajo | Solo Chromium (129+). Degrada a cambio instantáneo | https://developer.chrome.com/docs/css-ui/animate-to-height-auto ; https://caniuse.com/mdn-css_properties_interpolate-size_allow-keywords |

Descartados o con advertencia:
- **`popover="hint"`**: Chrome 133 y Firefox 149-153; Safari no. Usar `popover="auto"` y `manual`. https://caniuse.com/wf-popover-hint
- **`prefers-reduced-transparency`**: solo Chromium 118+; Safari no lo tiene por privacidad y Firefox lo deja desactivado. Usarlo como mejora y ofrecer además un **interruptor propio "vidrio reducido"** en la app. https://developer.mozilla.org/en-US/docs/Web/CSS/@media/prefers-reduced-transparency ; https://web-platform-dx.github.io/web-features-explorer/features/prefers-reduced-transparency
- **Lente SVG en `backdrop-filter: url()`**: Safari y Firefox ignoran la referencia SVG, así que es solo Chromium, como ya asume el prototipo. Hay trabajo en WebKit pero no confirmé que esté publicado `[no verificado]`. https://developer.chrome.com/docs/modern-web-guidance/guides/visual-design/soft-edge-content-fade ; https://bugs.webkit.org/show_bug.cgi?id=245510 ; https://bugzilla.mozilla.org/show_bug.cgi?id=1808785

---

## 4. Paquete compartido para que las ~12 apps se vean idénticas

### Cómo distribuyen las librerías del ecosistema

- **Flux UI**: `composer require livewire/flux`. El CSS se importa desde vendor en `app.css` (`@import '../../vendor/livewire/flux/dist/flux.css'`, requiere Tailwind 4.2+), más las directivas `@fluxAppearance` y `@fluxScripts`. Se actualiza con `composer update`. https://fluxui.dev/docs/installation
- **Livewire 4**: sirve su JS desde una ruta dinámica `/livewire-{hash}/livewire.js`, sin publicar nada. Si se publica, se recomienda `post-update-cmd` con `vendor:publish --tag=livewire:assets --force`. https://livewire.laravel.com/docs/4.x/installation
- **Filament 4**: `php artisan filament:assets` copia los assets a `/public`, y el instalador agrega `filament:upgrade` a `post-autoload-dump` para mantenerlos al día. https://filamentphp.com/docs/4.x/advanced/assets ; https://filamentphp.com/docs/5.x/deployment
- **maryUI**: Composer + `mary:install`, que edita `app.css` con daisyUI y las rutas `@source` del vendor (depende de Tailwind/npm). https://mary-ui.com/docs/installation
- **Laravel**: componentes anónimos de paquete vía `loadViewsFrom` → `<x-ryr::boton />`; assets con `publishes([...], 'public')` y `vendor:publish --tag=... --force`. Las vistas se pueden sobrescribir en `resources/views/vendor/ryr` (riesgo de deriva). https://laravel.com/docs/13.x/packages

### Comparación

| Opción | A favor | En contra |
|---|---|---|
| **(a) Paquete Composer** (Blade + CSS/JS precompilados en `dist/`) | Una sola dependencia versiona marcado, CSS y JS juntos, y componentes y estilos no se desincronizan. Encaja con Laravel/Livewire. Funciona en cPanel sin Node si se sirve por ruta o se publica | Hay que mantener un service provider y un build del paquete. Token para el repo privado en cada entorno de despliegue |
| **(b) Paquete npm privado** (GitHub Packages) vía Vite | Encaja si todas las apps compilan con Vite | Solo distribuye CSS/JS, no los Blade, así que habría dos versiones que sincronizar. GitHub Packages exige PAT **clásico** con `read:packages` incluso para instalar. Necesita Node en el build (problema en cPanel) | 
| **(c) CSS/JS versionado en CDN/R2** | Actualización instantánea sin redeploy. Cero tooling | El marcado Blade no viaja, así que hay deriva HTML/CSS. Un cambio rompe las 12 apps a la vez sin pruebas por app. Dependencia de red externa, y CSP/SRI más complicados |
| **(d) git submodule** | Sin registro ni tokens extra | Sin semver real (fija un commit). Flujos de clone/pull frágiles en Coolify/cPanel. Fácil de olvidar actualizar. No resuelve el registro de componentes |

Fuentes de tokens: GitHub Packages npm https://docs.github.com/en/packages/working-with-a-github-packages-registry/working-with-the-npm-registry ; Composer privado (token fine-grained de solo lectura de "contents", en `auth.json` fuera de git o `COMPOSER_AUTH`; un token fine-grained solo alcanza los repos de una organización) https://getcomposer.org/doc/articles/authentication-for-private-packages.md

### Tokens: Tailwind `@theme` vs custom properties

Tailwind compila `@theme` a variables en `:root` **y además** genera utilidades. Su propia guía: usar `@theme` si el token debe mapear a una clase utilitaria, y `:root` para variables sin utilidad. Un `theme.css` compartido se puede importar o publicar en npm. https://tailwindcss.com/docs/theme
Para apps en CSS vanilla sin Tailwind: **custom properties puras** en `tokens.css` (`:root` + `[data-theme=dark]` o `light-dark()`). Si alguna app usa Tailwind, el paquete puede incluir además un `tailwind-theme.css` opcional que mapea `@theme { --color-ryr-primario: var(--ryr-primario); }` sin duplicar valores `[criterio]`.

### Recomendación (`[criterio]`)

**Opción (a): paquete Composer privado `ryr/ui` en un repo de la organización**, al estilo Flux para componentes y al estilo Livewire para assets.

1. **Contenido:** `resources/views/components/*` (anónimos, `<x-ryr::…>`), `dist/ryr.css` (tokens + componentes, sin Tailwind), `dist/ryr.js` (vanilla: tema, destello, lente), SVG de la lente y los logos.
2. **Servir assets sin Node ni publicación:** directivas `@ryrStyles` / `@ryrScripts` que emiten `<link>`/`<script>` hacia una ruta del paquete (`/ryr-ui/{version}/ryr.css`) con `Cache-Control: immutable`. Es el modelo de Livewire: el asset siempre coincide con la versión instalada y funciona igual en Coolify y en cPanel. Alternativa para apps con Vite: `@import '../../vendor/ryr/ui/dist/ryr.css'`, como Flux.
3. **Semver:** MAJOR cambia marcado o nombres de componentes/tokens; MINOR agrega componentes o tokens; PATCH corrige estilos. Las apps requieren `^2.0` y despliegan con `composer.lock`, así que una actualización nunca entra sin pasar por el repo de cada app.
4. **Repositorio privado:** `"repositories": [{"type":"vcs","url":"https://github.com/<org>/ryr-ui"}]`, con un token fine-grained de solo lectura del repo `ryr-ui` en `COMPOSER_AUTH` en Coolify y en `auth.json` (fuera de git) en cPanel. Alternativa sin tokens por app: Private Packagist (de pago) `[no verificado]` costo.
5. **Despliegue de actualizaciones:** Dependabot (o Renovate) abre un PR por app al publicar un tag; el CI corre una prueba de humo visual y el coordinador mergea. Dependabot puede acceder a dependencias Composer en repos de GitHub `[no verificado]` para `vcs` privados en la misma organización; https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/manage-your-dependency-security/configure-access-to-private-registries
6. **Evitar deriva:**
   - Prohibir `vendor:publish` de las vistas: un test del paquete falla si existe `resources/views/vendor/ryr`.
   - Lint (stylelint) en cada app que rechace colores hex fuera de `var(--ryr-*)`.
   - `@ryrStyles` imprime `data-ryr-version` en `<html>`, y un comando `php artisan ryr:doctor` compara la versión con la última publicada.
   - Página de catálogo `/ryr-ui/kit` (solo en local) para revisar visualmente.

---

## Key Learnings

1. Apple documenta que Liquid Glass "illuminates from within" desde el punto de contacto y que sus reflejos responden a la luz y, a veces, al movimiento del dispositivo, no a un cursor que los persiga (WWDC25 sesión 219).
2. La guía de Chrome usa `button:active { scale: 0.97 }` con 150 ms `ease-out` como valor de ejemplo. Carbon y Fluent no escalan: cambian color.
3. Safari y Firefox ignoran `backdrop-filter: url(#svg)`, así que la lente SVG es solo Chromium. `prefers-reduced-transparency` también es solo Chromium.
4. Anchor positioning (ene-2026) y `field-sizing` (jun-2026) son Baseline. `corner-shape`, `interpolate-size`, `appearance: base-select` y `scroll-state()` siguen sin soporte en al menos un motor.
5. GitHub Packages npm exige PAT clásico con `read:packages` para instalar. Composer acepta un token fine-grained de solo lectura de "contents" para repos `vcs` privados.
