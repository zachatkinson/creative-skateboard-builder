### Changed

- `composer api:check` compares the public API with the last release's and fails on an item that is gone, unless it was deprecated first or `tools/api-removed.txt` lists it with its decision. It also holds the Catalogue check's codes (D-1112).
