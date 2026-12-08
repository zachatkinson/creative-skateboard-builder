### Changed

- `schema/state.json` describes every field of the view the builder's templates bind and its script reads, and the script's types are made from it, so a renamed field fails a test rather than the builder going quiet (COH-C-1, D-2350).
