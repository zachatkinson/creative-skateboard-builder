### Added

- For developers: `tools/land-i18n.sh` makes the POT, `.mo`, `.l10n.php` and script JSON again on the landing tree once the lanes' `.po` commits are in, and commits them alone; gate 30 in `composer gates` refuses any other commit that carries them (D-922, D-1080).
