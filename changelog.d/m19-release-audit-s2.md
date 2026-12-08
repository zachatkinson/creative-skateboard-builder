### Fixed

- Under GD, a host that pins PHP's memory limit has its graphics' pixel cap worked out from that limit, not from WordPress's higher one for image work, which it can't apply, so a large photo is refused in words rather than stopping PHP part way (D-2290).
- The deck step no longer works out GD's memory room for the editor's words, which name no pixels; only the memory refusal said after the plain form does (D-2292).
- A graphic's limits are said in megabytes and megapixels one way in the refusals, the editor and Site Health: whole where whole, else to one decimal, never rounded up, so a limit of 2,500,000 pixels is "2.5 megapixels", not "3" (D-2293).
- A limit of one megapixel is said as "1 megapixel", not "1 megapixels", in the refusals and Site Health, in English and French (D-2306).
- The builder shows a shopper's graphic from a WebP copy no more than 1,600 px on its longest side, saved beside the print file at upload, in the layer, on the 3D underside and in the editor; the full file is kept for print, and the copy is deleted with it (D-2297).
- A graphic saved again for print that comes to more than the shop's byte limit is refused, and uploads sent together can no longer keep more graphics than `graphic_site_count` (D-2298).
- The memory room for a graphic under GD is worked out for the same image editor that saves it (D-2291).
- An image editor that saves somewhere else than asked leaves no stray copy of a shopper's graphic (D-2299).
- A graphic is sent past any output buffer a host or a plugin opened, so it is never held whole in memory on its way out (D-2301).
- A deck's bleed and safe area are said in inches through the plugin's one inch, rounded, not cut down (D-2300).
- The upload benchmark under GD reads the cap that applies before each upload and makes its images outside PHP's memory, so it measures the upload, and its peaks are the memory PHP takes from the system; a rotated Display P3 photo is timed too (D-2303, D-2305).
- The state route's benchmark holds the deck step and the trucks step after it with a shopper's graphic placed, and the graphics' daily purge is benchmarked at 2,000 graphics due (D-2302, D-2304).

### Changed

- `view.scene.deck` and `cbuild_scene`'s deck carry `middle`, the middle of the deck's length from the trucks' midpoint; the 3D view draws the deck's ends from it and the editor places the shopper's graphic from it, so the two can't drift apart (D-2295).
