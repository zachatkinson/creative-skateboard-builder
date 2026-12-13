### Fixed

- For developers: a browser test of the Build tab or of the admin kit that fails after its save no longer leaves its change for the tests after it. The Build tab's kit and the admin kit's fixture are written again before each test (ALL-K-3, D-3000), and each admin test's save waits for the page that answers it (TEST-4, D-3001).
- For developers: the cart's browser test of Edit build reads that the build in the cart is the one saved, by its identifier, where it read a count that was true before the save (ALL-M-1, D-3004).
- For developers: the browser tests' fixture takes off what a stopped run left on a lane's site: the shop's settings, the tests' notes, each kit's documents, each part's own meta and stray products (ALL-M-2, D-3003).
- For developers: an AR browser test waits for the board's model before it looks for the button (TEST-1, D-3002), and a layout-shift test waits for the builder's pictures and moves where it waited a second (TEST-3, D-3007).
- For developers: a browser test that uploads a graphic or makes an order deletes it after (UX-9, ALL-M-6, ALL-M-9, D-3005, D-3006), and the tests' own options are named outside the plugin's prefix, so the zip's lifecycle runs on a lane's site (ALL-M-8, D-3009).
- For developers: fifteen minor findings about the browser tests are fixed (D-3008), and the French editor test no longer races the upload (D-3010).
