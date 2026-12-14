### Fixed

- The editor's faint copy of the graphic past the bleed is drawn at 45 %, where it was 30 %, so the art that stands out on the page stands out faint by 3:1 or better on light and dark themes alike, and is still told from the full art (#324, D-3183).

### Changed

- A graphic prints sharp from 200 DPI at its printed size, where it was 300. From the shop's floor to 199 it may be ordered once the shopper confirms, at the proof, that it may print a little soft; under the floor it is refused. The floor was 150 and is now a setting, `graphic_least_dpi`, 100 unless the shop sets another, from 50 to 200. `PrintBand::SHARP` is 200 and `PrintBand::SOFT`, the floor's default, 100; `PrintBand::of()`, `PlacedArt::check()` and `OrderRefusal::of()` take the floor or the third confirmation as a last argument: left out, the floor is 100 and the third box reads as ticked. The print file is still made at `graphic_print_dpi` (#323, D-3171, D-3182).
- The editor's resolution line says the band first and the figure after, and its advice names the editor's own controls, Smaller and Fit to deck. It no longer tells a shopper to upload a larger image (#323, D-3171, D-3182).
- A moved graphic is kept where it still covers the deck, read along its own turned sides, so any part of a large or turned picture can be slid onto the deck. Until now its middle was held on the bleed, so the editor followed a drag and jumped back. A placement 1.10.0 kept is kept as it was (#343, D-3172, D-3181).

### Added

- A third confirmation at the proof, shown only in the soft band: "I have seen that this image may print a little soft, and I want it printed as it is." Its field is `cbuild[soft]` on the plain form and `soft` in the Store API's `cbuild` data, and a request without it is refused with `cbuild_graphic_unconfirmed`, as one without the other two is (#323, D-3171, D-3182).
- The editor says which edges of the deck the graphic leaves blank, and that Fill to edges covers the whole deck, announced with the resolution. The state route's `view.graphic.art.bare` carries the line (#343, D-3181).
