# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- `<x-ryr::money-input>`: Colombian peso field for Gestor de Cartera (gallery «Campo de pesos», approved 2026-12-09). Thousands «.» while typing, decimal «,», `decimals` 0 to 2 (default 0, a typed comma is then ignored wherever it is typed; with decimals a second separator is refused), a server `value` with a longer fraction rounded half up to the field's decimals, pasted «1.215.500», «1215500» or Excel/SAP «1234567.50» read in their notation, caret kept after the same digit, «$» `prefix` outside the editable text. Without JS the visible input carries the `name`; with JS the plain number travels in a hidden input. A minus sign, typed, pasted or dropped, is refused with a message. `max` (and `max-message`, a formatted «7.599.750» read in its notation) shows a `warn` notice with icon next to the field that never blocks the submit; `data-max` may change at runtime; the observer and the `pageshow` listener are released once the field leaves the page. Errors follow `<x-ryr::input>`.
- `resources/js/money.js`: pure helpers `cleanMoney`, `formatTyped`, `formatClean`, `normalizePasted`, `pasteText` (with node tests) behind the `ryr-money-input` module.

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
