### Fixed

- An update from 1.6.0 no longer fails a composed picture job that was still running in the background. The job stopped on a stored setting's name that 1.6.0's code lacked (D-1351).

### Changed

- For developers: a release adds no constant and no static method to a class the previous release shipped. `PreviousMembersTest` checks this against the previous release's classes, which `tools/upgrade/calls.php` writes to `tests/Fixtures/previous-release/members.json` (D-1351).
- For developers: the names this release added move to new classes, `Support\StoredNames` (the picture failure and erased-builds options), `Rest\RestNamespace`, `Support\UuidPattern` and `Service\PictureHealth` (D-1351).
