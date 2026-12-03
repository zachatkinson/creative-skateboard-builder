### Changed

- The carts' showing of a build is split by job: its assets, the Store API's fields, the classic cart's filters, a line's item data and the Edit build link (the 1.6.0 audit's S4-4, D-1217).
- `ShowHooks::SPACE` and `ShowHooks::HANDLE` are removed; the names are `CartLineExtension::SPACE` and `CartAssets::HANDLE` (S4-14, D-1217).

### Fixed

- What a part is part of, and a kit's assembly with its Edit build link, are each one pattern a translator can order (the 1.6.0 audit's S4-15, D-1217).
