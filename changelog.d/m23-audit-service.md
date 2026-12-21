### Fixed

- A search on a step that finds nothing to list counts the parts that don't fit by their size too, as the shelf matches them, so "2 parts match, but they don't fit your build" is said for a size's name (W2-12, D-3929).
- A guided start's tile and a preset's tile read a part's picture by one rule: a part with no picture is no longer marked drawn in a preset's tile (W1-2, D-3925).

### Changed

- A spec chart over its 100 sizes is refused with its own code, `chart_rows_too_many`, apart from a specs file over its rows, `rows_too_many`, which is unchanged (W2-6, D-3929).

### Removed

- `Service\Health::since()`, which no code of this release or of 1.12.0 calls; `FailedWork::since()` is the rule (W2-14, D-3929).
