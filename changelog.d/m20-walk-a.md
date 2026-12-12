### Added

- How to sell a custom deck on its own, in the readme's FAQ and in `docs/SETTINGS.md` (D-2771).

### Fixed

- A deck sold alone, from a kit of the deck slot alone or with the rest optional, has nothing to assemble: the review neither offers nor charges assembly, the cart, a saved build and the order name none, its assembly time and returns notice are left out, the picture is "Your deck" and the 3D view offers no tricks. A build with a part besides the deck is assembled as the kit says (walkthrough D-4, D-2825).
- A refusal on an order paid by a method that can't send refunds, such as a cheque, said the deck was refunded. The notice and the order's box now say nothing was paid back and staff must pay the shopper themselves, the shopper is told the shop will pay them back, and the review keeps it (`by_hand`; walkthrough D-7, D-2826).
- Staff's proof on the order was a copy of the shopper's that had drifted: it drew white where the shopper's showed the wood, left out the truck holes, and drew its guides with no halo, so they were lost on dark art. Both screens now draw one proof, styled by one sheet, and the order's deck line keeps the deck's truck holes as sold (`holes`). The proof is left to right on a right-to-left page, so it is no longer mirrored (walkthrough D-8, COH-T-10, UX-3, D-2827).
- On a deck drawn by its photo, the shopper's graphic was mirrored against its placement on a right-to-left site (ALL-H-1, D-2828).
