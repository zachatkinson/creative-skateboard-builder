### Changed

- The Builder block's kit chooser searches the shop's kits alone, and its sidebar has a toggle to show the kit's name as the page's heading (the 1.6.0 audit's S5-12, D-1292).
- The kit settings document's schema is titled `cbuild_kit_settings`, and the state route's schema says `view.money.currency` is the answer's own `currency` (S5-14, S5-3, D-1292).

### Fixed

- On a shop whose prices WooCommerce writes another way than its settings say, such as one that trims zeros, the total changes at once, rather than counting in one shape and landing in another (S5-13, D-1292).
- A second Copy link, in the review or the QR dialog, and the camera declined a second time, are said again (S9-11).
- Where setting up an AR session fails before it starts, the session ends and the view says it failed, rather than staying open with nothing to end it (S5-11).
