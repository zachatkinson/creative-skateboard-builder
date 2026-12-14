### Changed

- `schema/kit-presets.json` and `schema/kit-settings.json` read a slot's key by the pattern every other schema reads it by, so a key that ends in a line break is refused there too (the 1.11.0 release audit's ALL-K3-2).

### Fixed

- On the Catalogue check, a broken preset's row with no part to name says "The kit's presets", where its link leads, not "The kit's slots" (the 1.11.0 release audit's ALL-K2-2).
- The print bleed's unit on the settings screen is the inch sign every measure's field shows, translated in its context (the 1.11.0 release audit's ALL-K3-3).
- Every refusal on the spec import, the Part specs panel and Spec tables ends with what to do next (the 1.11.0 release audit's ALL-K3-5).
- A kit's, a layer image's and a chart's sentences no longer leave a gap where a value is missing (the 1.11.0 release audit's ALL-K3-6).
- A layer image refused for a reason with no sentence of its own says it was not saved (the 1.11.0 release audit's ALL-K3-7).
- The Catalogue check's sentences no longer leave a gap where a finding lacks a value (the 1.11.0 release audit's ALL-K2-8).
