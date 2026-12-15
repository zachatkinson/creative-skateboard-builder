### Fixed

- The graphic editor says its resolution, safe-area and bare-edge sentences as the shop's language puts them together, from a new `spoken` field of the placement route's answer, where its script joined them with a space (the 1.11.0 release audit's U-1, D-3545).
- A graphic too low in resolution to print, already at Fit to deck or smaller, says "Smaller makes it sharper." in place of "Make it smaller with Smaller." (A-12, D-3552).
- A graphic the editor's routes can't find says "This graphic can't be found. Upload it again." (U-4, D-3553).
- The editor's form without JavaScript logs a failure it did not expect and sends the shopper back to the editor told to try again, where WordPress's error page showed (P-5, D-3556).
- An order's emails make the graphic's email copy once, not once an email (P-4, D-3555).
- The order's Your own graphic box: Mark as paid back's notice says the shopper is emailed where WooCommerce's refund email is on (A-13, D-3557); its reason to refuse and its confirmation are named with their deck where an order has two (U-3, D-3558); its description says a refund recorded by hand marks the deck only when it refunds the deck's line (A-10, D-3559); and its note where WooCommerce couldn't record a refund and said nothing ends without an empty "It said:" (A-11, D-3551).
