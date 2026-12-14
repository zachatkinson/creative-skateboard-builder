### Fixed

- For developers: the 3D view's browser tests wait for the view to say it is still, its textures in and the room lit, where they read the frame count twice 600 ms apart, and a press waits for the builder's `cbuild:rendered` where it read `aria-busy` (TEST-2, #325, D-3200).
- For developers: the nine fixed waits left in the browser tests each wait for the moment they stood for: the answer drawn, the stylesheet's own timer run out, the 3D canvas heard off the screen, the view still, or the ring drawn (TEST-3, #326, D-3201).
- For developers: one `tab()` helper presses Option-Tab in WebKit for every browser test that walks by the keyboard (#333, D-3202).
- For developers: open flakes carry a `flaky` label, and `tools/sort-failures.sh` names the labelled issue that holds each failure, or says there is none (TEST-5, #327, D-3203).
- For developers: the pick-timing test waits for each answer drawn before the next pick, the two WebKit phone tests that pressed Next across a pick's answer wait for it, and the motion tests wait for their recorder's own end, so none of them fails on a loaded machine (#334, #319, #277, D-3204, D-3206, D-3207).
