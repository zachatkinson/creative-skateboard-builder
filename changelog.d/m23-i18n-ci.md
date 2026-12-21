### Changed

- CI makes the generated translation files itself on a lane's branch, as the landing does, and checks them, committing nothing, so Plugin Check, the zip and the update run on a lane's branch too; main, tags and pull requests into main keep the strict check of the committed files (D-3865).
