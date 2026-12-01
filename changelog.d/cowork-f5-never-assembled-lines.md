### Fixed

- A kit set to Never assembled no longer says "Assembly: not added" on its cart line or its order line, on the order received page, in My account, in the emails or on the order screen, as its review already said nothing of assembly (#204).
- For developers: `_cbuild_snapshot` gains `assembly_choice` (`@since 1.6.0`), who chose assembly when the build was sold (`shopper`, `always` or `never`), in `schema/order-snapshot.json`. A snapshot made before 1.6.0 has none and reads as `shopper`. A classic cart prints a never-assembled kit's Edit build under "Build" (`raw_key` `cbuild_build_edit`), and the blocks hide such a line's bare price by `cbuild-edit` (#204, D-1054).
