### Fixed

- A pick's answer that comes more than half a second after the press no longer moves Next or Back: Next's press says the next step's name at once, as its answer will, and goes where it says (#228, D-2615, D-2780).
- The cards and the bar keep their place through such an answer too: each card keeps room for the longest change and smart swap the answer can bring, a swap down and one up on rows of their own, and the bar's estimate keeps its height, until the next press. The step's lists hold the room's words once, as the custom properties `--cbuild-room-more`, `--cbuild-room-less`, `--cbuild-room-down` and `--cbuild-room-up` (#228, D-2616, D-2781) The state route's answer gains `dearest` and `step_parts`, the current step's dearest part and how many parts it holds, which bound that room.
- A picked card's two smart swaps keep their order through a late answer, the swap down over the swap up, now that the deck's link to its graphic's upload shares their line (#295, D-2812).
- No risers takes the risers off the stage at its press, and where it moves the builder on, the count line goes and Next names the next step at once, so the answer moves nothing (#228, D-2617).
