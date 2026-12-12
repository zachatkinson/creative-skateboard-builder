### Changed

- A kit's list of the switches that follow the shop (`shop_switches`), and the settings' `switch_defaults.board_view`, `graphic_white` and `graphic_print_type`, are no longer held to this release's values by their schemas. A switch, a view or a choice a later release adds is passed over or read as the default, so rolling back from that release to 1.10.0 keeps every kit readable and the settings page saving (ALL-S-21, D-2900).

### Fixed

- A kit switch saved as Shop default on the Build tab kept the kit's last value in the database until the shop's defaults were next saved, and the 3D view card showed or hid its fields by that old value. The save now writes the shop's value, which is what 1.9.0 reads after a rollback, and the tab draws what the builder shows (ALL-A-1, D-2902).
