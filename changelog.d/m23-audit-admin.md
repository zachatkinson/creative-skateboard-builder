### Changed

- The admin's limits (the wheelbase, the width guide and the wheels' ranges, a header's and an attribute's longest name, the failures a reindex or an import stops after, the largest face photo) are written from the plugin's own constants through the shop's units, so the copy follows a limit that changes (D-3895).
- The Build tab quotes the builder's width question, its help link and its "I don't know" from the builder's own strings, so a rename reaches both (D-3897).
- One writer of the notice that leads to a refused field, and one builder of the Builder page's address (D-3896, D-3898).
- The import's progress asks again only once the last answer is in, so the bar never moves back, and the media field watches only WooCommerce's variations box (D-3939).

### Fixed

- A slot dragged on the Build tab now counts as a change, so leaving the page warns (D-3935).
- The Mixed pack's Move up and Move down buttons are named by one translated pattern with the wheel's name (D-3936).
- A link in a form's summary to a field in a card that was shut opens the card and moves to the field, on Settings, Import and Spec tables too (D-3938).
- The current tab's line in the admin's header shows in WordPress's Classic colour scheme (D-3939).

### Deprecated

- `Admin\Form\Field`'s thirteen list methods, `Admin\Capability::held()` and `Admin\PartSpecs\Refusals` are no longer called by this release, and go in 1.14.0 (D-3899).
