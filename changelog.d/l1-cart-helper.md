### Fixed

- Tests: every browser test that adds a build and reads the cart waits for the add's own answer through one helper, then reads the cart once, so neither load nor a slow read can fail it (#224, #225).
