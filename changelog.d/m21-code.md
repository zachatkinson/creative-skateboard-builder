### Changed

- `--cbuild-bar-size` and `--cbuild-stage-size` are registered with `@property` as lengths that do not inherit, so the script's write after a press restyles the page's root alone, not every element under it: the frame after a deck's first pick restyled 257 elements in 25 ms on a phone with its CPU slowed four times, and now restyles two, the root and the graphic editor, in about 1 ms. A theme that read either below the page's root reads it on `:root` now; under it each is `0px`. The graphic editor is given both where its room reads them (#338, D-3173, D-3221).
- A print file whose graphic is not turned asks GD for the memory it holds to draw it straight onto the sheet, 267 MB at 300 DPI and 788 MB at 600 DPI for a 30-megapixel photo on an 8.5 by 32.5 in deck, where it asked 693 MB and 1,998 MB (D-3177, D-3224).
- The graphics' purge reads a page's orders once, and says which have ended from that read, where it asked WooCommerce for them twice (the 1.10.0 audit's PERF-7, D-3227).
- A build's state reads its slots' kept parts in one query, not one a slot: the state route asks 38 queries cold and 14 warm where it asked 44 and 20 (the 1.10.0 audit's PERF-6, D-3228).

### Security

- The development build's css-what, which svgo reads through `@wordpress/scripts`, is pinned to 8.1 by an npm override (Dependabot alert 17). Nothing the plugin ships carries it (D-3174, D-3220).

### Fixed

- The graphic editor's drag and drop, where its code fails to load mid-drag, is lost as a press is, with no error left unhandled in the page (the 1.10.0 audit's ALL-H-3, #328).
- An admin table's row action finds the form's field by its name, not by a selector built from it, so a name with quotes or brackets in it no longer stops the action (the 1.10.0 audit's ALL-I-12, #328).
- A link to a part's stock on a product screen with no Inventory panel leaves the screen as it is, where it stopped the page's script (the 1.10.0 audit's ALL-I-13, #328).
- The import screen prints each ID once: the export card's nonce and button no longer repeat the file form's `_wpnonce` and `submit` (the 1.10.0 audit's ALL-I-6, #328).
- My builds draws a row without its graphic's line where a request begun on 1.9.0 gives it none, where it warned of a missing key during an update (the 1.10.0 audit's ALL-I-9, #328).
