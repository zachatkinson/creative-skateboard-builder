### Changed

- For developers: My builds' forms are answered by `Front\SavedBuildForms`, Undo's rules are kept by `Service\UndoStore` behind a `Port\ShopperSession`, and a saved build reads and writes itself as an array (`SavedBuild::toArray()` and `fromArray()`); `SavedBuildHooks` only registers hooks (D-1128).

### Fixed

- A copy kept for Undo whose time does not read is taken out of the session, and a view of My builds with nothing kept for Undo no longer writes the session (D-1128).
