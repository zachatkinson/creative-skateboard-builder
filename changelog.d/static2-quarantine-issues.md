### Changed

- For developers: `composer gates` refuses a test quarantined for an issue that is no longer open, asking GitHub through `gh`; offline it says so and passes, and in CI it fails (gate 32, the 1.6.0 audit's S9-6, D-1253).
