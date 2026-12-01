### Added

- For developers: gate 24 in `composer gates` refuses a command that streams, piped into `grep -q`, `grep -m` or `head` in a shell script under `pipefail` (D-1035).

### Fixed

- For developers: the focused run now runs fr-ca and rtl for a new file larger than 64 KB that changes a translated string; a broken pipe had read it as having none (D-1035).
