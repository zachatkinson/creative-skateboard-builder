### Changed

- A refused graphic still refunds only the deck's line and never cancels the rest of the order; there is no setting to cancel the whole build, and a shop that wants to can cancel the order by hand (#346, D-3463).
- For developers: PHP_CodeSniffer runs three of slevomat/coding-standard's sniffs: every class constant has a type, constants and enum cases come first in a class, and the use lines are sorted. The files loaded below the PHP floor keep untyped constants (ALL-C-11, ALL-C-12, ALL-C-15, D-3464).
- For developers: the duplication lists only shrink. An entry added since the merge base fails the check unless a decision admits it, `--update` refuses to add one without `--admit`, and a clone that lies wholly in two files' heads is not counted (D-3468, D-3470).
- For developers: the state route's query caps are 40 cold and 16 warm, from 45 and 20 (D-3461).
- For developers: the first graphic placement after every cache is emptied has its own query cap, beside the drag's (ALL-L-3, #329, D-3462).
- For developers: each wp-env site checks its PHP files on every request, so an edit is served at once (D-3465).
- For developers: the six test files over 2,000 lines are split by what they test, each test keeping its name, and gate 46 refuses a test file over 2,000 lines (D-3466, D-3467).

### Fixed

- For developers: the update check's call reader shares one walk between its two passes, where it held a copy (D-3469).
