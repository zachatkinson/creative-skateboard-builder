# Milestone 23 walkthrough

Taken on 21 December 2026 on `m23-wave3` (0ca3e69ac), lane 1's browser site, Twenty Twenty-Five and Kadence 1.6.0, with the shop's browser fixture (`tools/e2e-site.sh`). Chromium through Playwright, at 1280 and 390 px, light and English unless the name says `-dark` or `-fr`. The main screens (the builder, the review, the phone bar) are taken again dark and in French. The owner's poster (`work/m23/test-dm3.jpg`) is refused at 5,976 by 8,496 px (50.8 megapixels, over the 50 limit), so the first shots used a copy scaled to 3,939 by 5,600 px. Neither is committed, and every shot that showed the copy has been taken again with the repository's own test images (below); no shot here shows the owner's poster.

Taken again on 22 December 2026 on `m23-wave3` (ecd14d46c), lane 3's browser site, after the fixes for W2, W3, W7 and W8 and D-4055, the same way and at the same widths: items 1 to 3 and 6 (`01-*`, `02-*`, `03-*`, `06-*`), item 7 (`07-*`), item 8 (`08-*`), `10-alone-start-*`, `10-alone-panel-view-*` and `10-alone-total-parts-*`, item 11 (`11-*`), items 13 to 17, and item 20 (`20-*`). Full-page shots are scaled to 1,500 px high, as the first ones were. Their upload is the tests' generated poster (`tests/Fixtures/graphics/poster.png`, 249 by 354 px, a red band near its top and a blue one near its foot), scaled 16 times to 3,984 by 5,664 px, and item 16's small logo is the wheel-face fixture (`tests/e2e/fixtures/layers/wheel-face.jpg`, 768 by 768 px). The red band stands in for the poster's title. `01-blank-start-*`, `07-artwork-state-390`, `13-before-upload-*`, `14-drag-over-*` and `14-refused-pdf-*` came out the same as before. The other shots are as first taken.

## Defects found

| # | Item | What was seen | Shots |
| --- | --- | --- | --- |
| W1 | 5 | With a deck picked, Change on the width says "A new width clears your deck", but pressing another width keeps the deck: 8″ is the width, the 8.25″ deck stays picked and priced, Next goes on. The width buttons are submits of the step's form, which carries the picked deck. | `05-change-clears-1280`, `05-after-new-width-*` |
| W2 | 10 | In deck-alone mode the bar's total is $75.00 while its parts list holds only the deck at $60.00 and Add this deck to cart adds $60.00: the kit's $15.00 assembly is counted for a deck bought alone. | `11-cart-deck-alone-*`; taken again, `10-alone-start-*` and `10-alone-total-parts-*` show the fix: the bar's total is $60.00 |
| W3 | 7, 13 to 17 | At 1280 by 900 the placed graphic is off the screen after the upload: the stage scrolls on its own, and its intro, tips, upload box and sharp-print line put the deck 518 px down a stage 827 px high that starts 423 px down the page. | Taken again, `07-artwork-uploaded-*` show the fix: the editor comes first, the help for the first upload is gone, and the placed deck is on the screen |
| W4 | 18 | At 390 px, with the review scrolled to its end, the bar sits over the picture's Underside and Top buttons. | `18-end-review-390` |
| W5 | 22 | The refused email for the second of two refused decks on one order says "The rest of your order goes ahead as ordered." The order's total is $0.00 and nothing is left to go ahead. | `22-email-refused-second-700` |
| W6 | 8 | After Choose a different deck, focus is on the page's body, not on the picked deck's card. | `08-choose-different-*`, taken again after the fix (D-4034); focus shows no ring in a screenshot either way |
| W7 | 2, 3 | "I don't know their size" is the same for "Me, it's my first board" as for a gift, and "What width do you ride?" is asked for a gift. There is no age chart: the guide asks for shoe size and height only. | Taken again, `02-first-board-*`, `03-gift-*` and `06-*` show the fix: a gift asks "What width do they ride?", and the guide says "I don't know the size" |
| W8 | 1 to 3 | At 1280 px, "For: first board Change" in the bar pushes Next onto two lines ("Next: / Trucks"). | Taken again, `02-first-board-1280` and `03-gift-bar-*` show the fix: the For row is a line of its own above the total and Next |

## Items as the list describes them

Items 1, 4 (a width with none in stock is disabled, `04-width-none-in-stock-*`), 6, 9, 11 (the complete takes over the deck-alone line, one printed deck), 12, 14, 15, 17, 19 (the bar stops sticking above a third of the screen; no word broken), 20 (each Edit build keeps its own graphic), 21 and 22's #386 and #389 match the list. #388's notice now names each build (1 of 2, 2 of 2) and marks its line, though both builds' sentences still run on in one paragraph (`22-cart-two-refused-builds-1280`).

## Not taken

- Item 16's drags at 390 px: the touch emulation sends no drag, so `16-poster-title-nose-390` shows the poster turned and enlarged, not moved.
- Items 20 and 22 (the cart and the order's admin screen) at 1280 px only; the emails at 700 px, as a mail client shows them.
- Item 5's brand chip and its Change note at 390 px.

## Files

| File | Item |
| --- | --- |
| `01-blank-start-*`, `01-after-skip-*` | 1: who it's for over the width stage, then Skip, the page left at its top |
| `02-first-board-*` | 2: the guide open for a first board, a shoe size and "I don't know their size" answered |
| `03-gift-*` | 3: the gift's guide, a height answered, the bar's For: a gift and Change, a width picked |
| `04-width-stage-*`, `04-width-none-in-stock-*`, `04-search-decks-*` | 4: counts on three kits, a width with none in stock, Search decks |
| `04-builder-trucks-*` | Main screen: the builder on the trucks step |
| `05-cards-*`, `05-change-clears-1280`, `05-after-new-width-*` | 5: the cards stage, a search, Filters, Change with a deck picked and after (W1) |
| `06-no-stock-nearest-*` | 6: a suggested width with none in stock and the nearest width |
| `07-artwork-*`, `07-deck-scrolled-to-*` | 7: the artwork state, after the upload, the deck scrolled to (W3) |
| `08-choose-different-*`, `08-picked-again-*` | 8: Choose a different deck, then the deck picked again with its art |
| `09-deck-page-artwork-*`, `09-deck-page-plain-*` | 9: Add artwork to this board, and a plain deck's page |
| `10-alone-*` | 10: deck-alone mode, the proof panel, the deck added, the bar's total (W2) |
| `11-*` | 11: the cart with the deck alone, the review, the cart with the complete |
| `12-bare-add-refused-*`, `12-review-*` | 12: Add your artwork at the review; main screen: the review |
| `13-before-upload-*` | 13: the limits, the sharp-print minimum, the tips open |
| `14-*` | 14: drag over, a refused PDF, the thumbnail and progress, the placed upload |
| `15-*` | 15: handles, a corner scale, an Alt turn, Adjust open |
| `16-*` | 16: the poster turned and enlarged, its red band (the title) at the nose and tail, a small logo at the nose with the bare-maple line |
| `17-*` | 17: Preview in 3D, and the board on the trucks step after |
| `18-end-*` | 18: the panel's end at 1280 and 1600 px, the review's end at 390 px (W4) |
| `19-kadence-200-*`, `19-phone-bar-*` | 19: Kadence at 320 px and 200 % text in English and French; main screen: the phone bar |
| `20-*` | 20: two builds with two graphics, Edit build on each |
| `21-email-*` | 21: the approved, refused and waiting emails' settings |
| `22-order-*`, `22-email-*`, `22-cart-two-refused-builds-1280` | 22: refusals on unpaid orders of one and two decks, their emails, the shop's email for two graphics, two refused builds in the cart |
