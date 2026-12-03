### Changed

- The specs index no longer keeps which source each value came from, which nothing read. Its two columns for it stay, unused, so a job the previous release started during the update still writes its rows, and 1.8.0 drops them. An update gives them an empty default and keeps every row (D-1344).
- For developers: `SpecIndex::rowsOf()` is removed. Read a part's specs with `specsOf()`, and where they came from with `SpecIndexer::resolve()` (D-1344).
