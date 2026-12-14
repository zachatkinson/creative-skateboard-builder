### Added

- The note on a deck that carries the shopper's own graphic, in the cart and checkout, sits in a span with the class `cbuild-graphic-note`, which a theme or Creative Checkout may style whatever the label's language (#352, D-3257).
- A deck's order line that carries the shopper's own graphic keeps the days the graphic adds, as the checkout promised them, under `_cbuild_graphic_lead_days`, so a plugin that dates the order after checkout can add them (#344, D-3250).

### Fixed

- The Your own graphic box says the resolution a graphic prints at once approved, what it would print at while it waits, and none once refused, in place of "Printed at" in every state (#348, D-3256).

- On an order not paid yet, the Your own graphic box warns before Approve for print, whose button says the order isn't paid, and the "Graphic approved" email says the deck goes to print once payment is received (#349, D-3255).

- The "Graphic refused" email says the rest of the order goes ahead as ordered, and how to get a deck: reply to choose one of the shop's decks, or upload another graphic in the builder and order the deck again (#346, D-3254).

- The graphic's approved and refused emails no longer put the deck's name inside their opening sentence, since the order's details name it, and the approved email says the days printing adds once, on the deck's line (#351, D-3253).

- Where the payment method can't send a refused graphic's refund, the refusal records no refund, so WooCommerce shows no refund and sends no refund email while nothing has been paid back. Once staff have paid the shopper back, Mark as paid back in the Your own graphic box records the deck's refund then, and the box and the assembly ticket say "Paid back on" with the date, kept on the deck's line under `_cbuild_graphic_paid_back` (#330, #331, D-3252).

- A refused graphic's blank deck goes back in stock at every refusal, whether the payment method refunds it, the shop pays it back by hand or the order isn't paid yet, as WooCommerce's own refund does with "Restock refunded items" ticked (#345, D-3251).
