### Changed

- For developers: `SavedBuildsPageTest` is five integration classes by job (saving, opening, changing, the list and the address), sharing one trait with `CompareBuildsTest`, so the focused run picks only the part a change touches (D-3510).
- For developers: `WheelPackTest` is four integration classes by job (the card, the sheet, the check and sizes), and the copies it shared with two other tests are helpers of their own (D-3511).
