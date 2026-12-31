### Changed

- For developers: each item held for a later removal carries `@deprecated` with the release it was deprecated in and its home, and gate 57 fails a commit whose changelog names a deprecated item without the tag; a member the public API lists would also call `_deprecated_function()` (#447, D-4280).
