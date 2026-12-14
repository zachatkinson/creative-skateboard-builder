### Changed

- For developers: `SavedBuildsPageTest` is five integration classes by job (saving, opening, changing, the list and the address), sharing one trait with `CompareBuildsTest`, so the focused run picks only the part a change touches (D-3510).
- For developers: `WheelPackTest` is four integration classes by job (the card, the sheet, the check and sizes), and the copies it shared with two other tests are helpers of their own (D-3511).
- For developers: `BuilderPageTest` is seven integration classes by job, and the decks, trucks and parts it made as three other tests and the cart's base test did are one shared trait (D-3512).
- For developers: `GraphicEditorTest` is four integration classes by job (the editor, the plain form, the cart's hold and a saved build), and six tests set up a visitor with a graphic through one shared helper (D-3513).
- For developers: `CheckScreenTest` is four integration classes by job (the screen, its findings, its actions and the shared count), and the check and its screen are built in one place for all of them (D-3514).
- For developers: `GraphicRouteTest` and `PlacementRouteTest` are each three integration classes by job, and the graphics routes' tests dispatch, stream and send in one place (D-3515).
- For developers: the Mixed pack card's browser tests are `part-specs-mixed-pack.spec.ts`, and the focused run picks a spec split from another with it (D-3516).
