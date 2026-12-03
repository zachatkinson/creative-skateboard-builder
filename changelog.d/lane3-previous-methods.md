### Changed

- For developers: a release adds no method that its code calls on an object of a class the previous release shipped. PHPStan's `PreviousMethodsRule` checks this against the previous release's classes, and it shares the boot-only list with `PreviousMembersTest` in `tests/Fixtures/previous-release/boot-only.json` (D-1352).
