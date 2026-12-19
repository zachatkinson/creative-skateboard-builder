### Fixed

- On the page Edit build opens, a second build in the cart that had lost one of its parts is taken out with its notice again, and the cart is looked over once, not twice (the 1.12.0 diff audit, D-3750).
- A Store API request that carries an edited build in its own address says that build's refusal with its words, not an empty message (the 1.12.0 diff audit, D-3750).
- The graphic emails sent as plain text keep an apostrophe: the refusal read "The shop cant print your graphic" (D-3760).
- The refused graphic email says once what became of the deck's price, in the deck's line in the order's details (the 1.12.0 diff audit, D-3761).
