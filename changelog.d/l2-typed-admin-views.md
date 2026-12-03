### Changed

- The admin kit's saved views and list columns are typed without `as unknown as` casts: a list's columns are described as fields of a row, and the saved views read core's preferences store as it is, saying so where it keeps no preference (D-1237).
