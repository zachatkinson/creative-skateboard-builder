### Added

- WooCommerce > Builder opens on an Overview (#391, D-4065): "Set up the builder", six steps ticked from the shop's state that the shop can hide for the site (`cbuild_setup_hidden`); four tiles for the graphics to approve, the Catalogue check, the kits and the decks that take a graphic; the oldest orders with a graphic waiting for staff; and the plugin's Site Health results. Server markup with no script, styled by `cbuild-overview`.
- WooCommerce Home's "Things to do next" gains "Set up the skateboard builder", done when the Overview's list is, from the same reading of the shop, through WooCommerce's own task list (D-4066).
- An order with a shopper's graphic waiting for staff carries `_cbuild_graphic_to_approve`, set at checkout and cleared by the review, and the migration `to_approve_1` marks the orders placed before (D-4070). The Orders list gains the view "Graphics to approve", at the query parameter `cbuild_to_approve`, with HPOS on or off, and the Products list lists the decks that take a graphic at the parameter `cbuild_takes_graphic`.

### Changed

- Spec tables moves to `admin.php?page=cbuild&tab=tables`; an address with `table` and no tab still opens the chart (D-4073).
- WooCommerce > Settings > Builder's "Kits that set their own features" is a card shut until opened, listing only how each kit differs from the shop's defaults (D-4075).
