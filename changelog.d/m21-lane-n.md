### Changed

- A step's cards read their parts' meta in one query when none is cached, not one a part, on a site with no persistent object cache: a cold read of a step's cards asks 8 queries for four parts and for twenty-four, where it asked 11 and 31 (the 1.11.0 audit's ALL-L4-4, D-3500).
- `docs/HOOKS.md` and `docs/SETTINGS.md` say the shop's `graphic_lead_days`, in the arrival filter's `$context` and on the deck's order line as `_cbuild_graphic_lead_days`, is calendar days, where a kit's `lead_days` is business days (Cowork's check of 1.11.0, D-3502).

### Fixed

- A part's "Part of" line in the cart keeps the space before its slot inside the slot, so where the cart hides the slot it hides the space too, and a phone's order summary no longer wraps there and leaves the dot after the kit's name on a line of its own (Cowork's check of 1.11.0, D-3503).
