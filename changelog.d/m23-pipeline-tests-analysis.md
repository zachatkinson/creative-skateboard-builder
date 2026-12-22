### Added

- Gate 56 reads the tests with PHPStan at level 0, with no site, and refuses a test that would not load or run: a method that overrides its parent's or a trait's against PHP's rules, an unknown class and a variable never set. The pre-commit hook runs it when a test's PHP is staged (D-4020).
