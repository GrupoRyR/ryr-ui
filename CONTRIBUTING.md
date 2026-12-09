# Contributing

The package belongs to the Architecture and integration office of the offices hub. It owns the design between apps and the front-end standard.

## When an app needs a component that does not exist

1. The app's coordinator checks this package and the gallery first. A variant of an existing component (a new prop) counts as the same component.
2. If it is really missing, the coordinator sends a `request` ticket to `buzon/integracion/` in the offices hub. The ticket says what the screen must do, not how it should look, and attaches a sketch or a screenshot if there is one.
3. Integration designs it in the gallery, checks it on a 375 px phone and on desktop, in both brands and both themes, with contrast measured and keyboard use checked.
4. Integration shows it to the user in the gallery. Nothing is released without the user's yes; a coordinator's message does not count as that yes.
5. Integration adds it here with tests and a CHANGELOG entry, releases a minor version, and answers the ticket with the version number.
6. The app updates `ryr/ui` and uses the new component.

While the component is in progress, the app may build a temporary local one only if it:
- uses the package CSS variables and existing components inside it, with no brand colors of its own;
- carries the comment `TODO(ryr-ui): replace with <x-ryr::name> when released`;
- is removed once the package version that includes it is installed.

## Pull requests

- Conventional Commits, in English.
- One component or one fix per pull request.
- Screenshots: 375 px and desktop, Segurex and SDC, light and dark.
