### Fixed

- For developers: a browser test of the Build tab or of the admin kit that fails after its save no longer leaves its change for the tests after it. The Build tab's kit and the admin kit's fixture are written again before each test (ALL-K-3, D-3000), and each admin test's save waits for the page that answers it (TEST-4, D-3001).
- For developers: the cart's browser test of Edit build reads that the build in the cart is the one saved, by its identifier, where it read a count that was true before the save (ALL-M-1, D-3004).
- For developers: the browser tests' fixture takes off what a stopped run left on a lane's site: the shop's settings, the tests' notes, each kit's documents, each part's own meta and stray products (ALL-M-2, D-3003).
