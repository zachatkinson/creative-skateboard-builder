### Changed

- The specs index no longer keeps which source each value came from, which nothing read. An update runs a migration that drops the two columns and keeps every row (D-1344).
- For developers: `SpecIndex::rowsOf()` is removed. Read a part's specs with `specsOf()`, and where they came from with `SpecIndexer::resolve()` (D-1344).
