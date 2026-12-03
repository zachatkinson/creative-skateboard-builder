### Changed

- The carts' showing of a build is split by job: its assets, the Store API's fields, the classic cart's filters, a line's item data and the Edit build link (the 1.6.0 audit's S4-4, D-1217).
- `ShowHooks::SPACE` is removed; the name is `CartLineExtension::SPACE`. `ShowHooks::HANDLE` stays as a delegate to `CartAssets::HANDLE`, which the plugin uses, until 1.8.0 (S4-14, D-1217, D-1610).

### Fixed

- What a part is part of, and a kit's assembly with its Edit build link, are each one pattern a translator can order (the 1.6.0 audit's S4-15, D-1217).
