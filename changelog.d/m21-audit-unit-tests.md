### Changed

- `schema/kit-presets.json` and `schema/kit-settings.json` read a slot's key by the pattern every other schema reads it by, so a key that ends in a line break is refused there too (the 1.11.0 release audit's ALL-K3-2).

### Fixed

- On the Catalogue check, a broken preset's row with no part to name says "The kit's presets", where its link leads, not "The kit's slots" (the 1.11.0 release audit's ALL-K2-2).
- The print bleed's unit on the settings screen is the inch sign every measure's field shows, translated in its context (the 1.11.0 release audit's ALL-K3-3).
