### Added

- The editor's placement, `cbuild/v1/graphics/(?P<token>[0-9a-f]{32})/placement` (`PUT`), and `cbuild/v1/graphics/placement` (`DELETE`): the placement sent as four numbers, or Fit to deck, Fill to edges or Reset, kept on the deck by the server, which works out the resolution at print size (300 DPI passes, 150 to 299 may print soft, under 150 can't be ordered) and the safe area's edges the graphic crosses, and answers them in words. The placement is kept with the shopper's session, `cbuild_placed_art` (Module A, A2, D-2150, D-2151).
- The editor's guides, the cut line, the bleed 1/8 in past it, the safe area 1/4 in inside it and the truck holes, drawn from the chosen deck's own width, length, nose and holes, the 3D view's outline (D-2152).
