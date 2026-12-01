### Fixed

- For developers: docs/HOOKS.md says to set `--cbuild-maple` on `.cbuild`, the builder's root, or above; it named `.cbuild-builder`, a class no element has. A unit test now fails on any class a selector in HOOKS.md or SETTINGS.md names that the plugin does not print (#205, D-1055).
