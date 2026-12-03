### Changed

- For developers: `Options::cartItemFields()` is now `Cart\CartLineExtension::fields()` (C-110, D-1353).
- For developers: My builds' compare CSS is `Front\CompareStyles::RULES` (C-87, D-1353).
- The share card and the order emails ask for a build's picture once a request, as every page does, and an email asks for none where there is nothing to draw (C-104, D-1353).
- For developers: the pictures' Site Health verdict is `Service\PictureHealth::of()`; `ComposedPictures::health()` answers with it (C-103, D-1353).
- For developers: a build's picks with their slots are `Domain\Kit\SlotPicks::asked()`, and the repositories' placeholder lists `Repository\Marks::of()` (C-112, D-1353).
- For developers: the kept part rows hook their own settle at shutdown, and WooCommerce's brands taxonomy is `Support\BrandTaxonomy::NAME` (C-68, D-1353).
- For developers: words are asked of `Front\StateAnswer\OwnerWords` and `SizeWords`; `StateAnswer`'s forwarders stay for 1.6.0's callers (C-72, D-1353).
- For developers: the integration suite's boot test no longer leaves the plugin's REST routes unregistered for a later test (#231, D-1353).
- For developers: `PartsTableTest` checks the kept rows' own shutdown hook (C-68, D-1353).
