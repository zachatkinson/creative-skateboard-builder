### Changed

- For developers: the update checks start from 1.7.0. `tests/Fixtures/previous-release/` is 1.7.0's, with its `src/Wiring/` beside its container, which `PreviousContainerTest` loads in a namespace of its own and `npm run upgrade` compares with the release it downloads (W0-1, D-1950).
