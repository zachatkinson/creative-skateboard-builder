### Fixed

- The browser test of Edit build's Save changes waits for the note that the cart has the changed build to be visible before it opens the cart, as it matched the note's hidden text and opened the cart before the add had answered. The plugin already keeps the cart before the answer of a build's add, so no shop code changes (Cowork's 1.11.0 review, #368, D-3697).
