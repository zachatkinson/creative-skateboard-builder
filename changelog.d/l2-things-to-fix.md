### Fixed

- The Catalogue check, Site Health and `wp cbuild check` count the same things to fix: background work that failed counts in Site Health too, and `wp cbuild check` no longer exits 1 on a part the shop keeps out of the builder, which it still lists (the 1.6.0 audit's S3-4, D-1168).
