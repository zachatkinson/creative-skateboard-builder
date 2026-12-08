### Added

- For developers: `composer api:check` holds the upload's refusals, `cbuild_graphic_missing`, `cbuild_graphic_bytes`, `cbuild_graphic_type`, `cbuild_graphic_pixels`, `cbuild_graphic_unreadable`, `cbuild_graphic_full`, `cbuild_graphic_no_session` and the rest, with `cbuild_graphic_nonce`; the privacy tools `creative-skateboard-builder-graphics`; the Catalogue check's `wheel_face_refused` and 1.8.0's `pack_faces_fall_back`; and the builder address's `cbuild_graphic_said` and `cbuild_graphic_sent`, which HOOKS.md now lists, so renaming one fails it as any public name does (D-2316).

- For developers: the upload's refusals `cbuild_graphic_memory_short` (503, D-2240) and `cbuild_graphic_saved` (413, D-2298), which `composer api:check` now holds with the rest.

### Changed

- For developers: `templates/admin/check.php` keeps 1.6.0's count and null in its `$offered` `@var` until 1.10.0, with 1.9.0's other removals (D-2110, D-2311).

### Fixed

- SECURITY.md's 1.9.0 walk names the four graphics routes and the editor's plain form, the upload caps, and each log line, with the tests that prove them (DOCS-2, DOCS-3, SEC-5, D-2317).
- SETTINGS.md says `cbuild_graphic_limits` may widen the file and pixel limits within their range as well as narrow them, and HOOKS.md that the filter is asked each time the limits are read, not only on an upload (DOCS-13).
- PRIVACY.md lists the graphics' retention job with the other upkeep, each log line and once-an-hour key 1.9.0 writes, and the suggested policy text's two paragraphs on shoppers' graphics (D-2444, D-2445).
- The graphic editor's file field has a 44 px target on a phone, as every other control of the builder has; it was 21 px tall (ALL-H5-3).
