### Changed

- The log port's `EMERGENCY`, `ALERT`, `CRITICAL`, `NOTICE` and `DEBUG` levels, which the plugin never logs at, are removed (D-1444).
- The spec index's `partsBetween()` and `partsWith()` queries and `MigrationState::pending()`, which nothing called, are removed. The members the previous release still calls are marked `@api` with the reason, and the abilities register under their `NAME` (D-1445).
