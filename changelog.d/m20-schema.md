### Added

- The delivery filters `cbuild_arrival_estimate` and `cbuild_delivery_line` are given `graphic_lead_days` in their context: the days a deck printed with the shopper's own graphic adds, the shop's setting where a graphic is placed on the build's deck and 0 where none is, so a plugin that dates a build counts them (ALL-S-1, D-2904).

### Changed

- The deck's line in the cart, the mini-cart and the checkout says the days the shopper's own graphic adds, after the returns notice, as the proof and the order say them (ALL-S-1, D-2904).

- A kit's list of the switches that follow the shop (`shop_switches`), and the settings' `switch_defaults.board_view`, `graphic_white` and `graphic_print_type`, are no longer held to this release's values by their schemas. A switch, a view or a choice a later release adds is passed over or read as the default, so rolling back from that release to 1.10.0 keeps every kit readable and the settings page saving (ALL-S-21, D-2900).

### Fixed

- A kit switch saved as Shop default on the Build tab kept the kit's last value in the database until the shop's defaults were next saved, and the 3D view card showed or hid its fields by that old value. The save now writes the shop's value, which is what 1.9.0 reads after a rollback, and the tab draws what the builder shows (ALL-A-1, D-2902).
