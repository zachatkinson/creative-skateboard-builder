### Changed

- For developers: the Store API answers `cbuild_graphic_not_on_deck` with 409 wherever it refuses with it, as a build is added and as the cart is checked; adding a build answered 400. `cbuild_graphic_too_soft` and `cbuild_graphic_unconfirmed` stay 400. All three are new in 1.10.0 (D-3024).
- A build whose wheels need risers the kit has too few of in stock says "not enough are in stock", where it said none were (D-3025).
- One page of assembly tickets prints at most 500, and says how many more boards the orders hold (D-3026).
- The deck step's remembered width reads the one build a customer saved last, where it read all of their builds (D-3026).

### Fixed

- The reasons staff may refuse a graphic for are stored one a line, so ten long reasons typed with blank lines between them save, where the settings page stopped with an error (D-3025).
- A print file is drawn only from an original that is a PNG or a JPEG by its own bytes, read with that type's coder, and one the image library can't decode leaves no PHP warning in the log (D-3023).
- A part photo whose file is missing is logged once a month while it stays missing, where it was logged each hour (D-3026).
