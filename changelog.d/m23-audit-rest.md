### Fixed

- The check-build ability's schema lists each fit severity the plugin has, read from the plugin's own list, so a new severity can't make WordPress refuse the ability's answer (D-3920).

### Changed

- Site Health, the REST routes, the abilities, the WP-CLI commands and the update check each write a shared rule once: the address a request is counted by, the exported sheet's byte-order mark, the count of an import's refused rows, the action links, the commands' flags and the abilities' category (D-3920 to D-3922). Nothing a shop sees changes.
