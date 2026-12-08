### Fixed

- Where a deck has no layer image, the 2D picture shows the shopper's graphic in the deck photo's place, cut by the deck's cut line, on every step and the review, as the 3D view does (1.9.0 audit D-1, D-2250).
- The graphic editor's deck stands beside its controls, as tall as the room left between the stage and the bar, so a phone shows the graphic and the buttons together (the custom property `--cbuild-graphic-room`); a turned graphic no longer makes the page scroll sideways; a right-to-left page no longer mirrors the graphic; and a theme's rules for a bare heading or list no longer reach the editor's heading and legend (1.9.0 audit D-4, D-5, COH-D-3, COH-D-4, D-2251).
- The graphic editor leaves a key with Command, Ctrl or Alt and an arrow to the browser, so the page zooms and goes back as usual; AltGr still types `[` and `]` (1.9.0 audit UX-2, D-2252).
- The graphic editor's script, where it fails to load, is loaded again on the next press, and the upload and Remove graphic are sent as their plain forms meanwhile (1.9.0 audit JS-2, D-2252).
- A placement or Remove graphic the shop refused, or that got no answer, says why in the editor, in the state's new `view.graphic.unsaved` where there is no answer to read, and the graphic goes back to where the shop kept it (1.9.0 audit UX-3, D-2253).
- An upload on its way marks the form busy and, past a moment, says "Uploading your image." (`view.graphic.uploading`, shown in `view.graphic.sending`); a second press sends nothing (1.9.0 audit UX-4, D-2254).
- The editor's move buttons are named "Move graphic up", "down", "left" and "right", apart from the 3D view's (1.9.0 audit UX-6, D-2256).
- The editor's plain forms name their fields by `GraphicForm`'s constants, new `BACK`, `KIT`, `DECK` and `NONCE` beside `ASK` and `FILE`; Remove graphic loses a class no stylesheet styled (1.9.0 audit COH-D-2, COH-D-17, D-2255).
- Without the script, the graphic's plain form comes back at the editor, `#cbuild-graphic`, and a refused file starts the page's title with "Error:" (1.9.0 audit UX-5, D-2257).
- A build whose deck holds the shopper's graphic says, at the review before Add to cart, that it waits out of the cart (`view.graphic.held`), and the switch's note and help and the graphics card say so in the admin (1.9.0 audit UX-7, D-2258).
- On the Settings tab, each whole number's help says its range and its unit, as DataForm's number field draws no unit after it (1.9.0 audit D-10, D-2259).
- The state's schema describes a step card's `value`, `hasSwaps` and the store's own `swapsHeld` (1.9.0 audit JS-3, D-2261).
- The 3D view's bolt and baseplate boundaries are tested to the micrometre, with no StrykerJS disable left on them (1.9.0 audit TEST-4, D-2262).
- In French, the shopper's graphic is « image » throughout, and the translations' check refuses « graphique » (1.9.0 audit UX-8, D-2263).
- A full site's refusal says to try again in a few days, not tomorrow, and a kit switched off since the page loaded says to reload it (1.9.0 audit UX-13, UX-14, D-2264).
- The picture's description, the caption and the 3D canvas's name, says the shopper's graphic is on the deck where one is placed (1.9.0 audit UX-11, D-2265).
- Back at an earlier step, the rail says a later step's pick and links each later step while every step before it has one, the review too (1.9.0 walkthrough D-19, D-2269).
- A deck that takes no graphic says the shopper's graphic is kept for one that does, and each deck card that takes a graphic says so (1.9.0 walkthrough D-6, D-16; D-2267).
