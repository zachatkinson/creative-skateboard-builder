### Added

- For developers: `tools/sort-failures.sh <report>` runs each failed test of a Playwright JSON report or a PHPUnit JUnit file again alone, five times, and labels it load or real. It only reports, and exits non-zero whenever the report held a failure (D-920).
