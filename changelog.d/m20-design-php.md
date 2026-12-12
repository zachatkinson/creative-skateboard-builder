### Changed

- A layer of the builder's picture is fetched at the width it is drawn on a phone or a tablet, where the board lies across the top: its `sizes` said the board's size beside the steps alone, about half as large again (D-2977).
- My builds reads the graphics of its builds and their orders together, in as many queries for twenty builds as for one (D-2978).
- For developers: a session handler put in WooCommerce's place that extends `WC_Session` alone has its cookie set and its data saved for a visitor's graphic and placement, as WooCommerce's own has (D-2976).

### Fixed

- The Rules card of a kit's Build tab counts in the singular where one rule is on, in a language whose plural depends on the count said (D-2984).
- The Catalogue check names a kit whose documents do not read in plain text, with no entities (D-2984).
- A maker's chart row keeps the day it was read only where that is a day of the calendar (D-2984).

### Removed

- For developers: `Adapter\WooPartCards::stamp()` and `::context()`, which 1.9.0's code does not call. They are `Adapter\PartPosts::stamp()` and `Adapter\WooPriceContext::key()` (D-2979).
