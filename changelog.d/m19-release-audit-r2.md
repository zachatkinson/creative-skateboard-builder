### Added

- `--cbuild-accent-own`, the accent the builder works out where a theme sets no `--cbuild-accent` (D-2429).

### Changed

- The builder no longer sets `--cbuild-accent` on its own element, so a theme's accent reaches the primary button too. A theme rule that reads `var(--cbuild-accent)` with no fallback now gets the theme's own value or nothing; read `var(--cbuild-accent, var(--cbuild-accent-own))` for the builder's accent (D-2429).

- `schema/state.json` describes every field of the view the builder's templates bind and its script reads, and the script's types are made from it, so a renamed field fails a test rather than the builder going quiet (COH-C-1, D-2350).
- The 3D view's view and trick buttons come with the state's view, as `view.three.buttons`, each with its words, which the Build tab's switches share: a trick the plugin adds is drawn with no change to the template (COH-D-1, D-2351).
- The carts', a kit's page's and an order's screens' rules are stylesheets under the same checks as the rest, and an order's board places its layers by the builder's own rule (COH-D-10, D-2368, D-2369).

### Deprecated

- `Order\OrderBoard::STYLES`, which 1.9.0 no longer reads; the board's rules are the stylesheets `Support\Sheets::BOARD_LAYER` and `ORDER_BOARD` name. It goes in 1.10.0 (D-2368).

### Fixed

- In a right-to-left language the maker's chart form without a script kept its figures' gap on the right (COH-D-26, D-2353).
- A theme's `--cbuild-dim`, `--cbuild-control` and `--cbuild-focus-ring` now reach a sold-out part's photo, a radio that can't be picked, a smart swap's link and Undo, and a chosen card in focus, which keeps its 2px line under the ring (COH-D-6, COH-D-7, D-2352).
- In the admin's lists, a column shown by two others is emptied once either stops holding, as the modal hides it, rather than kept by the first alone (COH-C-6, D-2358).
- The 3D view no longer falls to the flat board when a part's texture is ready before its loader returns, as at the grip step on the demo (D-2364).
- In forced colours a pressed filter is drawn with the thick border a chosen card has, and without the script a theme's taller stage or bar no longer covers the control in focus on a phone (COH-D-5, COH-D-8, D-2355).
- A field the server refused on the import, the settings and Spec tables is marked by a thick red border, as on the Build tab (COH-D-23, D-2365).
