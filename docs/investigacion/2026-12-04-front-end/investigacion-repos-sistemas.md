# Investigación: repositorios públicos para mejorar marca, front y UX de `ryr/ui`

Fecha: 2026-12-09. Fuente de metadatos: `gh api repos/<owner>/<repo>` y `/releases` consultados hoy. Estrellas redondeadas.
Convenciones: `[criterio]` = juicio propio; `[no verificado]` = no confirmado en fuente primaria.

Stack objetivo: Laravel 13 + Livewire 4, Blade, CSS custom properties y JS vanilla, sin Node en las apps. Marcas Segurex (`#C6531C`), SDC (`#0B5FA5`) y neutra, con tema claro y oscuro, estilo Liquid Glass, WCAG 2.2 AA y Android de gama media.

---

## 1. Ficha por repositorio

### Meta

**meta/stylex** (antes `facebook/stylex`). Unas 10.6k estrellas, MIT, release 0.19.2 del 2026-11-12, activo. https://github.com/meta/stylex
- Qué es: un compilador de estilos atómicos para JS/React. `defineVars` genera custom properties con nombres únicos en tiempo de compilación, y sus valores pueden depender de `@media (prefers-color-scheme: dark)` (https://stylexjs.com/docs/learn/theming/defining-variables/). `createTheme` devuelve estilos que se aplican a la raíz de un subárbol (https://stylexjs.com/docs/api/javascript/createTheme/).
- Qué adoptar sin React `[criterio]`:
  1. Que un tema sea solo la sobrescritura de las mismas variables en un selector raíz (`[data-brand="sgx"]`, `[data-theme="dark"]`), nunca otro juego de clases.
  2. Los tokens se declaran en un único archivo por grupo y solo exportan tokens. Su equivalente para nosotros es un JSON por grupo.
  3. Los valores derivados (por ejemplo `hover` = f(`base`)) se resuelven en compilación, no en el navegador.
- Qué no aplica: el compilador Babel y el CSS atómico. Exigen bundler JS, y nuestras apps no tienen Node.

**react/react-strict-dom** (antes `facebook/react-strict-dom`). Unas 3.6k estrellas, MIT, release 0.0.54 del 2025-10-02 y commits en 2026-11. https://github.com/react/react-strict-dom
- Qué es: un subconjunto estricto de HTML y CSS para React web y nativo (README).
- No aplica: depende de React. La única idea transferible `[criterio]` es limitar qué propiedades CSS acepta un componente, lo que equivale a no exponer `class` arbitraria para alterar el componente sino props tipadas.

### Chrome / Google

**GoogleChrome/web-vitals**. Unas 8.7k estrellas, Apache-2.0, tag v6.2.3, push del 2026-11-12. https://github.com/GoogleChrome/web-vitals
- El build `web-vitals/attribution` añade a INP `interactionTarget` (selector), `interactionType`, `inputDelay`, `processingDuration`, `presentationDelay` y `longAnimationFrameEntries` (README).
- Existe una versión IIFE sin bundler (`web-vitals.attribution.iife.js` expone el global `webVitals`). El README recomienda autoalojarla en vez de usar el CDN.
- Se envía con `navigator.sendBeacon('/analytics', body)` (README).
- CLS solo se mide en Chromium. FCP, INP, LCP y TTFB se miden en Chromium, Firefox y Safari (README).
- Qué adoptar:
  1. Copiar el IIFE de atribución dentro de `dist/ryr.js` (o un `dist/ryr-rum.js` opcional) y servirlo por la ruta del paquete.
  2. Un endpoint `POST /ryr/rum` del paquete que guarde el p75 por ruta y dispositivo.
  3. Registrar `interactionTarget` para encontrar qué componente Livewire causa INP alto. `[criterio]`

**GoogleChrome/lighthouse-ci**. Unas 7.2k estrellas, Apache-2.0, v0.16.1 del 2026-11-11. https://github.com/GoogleChrome/lighthouse-ci
- `assert` admite presets (`lighthouse:recommended`, `lighthouse:no-pwa`), niveles `warn` y `error`, y las opciones `minScore`, `maxNumericValue` y `resource-summary:<tipo>:size`. También admite `assertMatrix` por URL, `numberOfRuns` (3 por defecto) y `startServerCommand` (https://github.com/GoogleChrome/lighthouse-ci/blob/main/docs/configuration.md).
- `temporary-public-storage` deja los informes públicos con enlace (misma fuente). Para apps internas hay que usar `filesystem`.
- Qué adoptar: en el repo `ryr-ui`, correr LHCI sobre la galería estática de componentes, con presupuestos de tamaño para `ryr.css` y `ryr.js` y accesibilidad = 1.

**GoogleChromeLabs/squoosh**. Unas 26k estrellas, Apache-2.0, push 2026-12. https://github.com/GoogleChromeLabs/squoosh
**jamsinclair/jSquash**. 757 estrellas, Apache-2.0, último push 2026-01-05. https://github.com/jamsinclair/jSquash
- Utilidad marginal: optimizar a mano los logos y fondos AVIF/WebP que trae el paquete. No aplica en runtime: son codecs WASM para navegador o worker. Para imágenes subidas por usuarios conviene una solución del lado PHP. `[criterio]`

**GoogleChromeLabs/quicklink**. Unas 11k estrellas, Apache-2.0, 3.0.2 del 2026-08-04. https://github.com/GoogleChromeLabs/quicklink
- Prefetch de los enlaces visibles en tiempo ocioso. Livewire ya trae `wire:navigate` con prefetch al pasar el cursor, así que quicklink sería redundante. `[criterio]` `[no verificado: detalle de prefetch en Livewire 4]`
- Alternativa estándar: Speculation Rules (`<script type="speculationrules">`) con reglas de documento, `href_matches` y `eagerness: moderate`. En móvil Chrome limita las reglas moderate/eager a 6 prefetch y 2 prerender. Chrome no especula con Save-Data ni bajo presión de memoria (https://developer.chrome.com/docs/web-platform/prerender-pages).
- Adoptar solo `prefetch` (no `prerender`) y excluir las rutas con efectos (`/logout`, exportaciones, acciones GET). `[criterio]`

**argyleink/gui-challenges** + la serie "Building a component" de web.dev. Unas 3k estrellas, Apache-2.0, último push 2025-02-19 (inactivo). https://github.com/argyleink/gui-challenges
- Hay artículos para sidenav, tabs, settings, color scheme, switch, split button, multi-select, toast, theme switch, loading bar y dialog (README con enlaces, por ejemplo https://web.dev/building-a-dialog-component/ y https://web.dev/building-a-theme-switch-component/).
- Qué adoptar: el patrón de los componentes en HTML semántico (`<dialog>`, `<input type=checkbox role=switch>`, `<progress>`), CSS primero y JS mínimo, y el theme switch que persiste la preferencia y respeta `prefers-color-scheme`. Son referencia de implementación, no una dependencia.

**argyleink/open-props**. Unas 5.6k estrellas, MIT, npm 1.7.23 (2026-01-31), push 2026-10. Hay una rama `2.0.0beta` sin release. https://github.com/argyleink/open-props
- Ofrece props CSS de easings, sombras, tamaños, colores, gradientes y animaciones (README).
- Novedad: publica `open-props.resolver.json` en formato DTCG `"version": "2025.10"` (https://github.com/argyleink/open-props/blob/main/open-props.resolver.json).
- Qué adoptar: copiar valores de easings (`--ease-spring-*`, `--ease-out-*`) y de capas de sombra como primitivos propios de movimiento y elevación. No conviene depender del paquete entero. `[criterio]`

### Especificación y herramientas de tokens

**design-tokens/community-group (DTCG)**. Unas 2.2k estrellas. https://github.com/design-tokens/community-group
- La versión 2025.10 es la primera estable, publicada el 2025-10-28. Tiene tres módulos: Format, Color y Resolver (https://w3.org/community/design-tokens/2025/10/28/design-tokens-specification-reaches-first-stable-version/ y https://www.designtokens.org/tr/2025.10/).
- Es un informe de Community Group, no un estándar W3C (https://www.designtokens.org/faq/).
- Qué adoptar: escribir los tokens con `$value`, `$type` y `$description`, y modelar marca × tema con el módulo Resolver (sets y modifiers). `[criterio]`

**style-dictionary/style-dictionary**. Unas 4.9k estrellas, Apache-2.0, v5.8.0 del 2026-11-03, activo. https://github.com/style-dictionary/style-dictionary
- Soporta DTCG de primera clase. El formato 2025.10 "does not have full support yet" según su página de DTCG (https://styledictionary.com/info/dtcg/), y la v5.7.0 añadió los valores `duration` de 2025.10 (releases).
- Ha publicado parches de prototype pollution en 5.5.5 y 5.7.1, así que conviene fijar una versión ≥ 5.7.1 (https://github.com/style-dictionary/style-dictionary/releases).
- Qué adoptar: es el motor de build del repo `ryr-ui` (formato `css/variables`, `outputReferences: true` y un build por combinación de marca y tema).

**tokens-studio/sd-transforms**. 252 estrellas, MIT, v2.0.3 del 2025-12. https://github.com/tokens-studio/sd-transforms
- Solo es útil si diseño trabaja en Figma con Tokens Studio. Si no hay Figma, no aplica. `[criterio]`

### Sistemas de diseño maduros

**primer/primitives** (GitHub). 425 estrellas, MIT, 11.10.1 del 2026-12-07. https://github.com/primer/primitives
- Tokens en JSON5 con `$value`/`$type` en `src/tokens`, compilados con Style Dictionary a `dist/css`. Los temas son overrides que contienen solo los tokens que cambian (`functional/color/[light|dark]/overrides`). Hay nueve temas, entre ellos light/dark high-contrast y variantes para daltonismo (README).
- Es el modelo de referencia para nuestro pipeline: base, funcional y overrides por tema. Añadir un tema de alto contraste sería barato con este esquema. `[criterio]`

**adobe/spectrum-design-data** (antes `spectrum-tokens`). 163 estrellas, Apache-2.0, activo en 2026-12. https://github.com/adobe/spectrum-design-data
**adobe/spectrum-css** quedó archivado el 2026-10-13 y la recomendación es usar Spectrum Web Components (https://github.com/adobe/spectrum-css).
- Qué adoptar: la idea de esquemas de componentes (JSON que describe props, variantes y estados) como contrato para documentar cada `<x-ryr::*>`. `[criterio]`

**microsoft/fluentui** (`@fluentui/web-components` 3.2.6). Unas 20k estrellas, push diario. https://github.com/microsoft/fluentui
- Los web components se estilizan con tokens en variables CSS aplicadas con `setTheme(webLightTheme)` (README de `packages/web-components`).
- Idea: un tema es un objeto plano de tokens que se aplica en la raíz. No aplica como dependencia: necesita bundler y su runtime de custom elements. `[criterio]`

**material-components/material-web**. Unas 11.5k estrellas, Apache-2.0, v2.5.0. El README dice "MWC is in maintenance mode pending new maintainers" (https://github.com/material-components/material-web).
- No adoptar. Solo la idea de color dinámico: generar una paleta tonal desde un color semilla. `[criterio]`

**alphagov/govuk-frontend**. Unas 1.5k estrellas, MIT, v6.6.0 del 2026-10-15, push hoy. https://github.com/alphagov/govuk-frontend
- El JS se carga con `type="module"`. La clase `govuk-frontend-supported` solo se añade si el navegador soporta módulos. `createAll(Component, config, scope)` e `initAll({scope})` inicializan los componentes, registran los errores en consola y aceptan un `onError` (https://frontend.design-system.service.gov.uk/import-javascript/).
- El patrón de error summary va arriba del `main`, recibe foco al cargar y enlaza cada error con su campo. Se antepone "Error: " al `<title>`. El `role="alert"` va en un elemento interno, y el mensaje en línea lleva un prefijo oculto "Error:" con `aria-describedby` (https://design-system.service.gov.uk/components/error-summary/).
- Qué adoptar (alto valor):
  1. Componentes con `data-module="ryr-*"` y un `Ryr.createAll(scope)` reinvocable después de cada morph de Livewire.
  2. `<x-ryr::error-summary>` + `<x-ryr::field :error>` con exactamente esa semántica.
  3. Mejora progresiva: si el JS falla, el formulario sigue funcionando.

**Shopify/polaris**. El repo React está archivado (`Shopify/polaris-react-archive`) y `polaris-tokens` está archivado desde 2022 (`gh search repos polaris --owner Shopify`).
- No aplica: no hay base mantenida que estudiar.

**radix-ui/colors**. Unas 1.8k estrellas, MIT, push 2025-12-17. https://github.com/radix-ui/colors
- Escala de 12 pasos con semántica fija. Los pasos 1-2 son fondos de app. Los pasos 3-5 son fondos de componente (normal, hover y pressed/selected). Los pasos 6-8 son bordes y anillo de foco. Los pasos 9-10 son sólidos (botón y su hover). Los pasos 11-12 son texto, con Lc 60 y Lc 90 APCA garantizados sobre el paso 2 (https://www.radix-ui.com/colors/docs/palette-composition/understanding-the-scale).
- Qué adoptar: generar una escala de 12 pasos por marca (naranja SGX, azul SDC y gris neutro), con un juego para claro y otro para oscuro, y mapear los roles semánticos a pasos fijos. Es la pieza que hoy más falta para el oscuro (ver sección 4). `[criterio]`

**shoelace-style/webawesome** (Shoelace está archivado y apunta aquí). Unas 1.4k estrellas, MIT, v3.15.0 del 2026-11-17. https://github.com/shoelace-style/webawesome
- Tokens con prefijo `--wa-`, clases `wa-light`, `wa-dark` y `wa-invert` por sección, y clases `wa-brand-*` por elemento (https://webawesome.com/docs/customizing/). El Theme Builder es Pro.
- Qué adoptar: un prefijo único (`--ryr-`) y un tema aplicable por sección. Por ejemplo, un modal en oscuro dentro de una app clara con `data-theme` en cualquier nodo, no solo en `<html>`. `[criterio]`

### Ecosistema Livewire

**livewire/flux**. 983 estrellas, v2.22.0 del 2026-11-19. Su composer admite `livewire ^3.7.4|^4.0` e `illuminate ^13.0` (https://github.com/livewire/flux/blob/main/composer.json). Sin licencia SPDX en GitHub, y Flux Pro es de pago (https://fluxui.dev/docs/installation).
- Requiere Tailwind 4 (README), así que no es adoptable tal cual. Las convenciones sí son muy transferibles:
  - Principios (https://fluxui.dev/docs/principles): nombres cortos de una palabra (`input`, no `text-input`), "heading" de forma consistente, composición (`field` + `label` + `input` + `error`) junto con un atajo simple (`<flux:input label="Email" wire:model="email"/>`), `<dialog>` y popover nativos, "CSS first", y "We provide padding, you provide margins".
  - Theming con tres variables de acento: `--color-accent` (fondo del botón primario), `--color-accent-content` (texto en acento, más oscuro y legible) y `--color-accent-foreground` (contenido sobre el acento), con valores distintos en `.dark`. `:accent="false"` desactiva el acento en tabs y links (https://fluxui.dev/docs/theming).
  - Botón (https://github.com/livewire/flux/blob/main/stubs/resources/views/flux/button/index.blade.php): props `variant` (por defecto `outline`), `size` (por defecto `base`), `icon`, `icon:trailing`, `loading`, `square` (automático si no hay texto) y `kbd`. El estado de carga se activa solo si hay `wire:click` o `type=submit`, mediante `wire:loading.attr="data-flux-loading"` más un `wire:target` derivado.
  - Distribución sin Node (https://github.com/livewire/flux/blob/main/src/AssetManager.php): `Route::get('/flux/flux.js')`, URL con `?id=<hash del manifest>`, `Cache-Control: public, max-age=31536000`, atributo `data-navigate-once` y soporte de `nonce` para CSP.

**livewire/blaze**. 760 estrellas, MIT, push 2026-12-07. Requiere `illuminate ^13.0` (https://github.com/livewire/blaze).
- Compila los componentes Blade anónimos a funciones PHP. Su benchmark pasa de 500 ms a 13 ms con 25 000 componentes. Ofrece "folding" (prerender a HTML estático) y memoización (README). Flux ya usa `@blaze(fold: true)`.
- Qué adoptar: añadir `@blaze` a los componentes hoja de `ryr/ui` (botón, badge, icono), lo que beneficia las tablas densas. `[criterio]` Hay que probar la compatibilidad con slots y `$attributes`.

**filamentphp/filament**. Unas 33k estrellas, MIT, v5.12.5 del 2026-12-06. https://github.com/filamentphp/filament
- `FilamentColor::register(['primary' => '#ff0000'])` genera una paleta de 11 tonos OKLCH (50-950) desde un hex, y escoge el tono por componente con el ratio de contraste WCAG (https://filamentphp.com/docs/5.x/styling/colors). Advierte que la paleta pasada a `colors()` es configuración no confiable.
- Qué adoptar: la selección del tono por contraste calculado, no a ojo. `[criterio]`

**robsontenorio/mary**. Unas 1.5k estrellas, push 2026-10. Usa daisyUI y Tailwind (https://github.com/robsontenorio/mary).
- No aplica: depende de Tailwind y daisyUI, y su API no aporta nada que Flux no cubra mejor. `[criterio]`

### Calidad

**dequelabs/axe-core**. Unas 8k estrellas, MPL-2.0, v4.14.1 del 2026-11-16 (https://github.com/dequelabs/axe-core). `@axe-core/playwright` 4.14.1 (npm). Guía oficial en https://playwright.dev/docs/accessibility-testing.
**Playwright** `toHaveScreenshot` para regresión visual (https://playwright.dev/docs/test-snapshots). `@playwright/test` está en 1.65.2 (npm).
**oddbird/css-anchor-positioning**. Polyfill de anchor positioning, BSD-3, activo (https://github.com/oddbird/css-anchor-positioning). Sirve para posicionar popovers flotantes. Evaluar su peso antes de incluirlo. `[criterio]`

---

## 2. Top 12 mejoras (valor / esfuerzo)

| # | Mejora | Grupo | Valor | Esfuerzo |
|---|---|---|---|---|
| 1 | Tokens en DTCG 2025.10 como fuente única → Style Dictionary v5 → `dist/ryr.css` con variables `--ryr-*` por marca × tema (Primer como modelo) | a | Alto | Medio |
| 2 | Tres niveles de tokens: primitivo (escalas) → semántico (`--ryr-color-accent`, `-accent-content`, `-accent-fg`, `-surface-*`, `-border-*`, `-text-*`) → componente (`--ryr-button-bg`) | a | Alto | Bajo |
| 3 | Escalas de 12 pasos tipo Radix por marca, con roles fijos y test automático de contraste AA (4.5:1 texto, 3:1 UI y foco) en el build | a | Alto | Medio |
| 4 | Tokens de movimiento (duraciones DTCG `duration`, easings tomados de Open Props) y elevación, con `prefers-reduced-motion` y un interruptor propio de "reducir transparencia" | a | Medio | Bajo |
| 5 | Convenciones de API Blade al estilo Flux: nombres cortos, `variant`/`size`/`icon`, composición `field`+`label`+`input`+`error` con atajo `label=`, y loading automático con `wire:target` | b | Alto | Medio |
| 6 | Patrón de errores de GOV.UK: `error-summary` con foco, enlaces a campos, prefijo "Error:" en `<title>` y `aria-describedby` | b | Alto | Bajo |
| 7 | JS con `data-module` + `Ryr.createAll(scope)` idempotente, reinvocado tras morph y `wire:navigate`, con `onError` y mejora progresiva | b | Alto | Medio |
| 8 | Primitivas nativas: `<dialog>`, `popover`, `<details>`, `role=switch`, como en los artículos "Building a…" y en Flux | b | Medio | Bajo |
| 9 | RUM con web-vitals (IIFE de atribución autoalojado) → `POST /ryr/rum` del paquete, p75 de INP, LCP y CLS por ruta e `interactionTarget` | c | Alto | Bajo |
| 10 | Playwright en `ryr-ui`: capturas por componente × marca × tema × viewport Android, más axe-core en la misma corrida | c | Alto | Medio |
| 11 | Lighthouse CI en PRs de `ryr-ui` (target `filesystem`, presupuestos de bytes de `ryr.css`/`ryr.js`, accesibilidad = 1) | c | Medio | Bajo |
| 12 | Rendimiento de render: `@blaze` en componentes hoja, y Speculation Rules solo `prefetch` `moderate` con exclusiones | c | Medio | Bajo |

Orden sugerido `[criterio]`: 2 → 1 → 3 → 6 → 5 → 9 → 7 → 10 → 4 → 8 → 11 → 12.

---

## 3. Propuesta concreta para `ryr/ui`

### 3.1 Pipeline de tokens (Node solo en el repo `ryr-ui`)

```
ryr-ui/
  tokens/                       # fuente única, DTCG 2025.10 ($value/$type/$description)
    primitive/color.sgx.json    # escala naranja 1-12, light y dark
    primitive/color.sdc.json    # escala azul 1-12
    primitive/color.neutral.json
    primitive/space.json  radius.json  font.json  motion.json  shadow.json  glass.json
    semantic/base.json          # accent, surface, border, text, focus, danger...
    semantic/theme.dark.json    # overrides: solo los tokens que cambian (estilo Primer)
    component/button.json  field.json  dialog.json ...
    ryr.resolver.json           # sets + modifiers: brand {sgx,sdc,neutral} × theme {light,dark}
  build/
    tokens.mjs                  # Style Dictionary v5 (>=5.7.1), un build por combinación
    contrast.test.mjs           # falla el build si un par semántico < 4.5:1 o UI < 3:1
  resources/css/  resources/js/ # fuentes de componentes
  resources/views/components/   # <x-ryr::*>
  dist/                         # COMMITEADO, lo único que usan las apps
    ryr.css                     # base + componentes + todas las marcas y temas por selector
    ryr.js                      # IIFE: Ryr.createAll, glass lens, theme switch
    ryr-rum.js                  # opcional: web-vitals attribution IIFE + beacon
    manifest.json               # hashes para ?id= (patrón Flux)
    tokens.json                 # tokens resueltos, para documentación y otras apps
```

- Selectores de salida: `:root,[data-brand="sgx"]` para la marca y `[data-theme="dark"]` para el tema, ambos aplicables a cualquier nodo (idea de Web Awesome y StyleX). Con `@media (prefers-color-scheme: dark)` como valor por defecto si no hay `data-theme`. `[criterio]`
- Las tres marcas van en un único `ryr.css`. Las variables de color pesan pocos KB, y así se evita una petición extra al cambiar de empresa. `[criterio]`
- Las apps solo ejecutan `composer update ryr/ui`. Una ruta `GET /ryr/{file}` del service provider sirve `dist/` con `?id=<hash>`, `Cache-Control: public, max-age=31536000, immutable` y `nonce`, más las directivas `@ryrStyles` / `@ryrScripts` (copiado del `AssetManager` de Flux).

### 3.2 Convenciones de API Blade

- Prefijo `x-ryr::`, nombres de una palabra: `button`, `input`, `select`, `field`, `label`, `error`, `dialog`, `menu`, `tabs`, `table`, `badge`, `toast`, `heading`, `card`.
- Props canónicas en todos los componentes (inspiradas en Flux): `variant` (`primary|secondary|ghost|danger`; el color de empresa solo en `primary` y en el estado seleccionado), `size` (`s|m|l`, por defecto `m`), `icon`, `icon:trailing`, `loading` (automático con `wire:click`/`type=submit`), `disabled`, `label`, `description`, `error`.
- Atajo y composición:
  `<x-ryr::input label="Correo" wire:model="email" />` equivale a
  `<x-ryr::field><x-ryr::label/><x-ryr::input/><x-ryr::error name="email"/></x-ryr::field>`.
- `error` se lee por defecto de `$errors` según `wire:model` o `name`. El campo recibe `aria-invalid` + `aria-describedby`, y `<x-ryr::error-summary/>` sigue el patrón de GOV.UK.
- Sin márgenes externos en los componentes: el layout lo da la página (principio de Flux).
- JS: `data-module="ryr-dialog"`, y `Ryr.createAll(root)` es idempotente (marca `data-ryr-init`) y escucha `livewire:navigated` y los hooks de morph.
- Estados obligatorios por componente, documentados y capturados en Playwright: default, hover, focus-visible, active, selected, disabled, loading, error, empty.

---

## 4. Contradicciones o tensiones con decisiones actuales (con evidencia)

1. **"Reducir transparencia" no se puede delegar al sistema operativo.** `prefers-reduced-transparency` existe en Chrome 118+ y Chrome Android. Firefox lo tiene solo detrás de una preferencia, y Safari e iOS no lo soportan (MDN BCD: https://github.com/mdn/browser-compat-data/blob/main/css/at-rules/media.json). Además MDN lo marca como experimental y no Baseline (https://developer.mozilla.org/en-US/docs/Web/CSS/@media/prefers-reduced-transparency). Apple tuvo que añadir un ajuste de transparencia tras las críticas de legibilidad (https://nngroup.com/articles/liquid-glass, vía https://anderegg.ca/2025/10/12/nielsen-norman-group-on-ios-26-usability). Recomendación: un interruptor propio en `ryr/ui` que se combine con la media query.
2. **El vidrio sobre contenido perjudica la legibilidad.** NN/g documentó problemas de legibilidad y previsibilidad en Liquid Glass (fuentes arriba). Esto **respalda** la decisión actual de usar vidrio solo en el marco y los controles flotantes, con superficies densas opacas. No es una contradicción, es evidencia a favor.
3. **El naranja SGX `#C6531C` tiene margen cero.** Contra blanco da 4.51:1 (cálculo WCAG propio). Pasa AA en texto normal por 0.01, así que cualquier capa translúcida debajo del texto blanco del botón puede bajarlo de 4.5. Debe ir siempre sobre un fondo sólido (paso 9 opaco), nunca sobre vidrio. `[criterio]`
4. **El azul SDC `#0B5FA5` no sirve como texto o acento en oscuro.** Da 2.59:1 sobre `#1C1C1E` y 2.85:1 sobre `#121212` (cálculo propio). Falla AA tanto en texto (4.5) como en UI (3). Hace falta un `accent-content` más claro en oscuro, como el patrón de Flux de `accent-content` distinto en `.dark` (https://fluxui.dev/docs/theming). En oscuro, el naranja da 3.77:1 sobre `#1C1C1E`, que vale para UI pero no para texto.
5. **La lente SVG solo funciona en Chromium.** Ya está asumido. Conviene verificar el coste en Android de gama media con el RUM (INP y LoAF de `longAnimationFrameEntries`) antes de activarla por defecto en móvil. `[criterio]` `[no verificado: coste concreto de backdrop-filter con url() en GPU móvil]`
6. **Material Web y Spectrum CSS no son buenas referencias a largo plazo.** El primero está en mantenimiento y el segundo archivado (fuentes arriba). Polaris no tiene base pública mantenida. Mejor tomar como referencia Primer, GOV.UK, Radix y Flux.

## Fuentes principales
- https://github.com/meta/stylex · https://stylexjs.com/docs/learn/theming/defining-variables/
- https://github.com/GoogleChrome/web-vitals · https://github.com/GoogleChrome/lighthouse-ci/blob/main/docs/configuration.md
- https://developer.chrome.com/docs/web-platform/prerender-pages · https://github.com/argyleink/gui-challenges
- https://www.designtokens.org/tr/2025.10/ · https://styledictionary.com/info/dtcg/ · https://github.com/primer/primitives
- https://frontend.design-system.service.gov.uk/import-javascript/ · https://design-system.service.gov.uk/components/error-summary/
- https://www.radix-ui.com/colors/docs/palette-composition/understanding-the-scale
- https://fluxui.dev/docs/principles · https://fluxui.dev/docs/theming · https://github.com/livewire/flux · https://github.com/livewire/blaze
- https://filamentphp.com/docs/5.x/styling/colors · https://webawesome.com/docs/customizing/
