### Added

- The editor's placement, `cbuild/v1/graphics/(?P<token>[0-9a-f]{32})/placement` (`PUT`), and `cbuild/v1/graphics/placement` (`DELETE`): the placement sent as four numbers, or Fit to deck, Fill to edges or Reset, kept on the deck by the server, which works out the resolution at print size (300 DPI passes, 150 to 299 may print soft, under 150 can't be ordered) and the safe area's edges the graphic crosses, and answers them in words. The placement is kept with the shopper's session, `cbuild_placed_art` (Module A, A2, D-2150, D-2151).
- The editor's guides, the cut line, the bleed 1/8 in past it, the safe area 1/4 in inside it and the truck holes, drawn from the chosen deck's own width, length, nose and holes, the 3D view's outline (D-2152).
- The editor on the deck step, where the kit offers a graphic and the deck takes one: the upload, the graphic on the deck with its guides and a legend that names each by its line, its resolution and the safe area in words, and Remove graphic. Without JavaScript the upload is a plain form and the graphic is placed with Fit to deck. The state route's view carries it as `view.graphic` (D-2154, D-2155).
- While a graphic is placed, Add to cart is refused with the reason in words, until the shop can approve and print one (D-2156).
- The editor's buttons and keys: the arrows move the graphic 1/8 in, `+` and `-` scale it, `[` and `]` turn it 1°, and the buttons turn it 90° and Fit, Fill or Reset it; then drag with one finger or pointer and pinch with two. Each change is drawn at once and kept by the server, which says the resolution and the safe area politely, at most once a second. The editor's script loads on the first touch, apart from the builder's (D-2157).
- The placed graphic in the picture and the 3D view, on every step: over the deck's layer, cut by the deck's outline, and on the 3D deck's underside, moving with each placement the server keeps. The 3D scene's deck carries it as `art` and `texture.bottom` (D-2162).

### Fixed

- The editor's rows of buttons touched each other; they stand apart now.
- A signed-in shopper's graphic was uploaded and placed as a visitor's, and their page then showed none: the builder's requests now carry their REST nonce (D-2158).
- A move made while the editor's last answer was on its way was undone by that answer: the move is kept and sent (D-2159).
- The state route asked one query more on every step since the editor came, past the benchmark's cap: the editor's view now asks nothing off the deck step (D-2160).
