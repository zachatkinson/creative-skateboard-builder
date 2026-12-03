### Changed

- The log port's `EMERGENCY`, `ALERT`, `CRITICAL`, `NOTICE` and `DEBUG` levels, which the plugin never logs at, are removed (D-1444).
- The spec index's `partsBetween()` and `partsWith()` queries and `MigrationState::pending()`, which nothing called, are removed. The members the previous release still calls are marked `@api` with the reason, and the abilities register under their `NAME` (D-1445).
- `KitDraft::refuses()`, `OrderReading::has()` and `PartRenditions::unrendered()`, which only tests called, are removed, and so is the order Build box's unused `CAPABILITY` constant (D-1446).
- The picture's internal renderer port and its composed renderer, which nothing called through, are removed (D-1447).
- `Domain\Picture\Layout`'s `assumed`, a copy of the board's that nothing read, is removed (D-1448).
- A settings draft no longer carries copies of the mapping and the terms, which nothing read (D-1449).
