### Fixed

- Deleting the plugin on PHP 7.4 no longer stops with a fatal error when a user has block editor preferences saved: the uninstall takes the builder's saved views out of them there too (S13-1).
- CI checks that `src/Support/ThemeClasses.php` and `src/Install/NetworkFile.php`, which the uninstall loads, parse on PHP 7.4 (S13-5).
