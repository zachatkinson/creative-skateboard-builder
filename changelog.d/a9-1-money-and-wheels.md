### Fixed

- A `cbuild_guided_start` answer whose wheels end below where they start no longer leaves the guided start with no ready build: the end is left out, so the wheels run from the start up (ROT-D-4).
- A price, a shipping amount or a currency setting past what the plugin can add up (more than eight decimals, or an amount too large to hold) is refused, where it gave a wrong amount: such a part is not offered, the cart keeps the shop's price and the shipping line names no amount (D-4211).
