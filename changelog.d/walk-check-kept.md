### Changed

- **The Catalogue check keeps what it found.** The last run's findings stay on the page until the next run, with when it ran, so Fix and then Back, or a later visit, no longer shows an empty page. Once a product, a kit or a chart changes, the page says the findings may be out of date (D-790). Two options hold them, `cbuild_check_run` and `cbuild_check_fresh`.
- **Each Fix goes where the finding is put right.** A missing or disputed spec opens its own field, a part a preset names sold out opens its stock, a preset that no longer fits opens the kit's Presets card, and a slot with no parts opens the kit's Slots card. Findings name a slot by its label, as the kit's Slots card does (D-791).
