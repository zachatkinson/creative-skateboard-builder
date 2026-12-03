### Fixed

- For developers: `composer analyse` and Infection no longer stop with "DCD cache file not found" after a mutant's analysis; the dead-code detector keeps its usages in PHPStan's result cache (D-1443).
