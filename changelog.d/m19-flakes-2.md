### Fixed

- With the 3D view open, picking a grip, or picking again a part picked before, could close the 3D view and draw the board flat: an image the view already had was handed over before its part could take it. It is now handed over once the part is ready for it (D-2211).
- On a slow phone, See it at real size could make its model twice after a pick, the first from the board before the pick's answer, and keep its button busy for both. It now waits until the 3D view has drawn the answer (#267, D-2210).
