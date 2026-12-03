### Changed

- A specs import that waits to be confirmed, with the ID of the user who sent its file, is now deleted an hour after the file was read by a job of its own, `cbuild_import_expiry`, not only when something next reads it (the 1.6.0 audit's S9-4, D-1584).
