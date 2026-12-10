# ryr/ui

Shared UI package for the Laravel 13 + Livewire 4 apps of Grupo RYR (Segurex and SDC). Every app installs it so all of them look and behave the same.

Status: **scaffold**. The components, CSS and JS are extracted from the approved front-end gallery once the `marca-ryr` 2.0 standard is written.

## What it will contain

- `resources/views/components/`: anonymous Blade components, used as `<x-ryr::button>`, `<x-ryr::panel>`, `<x-ryr::upload>`...
- `dist/ryr.css` and `dist/ryr.js`: prebuilt, vanilla CSS and JS. No Node is needed in the apps.
- `@ryrStyles` and `@ryrScripts` directives that serve the assets from a versioned route with immutable caching, the same way Livewire serves its own JS. It works the same on Coolify and on cPanel.
- Brand variables as plain CSS custom properties for `segurex`, `derivados` and `neutral`, light and dark.

## Install (once the first release exists)

```json
"repositories": [{ "type": "vcs", "url": "https://github.com/GrupoRyR/ryr-ui" }],
"require": { "ryr/ui": "^2.0" }
```

Access to the private repo uses a read-only fine-grained token with "contents" access, kept outside the code: `COMPOSER_AUTH` on Coolify, a git-ignored `auth.json` on cPanel. Never commit it.

## Versioning

Semantic versioning, starting at 2.0.0 to match `marca-ryr` 2.0.

- **Patch**: fixes that change no markup or API.
- **Minor**: new components or new optional props.
- **Major**: a change that needs edits in the apps.

Each app pins `^2.x` and commits its `composer.lock`. A new version reaches an app through a pull request in that app, never all apps at once.

## Rules that keep the apps identical

- Apps do not publish or copy the package views or CSS. They change them here, through a pull request.
- Apps do not hard-code brand colors; they use the CSS variables.
- The package version is printed on `<html data-ryr-ui="x.y.z">`, so drift is visible.

## A component an app needs and the package does not have

See [CONTRIBUTING.md](CONTRIBUTING.md).
