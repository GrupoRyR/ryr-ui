# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

Designs for 2.2.0, waiting for the user's yes in the gallery (`tests/browser/gallery.html`). Tickets `20261214-sgx-gastos-004` (items 1b and 2), `20261211-gestor-contabilidad-037` and `20261221-gestor-contabilidad-086` (items 1 and 2) in the offices hub.

### Added
- `<x-ryr::theme-toggle>`: sun / moon button, saved in the browser (`ryr:tema`, the 1.9 `g-theme` is read too) and optionally per user (`action`, a POST with the CSRF token). `Ryr.theme.get()` / `set()`, event `ryr-theme-change`.
- `<x-ryr::menu>`, `menu.item`, `menu.heading`, `menu.separator`: native popover with a frame and one backing, anchored to its button (`placement` `end`, `start`, `up`), closed after a choice.
- `<x-ryr::timeline>`, `timeline.round`, `timeline.event`: rounds of events in an ordered list, newest round open, Bogotá times, status pill per event, reason, substitute, note and rule. `Ryr\Ui\Support\Timeline`.
- `<x-ryr::sheet>`: side panel on desktop and bottom sheet on phones, modal or not, deep link (`?item=`), sticky footer, focus to the title and back to the opener, a dialog on top, Livewire-safe (`wire:ignore.self`). Openers reuse `data-ryr-open`, with `data-ryr-item`.
- `<x-ryr::company-switch>`: the top bar's company switch, one POST form per company, brand marks on white discs, the Neutral «Todas» option with a layers glyph, marks only on phones. `Ryr\Ui\Support\CompanySwitch`.
- Icons `layers` and `logout`.
- Review gallery `tests/browser/gallery.blade.php` (rendered by `composer kitchen-sink`) and its browser smoke checks: 3 brands x 2 themes x 375 / 1280 px, axe with the sheet closed and open.

### Changed
- `@ryrStyles`: the inline anti-flash script also restores the stored theme when the server printed none.

### Fixed
- A `[popover]` with `.ryr-ctrl` or `.ryr-panel` is `position: fixed` again and hidden while closed. On a scrolled page such a menu opened off-screen (SGX Gastos measured -1346 px after scrolling 2000 px), and `.ryr-panel` showed a closed popover.

## [2.1.4] - 2026-12-18

Two contrast findings around the phone tab bar (`<x-slot:tabbar>` of `<x-ryr::shell>`, under 700 px) that SGX Gastos measured on 2.1.3 (ticket `20261218-sgx-gastos-008`, offices hub).

### Fixed
- Tab bar labels over content scrolling beneath the bar: SGX measured 4.06:1 (light) and 2.76:1 (dark) in WebKit under `prefers-contrast: more`, and 4.27:1 in WebKit dark without it. Cause: the labels sit on the shared control glass (white at 52 % light, 34 35 40 at 55 % dark), and without the lens (WebKit, every touch screen) its 3 px blur does not hide a dark line or a light photo beneath a label. Under more contrast the chips' 1.5 px ink ring is such a line: in the kitchen sink it put 4.06:1 under «Solicitudes» in WebKit, and 10.96:1 with that ring removed. The tab bar now has its own glass, `--ryr-tabbar-bg` (white at 62 % light, 76 % dark), which keeps the labels at 4.5:1 or more over any content: black under a light bar (4.79:1 in Chromium and WebKit) or white under a dark one (4.99:1 computed; white counts unfiltered because WebKit does not dim it with the glass filter's `brightness(.90)`: on 2.1.3 a white block gave 2.54:1 in WebKit and 3.00:1 in Chromium).
- Page text in the strip between the tab bar and the screen edge, light theme: SGX measured «Sin comprobante» at 3.96:1 (Chromium) and 3.95:1 (WebKit), and dark field edges at 3.47:1 there. Cause: the bar's drop shadow (`--ryr-elevation`, 12 px down, 32 px blur) falls on that strip. In the kitchen sink a status pill there went from 4.78:1 to 3.40:1 (WebKit) and 3.59:1 (Chromium) with the shadow and back to 4.78:1 without it, the same as with no bar. The tab bar casts no drop shadow now; it keeps its rim highlights, and the 2 px ink edge under `prefers-contrast: more`. The shell already reserved the bar's height plus the safe area at the end of the page; that was not the cause.
- Build contrast test: tab bar labels on `tabbar-bg` over the worst content in every brand and theme, and the 2.1.3 glass as a failing regression case. Browser smoke test at 375 px: labels over a black (light) or white (dark) block under the bar, and the strip under the bar unchanged by the bar.

### Changed
- What apps see on phones: the tab bar is less see-through and has no drop shadow. Its size and position do not change.

## [2.1.3] - 2026-12-17

### Fixed
- Field edge in light theme still under 3:1 on 2.1.2 (SGX Gastos re-measurement through the glass: WebKit 2.51–2.60 on 8 of 13 «Nuevo gasto» fields, Chromium 2.77 on one field at 375 px; rendered border about `rgb(149)` on `rgb(236 236 235)`). Cause: browsers paint a 1.5 px border as one device pixel at 1x, and a field on a fractional position (composited glass, scroll) spreads that pixel over two at about half strength. On the kitchen sink at a half-pixel offset the 2.1.2 edge drops to 2.23 (Chromium) and 1.99 (WebKit), and no colour fixes that alone: even `#303237` stays at 2.56. Fields and the upload zone now have a 2 px edge (`--ryr-field-edge-width`), which always keeps one pixel fully covered, and light `--ryr-field-edge` is the opaque `gray.600` `#5E6168` (5.25:1 on `rgb(236 236 235)`, 6.20:1 on `#FFFFFF`; 5.44:1 measured in Chromium and WebKit at every sub-pixel offset). Dark keeps its colour (ink at 60 %): with 2 px it measures 6.34:1 or more at every offset, where 1.5 px fell to 2.72 in Chromium at a half-pixel offset.
- Build contrast test: the SGX 2.1.2 pair (`rgb(149)` on `rgb(236 236 235)`, 2.53:1) as a regression case, the light edge opaque and at least 3.3:1 on `rgb(236 236 235)` and `#FFFFFF`, and the edge width at least 2 px. The browser smoke test checks the computed 2 px edge in every brand and theme.

### Changed
- Correction, noted in 2.1.4: the 2 px field edge made text fields and lists 2 px taller (42.5 to 44.5 px, measured by SGX Gastos), because engines had laid out the old 1.5 px edge as 1 px. Text areas, widths and left edges did not change.

### Known gaps
- Not re-measured through the real glass in SGX Gastos yet; the numbers above are the kitchen sink at sub-pixel offsets plus the token checks.
- Not in this release: the tab bar under `prefers-contrast: more` in WebKit (4.06:1 light, 2.76:1 dark in the same re-measurement).

## [2.1.2] - 2026-12-17

Three accessibility findings SGX Gastos measured on 2.1.1 through the real glass (`docs/verificacion-marca-2.md` of `GrupoRyR/sgx-gastos`, 2026-12-17), and the SGX Gastos tab icon (ticket `20261217-sgx-gastos-005`, offices hub).

### Added
- SGX Gastos tab icon, `@ryrFavicons('sgx-gastos')`: prints `<link rel="icon" type="image/svg+xml">` for `favicon-sgx-gastos.svg` (the icon the user approved, unchanged) and `<link rel="apple-touch-icon" sizes="180x180">` for `favicon-sgx-gastos-180.png`, both hashed through the asset route. `AssetManager::favicons($app)` accepts only `[a-z0-9-]+` and throws for an app without icons in the package.
- Asset route: `svg` (`image/svg+xml`, with `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'`) and `png` (`image/png`). `npm run build` copies `resources/icons/*` into `dist/` and the manifest; `node build/favicons.mjs` renders the 180 px PNG from the SVG with the installed Edge.

### Fixed
- `<x-ryr::segmented>` under `forced-colors: active`: the label of the selected option (`aria-pressed`, `aria-current="page"` or `"true"`; top bar and phone tab bar, both themes) was hidden behind a solid block. The browser draws a Canvas backplate behind text in forced colours, and the label was set to `HighlightText`, which is the Canvas colour in the usual palettes; without JS the brand fill was dropped too, leaving the label on Canvas. The selected option now opts out (`forced-color-adjust: none`) and paints its own `Highlight` pill with `HighlightText`, with and without JS, and its focus ring is `CanvasText`. The browser smoke test checks it in both themes at 375 and 1280 px, with and without JS.
- Field edge (`--ryr-field-edge`: inputs, selects, text areas, money input and the upload zone) under 3:1: ink at 48 % (light) and 40 % (dark) measured 1.70–2.42:1 and 2.20–2.98:1 through the glass. Now 72 % and 60 %: 3.73:1 or more (light) and 3.78:1 or more (dark) against the worst background those measurements imply. The resting edge is now as dark as the error red, so an invalid field and an invalid upload zone also get a thicker edge (1 px inset in `crit`), not only a hue; Neutral light focuses fields with `accent-ink` (`#17191C`) instead of its grey accent, which matched the new resting edge.
- `ok` text in light theme (`.ryr-status--ok`, alerts, toasts): `#186237` measured 4.41:1 in WebKit on the status pill at the bottom of a 375 px screen. Now `#155830`: 5.07:1 against the same background, 6.91:1 on the pill over the backing. Dark theme unchanged (5.33:1 measured).
- Build contrast test: pairs against the worst backgrounds measured through the glass, solved from each 2.1.1 measurement.

### Known gaps
- Not re-measured through the glass in an app: the new values come from the backgrounds the SGX measurements imply. SGX Gastos re-runs its measurement on 2.1.2.
- Thin margins kept as they are (pass): selected pill text 4.92:1, «Sin comprobante» pill 4.60–4.65:1, tab bar icons 4.71:1.

## [2.1.1]

### Fixed
- Phone tab bar (`<x-slot:tabbar>` of `<x-ryr::shell>`, under 700 px): it is fixed to the bottom of the screen again. In 2.1.0 `.ryr-ctrl { position: relative }`, with the same specificity and later in the file, beat `.ryr-tabbar { position: fixed }`, so the bar sat at the end of the page instead of floating (ticket `20261214-sgx-gastos-004`, point 1, offices hub). The browser smoke test now checks the computed `position` and that the bar sits at the bottom of a 375 px viewport.

## [2.1.0]

Three components Gestor de Cartera asked for in ticket `20261209-gestor-cartera-004` (offices hub), from the gallery designs the user approved on 2026-12-09 (screen «Cartera»).

### Added
- `<x-ryr::money-input>`: Colombian peso field for Gestor de Cartera (gallery «Campo de pesos», approved 2026-12-09). Thousands «.» while typing, decimal «,», `decimals` 0 to 2 (default 0, a typed comma is then ignored wherever it is typed; with decimals a second separator is refused), a server `value` with a longer fraction rounded half up to the field's decimals, pasted «1.215.500», «1215500» or Excel/SAP «1234567.50» read in their notation, caret kept after the same digit, «$» `prefix` outside the editable text. Without JS the visible input carries the `name`; with JS the plain number travels in a hidden input. A minus sign, typed, pasted or dropped, is refused with a message. `max` (and `max-message`, a formatted «7.599.750» read in its notation) shows a `warn` notice with icon next to the field that never blocks the submit; `data-max` may change at runtime; the observer and the `pageshow` listener are released once the field leaves the page. Errors follow `<x-ryr::input>`.
- `resources/js/money.js`: pure helpers `cleanMoney`, `formatTyped`, `formatClean`, `normalizePasted`, `pasteText` (with node tests) behind the `ryr-money-input` module.
- `<x-ryr::bulk-progress>`: progress of a bulk mail run for Gestor de Cartera (gallery «Progreso de envío masivo», approved 2026-12-09). Seven counters with icon + word and tabular figures, a neutral `ink-2` bar that moves with `transform: scaleX()` (no animation under reduced motion) with «84 de 104 correos procesados», «Faltan 20» and «a 25 por minuto», excluded and no-email clients out of the bar, the failed and bounced list with e-mail and reason, and a notice with who started the run and when. The server render is complete from `run`; `poll` (JSON URL, every 5 s while open and visible, back-off on errors) and `Ryr.instance(el, 'bulk-progress').update(run)` refresh it without reloading, and `ryr-bulk-progress-change` fires on each change. A finished run releases its observers and re-attaches them if an open state is pushed later; an unknown polled or pushed status keeps the last good view and stops polling (the server render throws on it). The default `id` is a hash of title and start, stable across renders; with nothing to send the bar reads 0 of 1. `retry` is a plain POST form with CSRF, shown only with failed mails. A polite live region says milestones only (start, 25/50/75 %, first failure, retry, end), never per row, and not from a hidden view. Works without Livewire; Livewire apps use `wire:poll.5s.visible` on their wrapper instead of `poll`.
- `Ryr\Ui\Support\BulkRun`: normalises the run (`from`, ISO 8601 times) for the component and for the poll endpoint, and builds the same sentences as the script (a node test compares both).
- Icons `send`, `bounce`, `mail-off`, `minus-circle`, `rotate` and `user` from the gallery.
- `<x-ryr::viewer>`: payment support viewer for Gestor de Cartera (gallery «Visor de soporte», approved 2026-12-09). Previous and next file with the name and «1 de 3», announced politely; photos with zoom, «Ver completo», fit to width and rotate 90° from buttons, Ctrl + wheel, pinch and drag, double click to zoom or go back, each file keeping its rotation and zoom; PDFs inline in `<object>` with a download fallback; «Descargar original»; «Pantalla completa» in a native modal `<dialog>` that receives the same node, so zoom and rotation persist and Esc returns focus to the button; that Esc stops at the dialog and never reaches the page's own Esc handlers. On phones a vertical swipe scrolls the sheet while the photo is at the whole-file scale (`touch-action: pan-y`); zoomed in, panned or fitted to the width the photo takes every gesture. A viewer that leaves the page releases its ResizeObserver and its full-screen `<dialog>`. Keys only with focus inside (← → + − 0 W R, Shift + arrows). Files load once the viewer is shown, neighbours preload when idle, and only `transform` changes. Without JS the first file shows and every file has a link. `el.ryrViewer.go(i)`, `Ryr.instance(el, 'viewer')` and the `ryr-viewer-change` event (`{ index, name }`). Two viewers on one page stay independent.
- `Ryr\Ui\Support\ViewerFiles`: normalises the viewer files (type from the extension, defaults, only `http(s)` URLs with a host or relative URLs kept: a colon in the first path segment (`javascript:1/alert(1)`, which `parse_url()` reads as a host and a port) or a leading `//`, `/\` or `\` (another host) leaves the entry out, control characters rejected, plain spaces percent-encoded). `resources/js/viewer-math.js`: the fit, zoom, pan and rotation geometry, with node tests.
- Icons `zoom-in`, `zoom-out`, `fit`, `fit-width`, `expand`, `collapse` and `download` from the gallery.

### Fixed
- `<x-ryr::button loading="…">`: the loading text is set as text; it was written with `innerHTML`, which parsed the attribute Blade had escaped as markup again. The back/forward cache restores the original child nodes.

### Known gaps
- Not verified on a real touch device: a vertical swipe scrolling the sheet over the viewer photo, and a two-finger pinch under `touch-action: pan-y`.
- Not tested in Safari, Firefox or Android Chrome (which shows no inline PDF, so the download fallback appears), nor with real screen readers (NVDA, VoiceOver).
- Not exercised in a real Livewire app (`wire:poll`, morphs); Gestor de Cartera has no Livewire.
- Contrast of the new pieces through the real glass is covered by the gallery's sixth measurement round, not re-measured on the package.

## [2.0.0-beta.1]

First beta of the `marca-ryr` 2.0 package: look B «Líquido» with the frame, from the gallery approved on 2026-12-04.

### Added
- Tokens: DTCG 2025.10 source in `tokens/` (primitive, semantic and component tiers; brands segurex, derivados and neutral; light and dark), built with Style Dictionary 5.8 into `--ryr-*` custom properties scoped by `data-brand` and `data-theme` (OS theme without `data-theme`), `dist/tokens.json` and the Tailwind 4 bridge `dist/tailwind-theme.css`.
- Build-time contrast test (`npm test`): text pairs ≥ 4.5:1 and non-text pairs ≥ 3:1 on solid surfaces for the six combinations.
- `dist/ryr.css`: canvas and veil, shell, top bar, phone tab bar, frame and backing, floating controls, SVG lens, touch-point glow, touch profile, «Transparencia», no-blur, more-contrast, forced-colours, reduced-motion and print fallbacks, and the components below.
- `dist/ryr.js`: `Ryr.createAll` module runtime (DOMContentLoaded, `livewire:navigated`, Livewire morphs), lens detection, touch glow, segmented indicator and arrow keys, chips, toasts with undo (`Ryr.toast`, `ryr-toast` event, session flash), dialogs, error summary focus, submit loading state, table card labels, «Transparencia» switch, uploads with photo reduction and event hooks.
- Laravel: auto-discovered `RyrUiServiceProvider`, `x-ryr::` anonymous components, `@ryrStyles`, `@ryrScripts`, `@ryrHtmlAttributes`, the hashed immutable asset route `/ryr-ui/{file}` with CSP nonce support, and `config/ryr-ui.php`.
- Components: shell, panel, backing, page-header, button, input, select, textarea, checkbox, switch, transparency-toggle, field, label, error, segmented (+ option), chip, status, alert, toast, dialog, error-summary, table (+ column, row, cell), pagination, empty, upload, icon.
- Tests: PHPUnit and Testbench for the provider, directives, asset route and every component; Playwright + axe smoke over a kitchen sink in 3 brands × 2 themes × 375/1280 px.
- Docs: README, `docs/migracion-x-ui.md` for Gestor de Cartera.

### Changed
- Light `field-edge` from `rgb(23 25 28 / .42)` (gallery) to `/ .48`: the gallery value is 2.65:1 on the backing, under the 3:1 a field border needs; `.48` gives 3.14:1. Not yet re-measured through the glass.

### Known gaps
- The full 12-step colour scales are not generated; only the measured anchors exist.
- Not measured through the real filter yet: chips, the table screen, the components screen, focus, hover, disabled and field-error states, `field-edge`, the dark field focus ring (`accent-ink`), the touch profile, Safari and Firefox.
- `chevron-left` and `chevron-right` icons (pagination) are new and were not in the gallery.
