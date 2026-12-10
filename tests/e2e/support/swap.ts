/**
 * One of a pick's smart swaps, for a browser test (#135, D-397), and never the card's way to the graphic's upload.
 *
 * The upload's link shares the swaps' line and their class, `cbuild-swap cbuild-card__upload`, for their look
 * (templates/builder/step.php; #295, D-2736). It is hidden where the deck takes no graphic, so a count of
 * `.cbuild-swap` took it in wherever it was in the page (D-2812), and `:visible` would take it in again the day it
 * shows. A test says "a swap" with this, and adds `:visible` where it means a swap shown.
 */
export const SWAP = '.cbuild-swap:not(.cbuild-card__upload)';
