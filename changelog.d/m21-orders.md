### Added

- A deck's order line that carries the shopper's own graphic keeps the days the graphic adds, as the checkout promised them, under `_cbuild_graphic_lead_days`, so a plugin that dates the order after checkout can add them (#344, D-3250).

### Fixed

- A refused graphic's blank deck goes back in stock at every refusal, whether the payment method refunds it, the shop pays it back by hand or the order isn't paid yet, as WooCommerce's own refund does with "Restock refunded items" ticked (#345, D-3251).
