### Added

- Two settings that keep shoppers' uploads from filling the disk: `graphic_hourly`, how many graphics one address may upload in an hour (30), whatever its cookies, refused `cbuild_graphic_hourly` (429, with `Retry-After`); and `graphic_site_count`, how many graphics no order holds the site keeps (200), past which an upload that replaces none is refused `cbuild_graphic_site_full` (503). `cbuild_graphic_limits` gives and takes both as `hourly` and `site` (D-2220).

### Changed

- `cbuild/v1/graphics` (`POST`) and the editor's plain form take an upload only for a kit whose Your own graphic switch is on: the upload names its `kit`, and one that names a kit with the switch off, or none, is answered 404 `cbuild_graphic_off` before a session is started for it (D-2220).
- A graphic's record keeps the order that holds it in its post's parent too, 0 where none does, so the site's count reads an indexed column (D-2220).
