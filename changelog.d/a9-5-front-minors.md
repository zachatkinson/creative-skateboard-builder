### Fixed

- Add to cart shows the builder busy only once the add has taken 300 ms, as a step's answer does, so a quick add no longer mutes the total (ROT-F-503).
- The page keeps the control in use where it was after an answer on a theme that scrolls smoothly (ROT-F-504).
- View in 3D takes focus at its press, and once the view has loaded leaves focus where the shopper has taken it meanwhile (ROT-F-505).
- A 3D view that cannot be set up after its renderer is made gives the renderer back and opens again on the next press, and the `cbuild:3d-failed` event's reason for it is `error`, not `webgl` (ROT-F-603).
- The 3D view frees its lighting's working memory once the lighting is made, and keeps only the 16 images that arrived last for parts that ask again (ROT-F-601, ROT-F-604).
- A tap on the graphic editor's deck sends nothing, and an upload whose last byte has gone gives the shop 60 seconds to answer (ROT-F-708, ROT-F-707).
- The start button reads a background with no alpha in either colour syntax as none (FRT-507).
