### Fixed

- A waiting import's clear is queued again after a deactivation and by the update from 1.6.0, so the ID of the user who sent the file is gone at its hour, as PRIVACY.md says. The update's step is `upkeep_1` (D-1768).
- The clear, `cbuild_import_expiry`, goes in an Action Scheduler group of its own, `creative-skateboard-builder-upkeep`, so rolling back to 1.6.0 within its hour no longer shows a failed background job in Site Health. Uninstall deletes that group too (D-1767).
