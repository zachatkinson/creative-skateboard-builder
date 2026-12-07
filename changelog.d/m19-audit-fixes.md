### Added

- Two settings that keep shoppers' uploads from filling the disk: `graphic_hourly`, how many graphics one address may upload in an hour (30), whatever its cookies, refused `cbuild_graphic_hourly` (429, with `Retry-After`); and `graphic_site_count`, how many graphics no order holds the site keeps (200), past which an upload that replaces none is refused `cbuild_graphic_site_full` (503). `cbuild_graphic_limits` gives and takes both as `hourly` and `site` (D-2220).

- A saved build keeps the shopper's own graphic placed on its deck, and opening it from My builds puts the graphic back. Where the shop no longer keeps the graphic, the build opens without it and says so once, in the state's new `view.graphic.gone` (D-2150).

### Changed

- `cbuild/v1/graphics` (`POST`) and the editor's plain form take an upload only for a kit whose Your own graphic switch is on: the upload names its `kit`, and one that names a kit with the switch off, or none, is answered 404 `cbuild_graphic_off` before a session is started for it (D-2220).
- A graphic's record keeps the order that holds it in its post's parent too, 0 where none does, so the site's count reads an indexed column (D-2220).

### Fixed

- A build is held out of the cart only while its editor shows a placed graphic: a switch to a deck that takes none, a graphic the retention deleted or another replaced, or a sign-in mid-build no longer holds it with no Remove graphic to press (D-2221).
