### Added

- A pre-push hook, turned on by `composer hooks`, runs the build and the asset budgets when the commits pushed change the builder's assets or hold a merge, and stops a push that goes over (D-3863).
