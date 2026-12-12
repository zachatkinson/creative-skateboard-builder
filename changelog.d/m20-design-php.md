### Changed

- A layer of the builder's picture is fetched at the width it is drawn on a phone or a tablet, where the board lies across the top: its `sizes` said the board's size beside the steps alone, about half as large again (D-2977).
- My builds reads the graphics of its builds and their orders together, in as many queries for twenty builds as for one (D-2978).
- For developers: a session handler put in WooCommerce's place that extends `WC_Session` alone has its cookie set and its data saved for a visitor's graphic and placement, as WooCommerce's own has (D-2976).

### Removed

- For developers: `Adapter\WooPartCards::stamp()` and `::context()`, which 1.9.0's code does not call. They are `Adapter\PartPosts::stamp()` and `Adapter\WooPriceContext::key()` (D-2979).
