### Added

- The kit's Build tab has one box in its Layout card, **Use the shop's defaults**, that puts every feature of the kit on the shop's defaults in one save, in place of choosing Shop default on each of twelve lists. A kit set up before 1.10.0 kept its own features on purpose, so no builder changed on the update (D-2495); this is the one step that moves it (Cowork's 1.10.0 review, #347, D-3270).

### Changed

- The Kit features card says which kits its defaults reach, and that a kit set up before them keeps its own and is listed under the cards; that list says how to put a kit on them (#347, D-3270).

### Fixed

- A second file chosen while one uploads is refused in plain words, "One image is uploading. Choose another once it is placed.", where it went unsent and unsaid; the first is placed as before (Cowork's 1.10.0 review, #350, D-3271).
- A file over the shop's size limit is refused in the editor before it is sent, in the server's own words, where it was sent whole and then refused; the server still checks it. The state route's private `view.graphic` gains `busy`, `most` and `over` for it (Cowork's 1.10.0 review, #354, D-3272).
- An order's emails carry the shopper's graphic as a PNG or JPEG, the graphic's own type, where its display copy is WebP, which Outlook for Windows desktop doesn't show. The email's copy is made as the mail is sent, no more than 600 px on its longest side, and kept nowhere (#336, D-3273).
- The "Reasons to refuse a graphic" setting lists the plugin's three reasons an empty field keeps, in quotation marks to copy, and shows them in the empty field, one a line; a reason typed there takes the place of all three, and its note now says so (Cowork's 1.10.0 review, #353, D-3274).
- On Storefront the graphic editor is laid out as on every other theme, a grid with its gap, where the theme's reset of `section` made it a block; the room kept for it from a deck's press was 14 px taller than the editor the answer drew, so the theme's footer rose under the screen as the answer came (walk3, #335, D-3275).
- The visual snapshots wait for every font face the page asks for once it is laid out at its full height, where a face first asked for then could be missing from the shot (#317, D-3277).
- Eleven integration tests from the 1.10.0 audit's minors check what they name, leave nothing behind and put the language switcher back, through one helper (#329, D-3278).
