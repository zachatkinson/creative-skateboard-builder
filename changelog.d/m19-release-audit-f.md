### Fixed

- Where a deck has no layer image, the 2D picture shows the shopper's graphic in the deck photo's place, cut by the deck's cut line, on every step and the review, as the 3D view does (1.9.0 audit D-1, D-2250).
- The graphic editor's deck stands beside its controls, as tall as the room left between the stage and the bar, so a phone shows the graphic and the buttons together (the custom property `--cbuild-graphic-room`); a turned graphic no longer makes the page scroll sideways; a right-to-left page no longer mirrors the graphic; and a theme's rules for a bare heading or list no longer reach the editor's heading and legend (1.9.0 audit D-4, D-5, COH-D-3, COH-D-4, D-2251).
- The graphic editor leaves a key with Command, Ctrl or Alt and an arrow to the browser, so the page zooms and goes back as usual; AltGr still types `[` and `]` (1.9.0 audit UX-2, D-2252).
- The graphic editor's script, where it fails to load, is loaded again on the next press, and the upload and Remove graphic are sent as their plain forms meanwhile (1.9.0 audit JS-2, D-2252).
- The editor's move buttons are named "Move graphic up", "down", "left" and "right", apart from the 3D view's (1.9.0 audit UX-6, D-2256).
- The editor's plain forms name their fields by `GraphicForm`'s constants, new `BACK`, `KIT`, `DECK` and `NONCE` beside `ASK` and `FILE`; Remove graphic loses a class no stylesheet styled (1.9.0 audit COH-D-2, COH-D-17, D-2255).
