### Added

- WooCommerce > Settings > Builder has a Kit features card: the shop's default for twelve of each kit's switches, from Help me choose to Your own graphic. A kit's Build tab offers Shop default on each, naming what the shop's default is now, and a new kit follows every one. The defaults are `switch_defaults` in `cbuild_settings`, and a kit's own answers `shop_switches` in `_cbuild_settings`. Kits that set a feature of their own are listed under the form, each linked to its Build tab (D-2492, D-2541 to D-2544).
- The Builder block's sidebar names the kit it sells, with links to its features and to the shop's defaults (D-2545).
- A shopper's graphic is refused, and a print file isn't made, while the disk would have less free space than the shop keeps after it: Free space to keep, 500 MB unless the shop sets another, in Shoppers' own graphics. Site Health warns from twice that, and says so where the host gives no free space to read (`graphic_space_margin`, D-2493, D-2546 to D-2550).

### Changed

- Each kit set up before this release keeps every switch as it was, written as its own, so no builder changes on update. Your own graphic stays off on those kits, and is on for a new kit (D-2495, D-2542).

### Fixed

- On a phone, View in 3D no longer covers the corner of a deck's photo (#287, D-2540).
