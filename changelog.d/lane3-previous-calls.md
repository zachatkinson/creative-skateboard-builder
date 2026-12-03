### Changed

- The update check holds only the public methods the previous release calls from outside each class, not every public method it had, so a method a split left behind can go once no earlier release calls it. `php tools/upgrade/calls.php` rebuilds its list from a release's source with no site (the M17 review's C-57, D-1271).
