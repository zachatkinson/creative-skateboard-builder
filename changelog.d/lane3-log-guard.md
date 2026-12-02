### Fixed

- A migration that fails logs its exception's class and code, not its message, which could quote what it was given. Every log line the integration suite writes is now checked for an email or IP address (D-1111).
