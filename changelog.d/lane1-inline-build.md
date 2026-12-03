### Changed

- What the plugin prints inline is built from TypeScript and CSS in `assets/src/inline/` (tools/inline-assets.cjs), so ESLint, tsc, Vitest, StrykerJS and Stylelint check it. The start button's script and rules come from there, as before on the page (the 1.6.0 audit's S3-10, L1-15).

### Added

- `--cbuild-start-words` and `--cbuild-start-ink` are listed in HOOKS.md: the start button's script has set them since 1.3.0, and its TypeScript is now under the API's scan.
