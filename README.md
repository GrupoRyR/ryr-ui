# ryr/ui

Shared UI package for the Laravel 13 apps of Grupo RYR (Segurex and SDC): Blade components, CSS and JS that implement the `marca-ryr` 2.0 standard (look B «Líquido» with the frame, approved on 2026-12-04). Every app installs it so all of them look and behave the same. It works with or without Livewire, and with Alpine.

Status: **2.1.4**. See [CHANGELOG.md](CHANGELOG.md) and «Not in the package yet» below.

## Install

```json
"repositories": [{ "type": "vcs", "url": "https://github.com/GrupoRyR/ryr-ui" }],
"require": { "ryr/ui": "^2.1" }
```

The repo is public (decided on 2026-12-10: it holds only components and brand styles), so Composer needs no token, `auth.json` or `COMPOSER_AUTH`. Never add secrets or client data to this repo.

The service provider is auto-discovered. Apps need no Node for the package: `dist/` is committed.

## Layout

```blade
<!DOCTYPE html>
<html lang="es" @ryrHtmlAttributes($empresa, $tema)>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $errors->any() ? 'Error: ' : '' }}{{ $titulo }}</title>
    @ryrStyles
</head>
<body>
    <x-ryr::shell :photo="asset('img/fondo-segurex-1-1280.webp')">
        <x-slot:topbar>…</x-slot:topbar>
        <x-slot:tabbar>…</x-slot:tabbar>
        {{ $slot }}
    </x-ryr::shell>
    @ryrScripts
</body>
</html>
```

### Directives

| Directive | Output |
|---|---|
| `@ryrStyles` | `<link rel="stylesheet" href="/ryr-ui/ryr.css?id=<hash>" data-navigate-track>` plus a tiny inline script that restores the «Transparencia» choice and the theme chosen with `theme-toggle` before the first paint |
| `@ryrScripts` | `<script src="/ryr-ui/ryr.js?id=<hash>" defer data-navigate-once>` |
| `@ryrFavicons('sgx-gastos')` | `<link rel="icon" type="image/svg+xml" href="/ryr-ui/favicon-sgx-gastos.svg?id=<hash>">` and `<link rel="apple-touch-icon" sizes="180x180" href="/ryr-ui/favicon-sgx-gastos-180.png?id=<hash>">`. Only apps whose icon ships in the package (today `sgx-gastos`); any other name throws |
| `@ryrHtmlAttributes($brand, $theme)` | `data-brand="segurex\|derivados\|neutral" data-theme="light\|dark" data-ryr-ui="2.1.4"` |

- CSP: both tags take a nonce: `@ryrStyles(['nonce' => $nonce])`. Without it they use `Vite::cspNonce()` when the app set one.
- `$brand` accepts `segurex`, `derivados`, `neutral` (aliases `sgx`, `sdc`, `one`); anything else is `neutral`. Without `$theme` the page follows the operating system (`prefers-color-scheme`).
- `data-brand` and `data-theme` work on any element, so a section can carry its own theme. One company per screen.

### Asset route

`GET /ryr-ui/{file}?id={hash}` serves only the files listed in `dist/manifest.json` (`ryr.css`, `ryr.js`, `tokens.json`, `tailwind-theme.css` and the app tab icons `favicon-sgx-gastos.svg`, `favicon-sgx-gastos-180.png`), byte for byte, with `Cache-Control: public, max-age=31536000, immutable` when the id is the current hash (a stale or missing id is revalidated), the right content type, an `ETag` and no session. SVG files also get `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'`. It works the same on Coolify and on cPanel. Publish `config/ryr-ui.php` (`php artisan vendor:publish --tag=ryr-ui-config`) to change the prefix, the middleware or put a CDN origin in front (`RYR_UI_ASSET_URL`).

## Tailwind 4 bridge (optional)

Apps that keep Tailwind can map its utilities to the package variables instead of their own colours:

```css
@import "tailwindcss";
@import "../../vendor/ryr/ui/dist/tailwind-theme.css";
```

Then `bg-ryr-backing`, `text-ryr-ink-2`, `border-ryr-border`, `rounded-ryr-m`, `shadow-ryr-float`… read the live `--ryr-*` variables, so they follow `data-brand` and `data-theme`. The CSS itself still comes from `@ryrStyles`.

## Components

All are anonymous Blade components under `x-ryr::`. Props follow Flux: `variant`, `size` (`s|m|l`), `icon`, `icon:trailing`, `loading`, `disabled`, `label`, `hint`, `error`. Components have padding, never outer margins. Errors are read from `$errors` by field name (`clientes[0][email]` → `clientes.0.email`, id `clientes-0-email`).

| Component | Example |
|---|---|
| `shell` | `<x-ryr::shell photo="…"><x-slot:topbar>…</x-slot:topbar>…</x-ryr::shell>`: canvas + veil, lens, skip link, top bar, main, phone tab bar, toast region |
| `panel`, `backing` | `<x-ryr::panel>Texto</x-ryr::panel>` (frame + one backing); `<x-ryr::panel :backing="false"><x-ryr::backing>…</x-ryr::backing></x-ryr::panel>` |
| `page-header` | `<x-ryr::page-header title="Solicitudes" context="Tesorería" description="…"><x-slot:actions>…</x-slot:actions></x-ryr::page-header>` |
| `button` | `<x-ryr::button variant="primary" icon="plus" href="/nueva">Nueva solicitud</x-ryr::button>`, `<x-ryr::button icon="more" label="Más acciones" />`, `type="submit"` shows «Enviando…» by itself |
| `input` | `<x-ryr::input name="monto" label="Monto en pesos" hint="…" inputmode="numeric" />` (text, email, number, date, search, tel, url, password…) |
| `money-input` | `<x-ryr::money-input name="valor" label="Valor prometido" hint="Saldo abierto: $ 7.599.750." :max="$saldo" />`, `:decimals="2" :value="1215500.5"`: pesos with thousands dots, plain number in a hidden input, `max` warns without blocking |
| `select` | `<x-ryr::select name="cc" label="Centro de costo" placeholder="Elige uno" :options="$centros" />` |
| `textarea` | `<x-ryr::textarea name="obs" label="Observaciones" hint="Opcional" />` |
| `checkbox` | `<x-ryr::checkbox name="clientes[]" :value="$c->id" :label="$c->nombre" />` |
| `switch` | `<x-ryr::switch name="teams" label="Avisarme por Teams" :checked="true" />` (`role="switch"`) |
| `transparency-toggle` | `<x-ryr::transparency-toggle />`: the app's «Transparencia» switch, saved per browser |
| `field`, `label`, `error` | long form: `<x-ryr::field><x-ryr::label for="email">Correo</x-ryr::label><x-ryr::input name="email" aria-describedby="email-error" /><x-ryr::error name="email" /></x-ryr::field>` |
| `segmented` | `<x-ryr::segmented label="Periodo" name="periodo" selected="semana"><x-ryr::segmented.option value="semana">Semana</x-ryr::segmented.option></x-ryr::segmented>`; `mode="nav"` with `href` options for navigation; `:glass="false"` inside the top bar or tab bar |
| `chip` | `<x-ryr::chip :pressed="true" value="pagadas">Pagadas</x-ryr::chip>` or a link with `href` and `:current` |
| `status` | `<x-ryr::status variant="paid">Pagada</x-ryr::status>`: pending, scheduled, paid, returned, ok, warn, crit, info (icon + word) |
| `alert` | `<x-ryr::alert variant="crit" title="El banco rechazó el archivo.">…</x-ryr::alert>` |
| `toast` | `<x-ryr::toast />` (already in the shell); flash `->with('ryr-toast', 'Guardado')`; JS `Ryr.toast({ message, variant, undo })`; Livewire `$this->dispatch('ryr-toast', message: 'Guardado')` |
| `dialog` | `<x-ryr::dialog id="anular" title="¿Anular el pago?">…<x-slot:footer>…</x-slot:footer></x-ryr::dialog>`, opened by `data-ryr-open="anular"`, closed by `data-ryr-close`, Esc or the backdrop |
| `error-summary` | `<x-ryr::error-summary />` at the top of the form (GOV.UK): lists every error with a link to its field and takes focus |
| `table` | `<x-ryr::table caption="…"><x-slot:head><x-ryr::table.column>…</x-slot:head><x-ryr::table.row><x-ryr::table.cell>…</x-ryr::table.row></x-ryr::table>`: sticky header, `density`, cards under 600 px of its own width |
| `pagination` | `<x-ryr::pagination :paginator="$clientes" />` (paginate, simplePaginate, cursorPaginate; keeps the query string) |
| `empty` | `<x-ryr::empty title="…" description="…"><x-ryr::button …/></x-ryr::empty>` |
| `upload` | `<x-ryr::upload name="soportes[]" label="Soporte" />` (see below) |
| `bulk-progress` | `<x-ryr::bulk-progress :run="$envio" :per-minute="25" poll="{{ route('cobro.envios.estado', $envio) }}" retry="{{ route('cobro.envios.reintentar', $envio) }}" />` (see below) |
| `viewer` | `<x-ryr::viewer :files="$soporte->archivos" label="Archivos del soporte #1041" summary="Ferretería El Ejemplo S.A.S. · $ 7.599.750 · pagado el 4 dic 2026" />` (see below) |
| `theme-toggle` | `<x-ryr::theme-toggle />` in the top bar; `action="{{ route('perfil.tema') }}"` also saves it per user (see below) |
| `menu` | `<x-ryr::button icon="user" label="Cuenta" popovertarget="cuenta" />` + `<x-ryr::menu id="cuenta" label="Cuenta"><x-ryr::menu.item href="/perfil" icon="user">Mi perfil</x-ryr::menu.item></x-ryr::menu>` (see below) |
| `timeline` | `<x-ryr::timeline label="Historial de AP-1042" :rounds="$item->timeline()" />` (see below) |
| `sheet` | `<x-ryr::sheet id="item" :title="$item?->code" deep-link="item" :open="$item !== null">…<x-slot:footer>…</x-slot:footer></x-ryr::sheet>` (see below) |
| `company-switch` | `<x-ryr::company-switch :companies="$empresas" />` in the top bar (see below) |
| `icon` | `<x-ryr::icon name="check" />`; names in `src/Support/Icons.php` |

### Forms and errors

Validation is the server's. On error, the page prints `<x-ryr::error-summary />` above the fields, prefixes the `<title>` with «Error: » (`{{ $errors->any() ? 'Error: ' : '' }}`), and each field shows its own message with `aria-invalid` and `aria-describedby`.

### Upload

The `<input type="file">` sits inside its label, so keyboard and no-JS work. With JS: drag and drop, a list with thumbnails, photos reduced in the browser to JPEG 0.8 with the longest side 1600 px, and the GOV.UK error messages. The package has no network code:

- `mode="form"` (default): the reduced files go back into the input and travel with the form.
- `mode="events"`: each ready file fires `ryr-upload-file` (`event.detail = { id, file, original, upload }`); the app uploads it (Livewire `$wire.upload('soportes', file, …)`, a presigned R2 URL…) and reports `upload.progress(id, percent)`, `upload.done(id)` or `upload.fail(id, message)`. `ryr-upload-remove` and `ryr-upload-retry` tell the app what the person did. `Ryr.upload(el).errors()` lists what the error summary should say.

Validate again on the server: `'soportes.*' => 'file|mimes:jpg,jpeg,png,pdf|max:10240'`.

### Bulk progress

`<x-ryr::bulk-progress>` shows one bulk mail run: seven counters (icon + word), a neutral bar of the mails processed (excluded clients and clients without e-mail stay out of it), «a N por minuto» without a time estimate, and the failed and bounced mails with their reason. The server render is complete from the run, so a reload or a second person sees the same view.

- `run` (array, `Arrayable` or object, snake_case keys): `title`, `status` (`scheduled`, `sending`, `finished`), `started_at` (the planned start while scheduled), `finished_at`, `started_by`, `retries` (raise it on every retry so the view can say so), `counts` (`pending`, `sending`, `sent`, `bounced`, `failed`, `no_email`, `excluded`) and `failures` (`client`, `email`, `reason`, `kind`: `failed` or `bounced`). Times print in the app timezone as «5:00 p. m.».
- `poll` (optional): a GET route that returns the same shape, `response()->json(\Ryr\Ui\Support\BulkRun::from($envio))`. The script reads it every `interval` seconds (default 5) while the run is open and the view is on screen, backs off on errors and stops when the run finishes. Livewire apps leave `poll` out and put `wire:poll.5s.visible` on their own wrapper; the morph re-syncs the view without saying a milestone twice.
- `retry` (optional): a POST route that queues the failed mails again (never the bounced ones). The form carries `@csrf`, shows only while there are failed mails and works without JS.
- A polite live region says milestones only: start, 25, 50 and 75 %, first failure, retry and end. A hidden view says nothing.
- JS: `Ryr.instance(el, 'bulk-progress').update(run)` pushes a state; every change fires `ryr-bulk-progress-change` (`event.detail = { run, milestone }`).

### Viewer

`<x-ryr::viewer>` shows the files of one payment support: photos and PDFs. It goes in the app's side panel or sheet; comparing two supports side by side is the panel's layout (two viewers), not a viewer feature.

- `files`: a list (array, `Collection`, models or objects) of `url`, `name`, `type` (`image` or `pdf`; inferred from the extension when absent), `label` (the accessible name: the photo's `alt`, the PDF's `aria-label`) and `download` (the URL of «Descargar original»; defaults to `url`). Only `http(s)` URLs with a host and relative URLs are kept; a scheme-like first segment (`javascript:…`) or a protocol-relative `//host` leaves the entry out. `label` names the viewer, `summary` is the subtitle in full screen, `:fullscreen="false"` removes «Pantalla completa», `id` is optional (unique by default).
- Photos: zoom in and out, «Ver completo», fit to width and rotate 90°, with the buttons, Ctrl + wheel, a pinch or a drag; double click zooms in or back to the whole photo. Each file keeps its rotation and zoom. PDFs show inline with the browser's own viewer (`<object>`, with its pages and zoom); where the browser cannot (Chrome for Android), the fallback offers the download.
- Keys act only with focus inside the viewer: ← → files, + − zoom, 0 whole file, W width, R rotate, Shift + arrows pan. A file change is announced politely.
- Full screen is a native modal `<dialog>` (focus stays inside, Esc closes and focus returns to the button). The same viewer node moves into it and back, so zoom and rotation persist. On a phone it opens over the sheet. Closing the side panel stays the app's job.
- Loading: a file loads only once the viewer is shown (a closed panel loads nothing), the neighbours preload when the browser is idle, photos decode asynchronously, and zoom, rotation and pan change only `transform`. Without JS the first file shows and every file has a link.
- JS: `el.ryrViewer.go(i)` or `Ryr.instance(el, 'viewer').go(i)`; every file shown fires `ryr-viewer-change` (`event.detail = { index, name }`).
- URLs: sign them when the panel opens, never in the list: `Storage::disk('r2')->temporaryUrl($path, now()->addMinutes(5), ['ResponseContentDisposition' => 'inline'])` for `url`, and `attachment` for `download`.
- CSP: allow the storage host (the R2 bucket endpoint or its custom domain) in `img-src` for photos and in `object-src` for PDFs, plus `frame-src`, which Chromium's built-in PDF viewer needs. With `object-src 'none'` a PDF shows only its download link.

### Theme toggle

`<x-ryr::theme-toggle />` is the sun / moon button of the top bar. Its icon and label say what a click does («Cambiar a modo oscuro» / «Cambiar a modo claro»). The choice is saved in the browser (`ryr:tema`; the 1.9 key `g-theme` is read too) and `@ryrStyles` restores it before the first paint, so the page never flashes the other theme. Without a choice the page follows the operating system; without JS the button stays hidden.

- Per user: `action="{{ route('perfil.tema') }}"` also POSTs `theme=light|dark` with the CSRF token (`X-CSRF-TOKEN`). The app saves it and prints it with `@ryrHtmlAttributes($brand, $user->theme)`: a theme the server prints wins over the browser's. A failed save shows a warning toast and keeps the browser's choice.
- JS: `Ryr.theme.get()`, `Ryr.theme.set('dark')`; every change fires `ryr-theme-change` (`event.detail = { theme }`) on `<html>`.

### Menu

`<x-ryr::menu>` is a native popover (`popover="auto"`) with a frame and one backing. Any button with `popovertarget="<id>"` opens it; Esc and a click outside close it and focus returns to that button, without JS. It is a labelled group of links and buttons in the Tab order, not an ARIA menu (no arrow keys), so its button needs no `aria-haspopup`.

- Items: `<x-ryr::menu.item href="…" icon="…">` (a link; `:current="true"`), or a button (`type="submit"` inside a form, for «Cerrar sesión»); `variant="danger"`; `data-keep-open` keeps the menu open after a click. `<x-ryr::menu.heading>` and `<x-ryr::menu.separator />` organise it; any other content (checkboxes, a switch) goes in the slot.
- `placement="end"` (default, right edges aligned under its button), `"start"`, or `"up"` (above the button: the phone tab bar's «Más»). With JS it opens next to its button, flips above when there is no room below and follows the page while it scrolls; without JS it opens under the top bar on the right.
- Fixed in 2.2.0 for any app markup: a `[popover]` that also carries `.ryr-ctrl` or `.ryr-panel` stays `position: fixed` and hidden while closed (`.ryr-ctrl { position: relative }` and `.ryr-panel { display: grid }` used to win).

### Timeline

`<x-ryr::timeline>` shows what happened to an item, in order, inside its detail: an ordered list of rounds (oldest first), each a native `<details>` with an ordered list of events (oldest first). No JS.

- `:rounds`: a list of rounds, each a list of events or `['result' => …, 'events' => […]]`. Events are arrays, `Arrayable` or objects with snake_case keys: `at` (Carbon, `DateTimeInterface` or ISO string), `person`, `on_behalf_of` («en reemplazo de …»), `action`, `status`, `status_label`, `reason` (the app requires it for `returned` and `rejected`), `note`, `rule`, `rule_version`. The shortcut opens the newest round and writes «4 eventos · 2–3 dic» in each summary.
- `status`: `received`, `resubmitted`, `step`, `approved`, `returned`, `rejected`, `withdrawn`, `delivered`, `retrying`, `failed` (word, icon and tone of `<x-ryr::status>`). A round's result is its last decisive event (`approved`, `returned`, `rejected`, `withdrawn`), or «En curso».
- Times print in Bogotá time («11 dic 2026, 3:42 p. m.», `<time datetime>` with `-05:00`) whatever the device says; `timezone="…"` changes it.
- Composed form: `<x-ryr::timeline.round :number="1" result="returned" meta="…" :open="false">` with `<x-ryr::timeline.event …>` inside.
- Livewire 4: each `<details>` carries `wire:ignore.self`, so a morph updates the events without closing the round the person opened.

### Sheet

`<x-ryr::sheet>` opens an item's detail without leaving the list: a 600 px panel from the right on desktop (`width="720"` changes it), a bottom sheet up to 92 % high on phones (`tall`: always that height). Header with the title and «Cerrar», free content, and a `footer` slot that sticks to the bottom for the decision buttons.

- Native `<dialog>`: Esc and «Cerrar» close it, a tap outside closes the modal one, focus moves to the title and returns to what opened it. `modal="always"` (default: focus stays inside) or `"auto"` (non-modal on desktop: the list stays usable). Phones are always modal.
- Open it from a row: `<a href="?item=AP-1042" data-ryr-open="item" data-ryr-item="AP-1042">` (Ctrl + click still opens a new tab), or `el.ryrSheet.open('AP-1042', opener)`. A `<x-ryr::dialog>` (the reason to return) can open on top; Esc closes it first.
- `deep-link="item"`: the open item lives in the address (`?item=AP-1042`, written with `replaceState`, so Back leaves the page) and leaves it on close. The server renders the sheet open when `?item=` comes (`:open`); without JS «Cerrar» is a link to `close-url`. `?item=` without an open sheet fires `ryr-sheet-missing` (`{ id }`, cancelable) and the address is cleaned.
- Events: `ryr-sheet-open` (`{ id }`), `ryr-sheet-close` (cancelable: `preventDefault()` keeps focus where the app put it, for example on the row that took the closed one's place).
- Livewire 4: the `<dialog>` carries `wire:ignore.self`, so a morph keeps it open while its content updates. Keep the item in the URL with `#[Url(as: 'item', history: false)] public ?string $item = null;` and set it from `ryr-sheet-open` / `ryr-sheet-close`.

### Company switch

`<x-ryr::company-switch :companies="…" />` goes in the top bar, only for people with 2 or more companies (with fewer options it renders nothing). Each company: `brand` (`segurex`, `derivados`, `neutral`; aliases `sgx`, `sdc`, `all`), `name` (defaults Segurex, SDC, Todas), `action` (the POST URL that switches the session) and `active`. Each option is a form that POSTs with the CSRF token and reloads the session, never a colour change in the browser only.

- The active option is the selected pill in the page's brand: print `data-brand` of the active company with `@ryrHtmlAttributes`; «Todas» is `neutral`.
- Each option shows its mark on a small white disc and the name; «Todas» has no company mark, a neutral layers glyph instead. Phones show the marks only; the name stays the accessible name. Up to 3 options.

### JavaScript

`dist/ryr.js` is vanilla. Each interactive component carries `data-module="ryr-<name>"`; `Ryr.createAll(scope)` starts the ones not started yet (idempotent). It runs on `DOMContentLoaded`, on `livewire:navigated` and after Livewire morphs when Livewire is present. Alpine apps call `Ryr.createAll($el)` after they insert markup. `Ryr.onError = (error, element, name) => …` replaces the console report.

Glass behaviour lives here too: the SVG lens is switched on only on desktop Chromium (`lente-ok` on `<html>`), the touch-point glow is one opacity pulse, and the «Transparencia» switch sets `data-transparencia="reducida"`. Reduced motion (`prefers-reduced-motion` or `data-motion="reducido"`), `prefers-reduced-transparency`, `prefers-contrast: more` and `forced-colors` are handled in CSS.

## Tokens

The source is `tokens/` (DTCG 2025.10 JSON, three tiers: primitive → semantic → component; brands `segurex`, `derivados`, `neutral`; themes light and dark; resolution order in `tokens/ryr.resolver.json`). Style Dictionary 5 builds them into the `--ryr-*` custom properties at the top of `dist/ryr.css`, `dist/tokens.json` and `dist/tailwind-theme.css`. Apps never hard-code a brand colour: they use the variables.

## Developing the package

Node is used only in this repo.

```bash
npm install
npm run build        # tokens + dist/ryr.css + dist/ryr.js + dist/manifest.json (fails over 50 KB / 30 KB gzip)
npm test             # contrast test: every text pair >= 4.5:1, non-text >= 3:1 on solid surfaces
composer install
composer test        # PHPUnit + Testbench: provider, directives, asset route, every component
composer kitchen-sink   # renders tests/browser/kitchen-sink.html from the components
npm run test:browser # Playwright + axe: 3 brands x 2 themes x 375/1280 px, no horizontal scroll
```

The browser test uses the installed Microsoft Edge (`channel: msedge`); set `RYR_BROWSER_CHANNEL=chrome` (or empty after `npx playwright install chromium`) to change it. Screenshots go to `tests/browser/output/` (git-ignored).

### Contrast through the glass (manual, before every release that touches a colour)

The build test checks token pairs on solid colours. Text over the real frame, controls and photos must also be measured through the filter, as `marca-ryr` `verificacion.md` §2 says: serve the kitchen sink over http with a real background photo, lens on, fine pointer; hide only the text; screenshot each surface; compute the WCAG ratio per pixel and keep the worst one (text ≥ 4.5:1, icons and edges ≥ 3:1) for 3 brands × 2 themes × 1280 and 375 px. Write the before/after ratio next to any variable you change.

## Versioning

Semantic versioning, starting at 2.0.0 to match `marca-ryr` 2.0. The version lives in `src/AssetManager.php` (`VERSION`), `package.json` and the git tag; a test keeps the first two and `dist/manifest.json` equal.

- **Patch**: fixes that change no markup or API.
- **Minor**: new components or new optional props.
- **Major**: a change that needs edits in the apps.

Each app pins `^2.x` and commits its `composer.lock`. A new version reaches an app through a pull request in that app, never all apps at once.

## Rules that keep the apps identical

- Apps do not publish or copy the package views or CSS (`resources/views/vendor/ryr` must not exist). They change them here, through a pull request.
- Apps do not hard-code brand colours; they use the CSS variables.
- The package version is printed on `<html data-ryr-ui="x.y.z">`, so drift is visible.

## Not in the package yet

Sign-in with the background carousel and the footer strip (2.3.0), the theme-color helper (2.3.0), a company switch for 4 or more companies, the page for third parties, mail components, the bulk action bar, the command palette, Lighthouse CI, Playwright screenshot baselines per component, the full 12-step colour scales, and the through-glass contrast measurement of the components the gallery did not measure (see CHANGELOG).

## A component an app needs and the package does not have

See [CONTRIBUTING.md](CONTRIBUTING.md). Migrating Gestor de Cartera from its `x-ui.*` components: [docs/migracion-x-ui.md](docs/migracion-x-ui.md).

Where the standard comes from, and which recommendations of the 2026-12-04 front-end research are already in the code: [docs/fundamentos.md](docs/fundamentos.md). The full research and the approved gallery are in [docs/investigacion/2026-12-04-front-end/](docs/investigacion/2026-12-04-front-end/).
