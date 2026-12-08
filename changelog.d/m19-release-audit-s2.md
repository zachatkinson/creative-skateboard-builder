### Fixed

- Under GD, a host that pins PHP's memory limit has its graphics' pixel cap worked out from that limit, not from WordPress's higher one for image work, which it can't apply, so a large photo is refused in words rather than stopping PHP part way (D-2290).
- The deck step no longer works out GD's memory room for the editor's words, which name no pixels; only the memory refusal said after the plain form does (D-2292).
- A graphic's limits are said in megabytes and megapixels one way in the refusals, the editor and Site Health: whole where whole, else to one decimal, never rounded up, so a limit of 2,500,000 pixels is "2.5 megapixels", not "3" (D-2293).

### Changed

- `view.scene.deck` and `cbuild_scene`'s deck carry `middle`, the middle of the deck's length from the trucks' midpoint; the 3D view draws the deck's ends from it and the editor places the shopper's graphic from it, so the two can't drift apart (D-2295).
