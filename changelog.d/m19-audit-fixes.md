### Added

- Two settings that keep shoppers' uploads from filling the disk: `graphic_hourly`, how many graphics one address may upload in an hour (30), whatever its cookies, refused `cbuild_graphic_hourly` (429, with `Retry-After`); and `graphic_site_count`, how many graphics no order holds the site keeps (200), past which an upload that replaces none is refused `cbuild_graphic_site_full` (503). `cbuild_graphic_limits` gives and takes both as `hourly` and `site` (D-2220).

- A saved build keeps the shopper's own graphic placed on its deck, and opening it from My builds puts the graphic back. Where the shop no longer keeps the graphic, the build opens without it and says so once, in the state's new `view.graphic.gone` (D-2150).

### Changed

- `cbuild/v1/graphics` (`POST`) and the editor's plain form take an upload only for a kit whose Your own graphic switch is on: the upload names its `kit`, and one that names a kit with the switch off, or none, is answered 404 `cbuild_graphic_off` before a session is started for it (D-2220).
- A graphic's record keeps the order that holds it in its post's parent too, 0 where none does, so the site's count reads an indexed column (D-2220).

### Fixed

- A shopper's file over the host's upload limits is said to be too large, in the size the host takes, not "Choose a JPEG or PNG": over `upload_max_filesize`, over `post_max_size` without the script (the plain form's address now carries `cbuild_graphic_sent`), and where the script gets no answer it can read, which it now says in the view's new `view.graphic.failed`. The shop's largest file is held to `wp_max_upload_size()` (D-2222).

- A build is held out of the cart only while its editor shows a placed graphic: a switch to a deck that takes none, a graphic the retention deleted or another replaced, or a sign-in mid-build no longer holds it with no Remove graphic to press (D-2221).
- The graphics' retention deletes as it reads, ten batches of 200 a run, and queues the next run from where it stopped, so a site with many graphics is worked through in steps (D-2223).
- A shopper's graphic the site could not keep (no uploads folder, the image editor failing, the record not kept) is said in WooCommerce's log once an hour, by its type and the editor's error code alone (D-2224).
- A personal data export's archive holds the shopper's uploaded images themselves, in its `uploaded-graphics` folder, as the privacy policy text says, not only their details (D-2225).
- Remove graphic moves focus to the file field and says once that the graphic is off the deck, where focus was lost and nothing was said (D-2226).
- The upload's form says, before the picker opens, that the image must be the shopper's own or one they have permission to print, and that the shop can refuse any graphic (D-2227).
- The editor's plain form sent from a page open too long says to reload the page, as the routes do, not to allow cookies (D-2229).
- A shopper's graphic is read only from a file PHP received as the request's upload (`is_uploaded_file()`), as the spec CSV import already was (D-2230).
- A personal data export gives an uploaded graphic's time, and a saved build's, as the site writes dates and times, in its own time zone, not in UTC (D-2231).
- The editor's lead, its file field and its refusals name the image types the shop takes, which `cbuild_graphic_limits` may narrow, and its legend writes the bleed and the safe area as ⅛″ and ¼″ (D-2232).
- An account's graphics are found by the post's author, an indexed column, for the exporter, the eraser and a deleted account (D-2233).
- The suggested privacy policy text no longer says a shopper's graphic has no public address, which a server that reads no `.htaccess`, as nginx, would make untrue; it says the file is named by a long random code that is never published (D-2234).
- A shopper's graphic is streamed from its file, never read whole into memory, and placements count against a rate limit of their own, five times the shop's a minute and never fewer than 600, past which they are answered 429 (D-2235).
- A benchmark holds an upload at the pixel cap to 10 seconds under each image editor, and GD's memory to WordPress's 256 MB for image work (D-2236).
- Under GD, which holds a whole image in PHP's memory, a shopper's graphic is held to the pixels the request's memory leaves room for, where that is fewer than `graphic_megapixels`: a larger one is refused before it is read, `cbuild_graphic_memory` (413), with the largest size the shop takes, where a 30-megapixel image would have stopped PHP in WordPress's 256 MB. Site Health's new `cbuild_graphic_memory` test says when it holds the setting lower (D-2238). Where the memory left holds less than a megapixel, the refusal is `cbuild_graphic_memory_short` (503), which names no size and asks the shopper to try again later or with a smaller image, and Site Health says the memory is nearly used up (D-2240).
- Under Imagick a graphic with a colour profile, as a phone's Display P3 photo, is turned to sRGB through it, to the sRGB-v4 profile of Compact ICC Profiles (CC0) the plugin now ships, before the profile is stripped, so its colours print as they look; under GD, which reads no profile, its numbers are kept (D-2237).
