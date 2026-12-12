### Changed

- `view.graphic` and `view.proof` in the state route's answer are the builder's own, not for other plugins, and may change in any release; docs/HOOKS.md says so on each (D-2883).
- The nightly canary comments on issue #95 when a run stops before its tests, saying which step stopped and the pins it ran, once a day (D-2881).
- The duplication check reads the tests and the tools too, against a list of their own that only shrinks; the size ceilings stay on shipped code (D-2882).
- The SQL gate counts `$wpdb->options` among WordPress's tables, with the migrations' repository as its one allowed place (D-2880).
- The API snapshot reads `pack_on_size` and the layer image's codes among the spec import's (D-2887).

### Fixed

- The Graphic refused email's description in WooCommerce > Settings > Emails no longer says the deck is refunded in every case (D-2888).
- French says "montage" for a saved build's graphic and "PPP" on the settings card, as everywhere else (D-2888).
- The documents follow 1.10.0 as built: docs/HOOKS.md's settings shape, name key, Site Health tests and checkout refusal; docs/PRIVACY.md's cart key, review fields and print settings; docs/A11Y.md's keys and 1.10.0 additions; readme.txt's 1.10.0 lines; and docs/PICTURE.md's section on the shopper's graphic (D-2885, D-2889).
