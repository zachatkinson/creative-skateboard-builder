### Added

- The deck step asks "Who's this board for?" at its top: a skater, a first board, a gift, or Skip. A first board or a gift opens the width guide; the bar says the answer with Change, which asks again and keeps every pick. A width or a deck pressed first counts as Skip (#380).

### Changed

- A deck that takes your own graphic, once picked, is a summary with "Choose a different deck", and the artwork panel takes the cards' place; the cards come back with the pick kept (#375).
- The deck step asks the width alone first: each width with how many decks are in stock, a width with none not offered, and All widths to see every deck. The search and the brand filter come with the decks, and "Search decks" leads past the width for a shopper who knows the deck (#381).

### Removed

- For developers: `Front\Builder::bearingsIncluded()`, `Order\BuildGraphic::printing()` and `Updates\HttpManifestSource::flush()`, which only 1.11.0's code reached while an update ran; `Service\StateBearings::included()` is the bearings rule's (D-3730, D-3802).
