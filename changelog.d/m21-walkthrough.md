### Fixed

- WooCommerce's "partially refunded" email sent by Mark as paid back says the deck is refunded, where it said the shop will pay the shopper back: the mark is kept before the refund is recorded (D-3290).
- An approved deck on an order not paid says on its line, on the order's page and in its emails, that it goes to print once the payment is received, as the approval email's lead does, where it said it goes to print (D-3291).
- An approved deck's line says the days it adds are for the shop to print the deck, where it still said they were to check it (D-3291).
- The notice after a refusal staff pay back by hand says the refusal's sentence once: the box's line beneath it says what to do (D-3292).
- The order's Your own graphic box says when the shopper confirmed the graphic may print a little soft, under 200 DPI (D-3293).
- A refused deck's Build box and assembly ticket say the deck waits for the shopper to choose one of the shop's decks or order another graphic (D-3294).
- Mark as paid back asks staff to tick "I have paid the shopper back for this deck." first, as WooCommerce's own refund asks before it records one; a press without it records nothing (D-3295).
- The graphic editor's advice names Fit to deck only where it would make the graphic sharper: as uploaded, a graphic is at Fit to deck already, and the advice names Smaller alone (D-3297).
- Where a graphic leaves an edge of the deck blank, as Fit to deck does each, the editor says so alone, not also that the same edge may be cut off (D-3298).
- A graphic dragged past where it covers the deck comes back only along the axis that broke cover: dragged straight down, it no longer jumps sideways to the middle's old hold (#343, D-3299).
- A build whose own graphic is under the shop's least resolution says why at the review, in its error summary linked to the deck step, and holds Add to cart, where Add to cart was refused with nothing said; 1.10.0 did the same under 150 DPI (D-3300).

### Changed

- A whole number on the settings tab, or on any screen the admin kit draws, is sent as typed: past its range it is refused on its field with the server's words, where the field brought it within its range as it was left and the save said nothing of it (D-3296).
