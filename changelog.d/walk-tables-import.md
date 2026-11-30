### Changed

- **An import's check is one step.** While a file waits, the page shows what it would change and nothing else: the file's form comes back once the file is imported or discarded. "Put the file away" is now **Discard the file**, and each row that cannot be read names its part (D-795).
- **A chart's deck range names its unit,** "Deck range (in)", as every other measure does, and the spec table's form without a script speaks of rows, as its rows are headed (D-797).

### Fixed

- **The builder's links, Next and Add to cart no longer warn in the browser's console** that `preventDefault()` was used without `withSyncEvent()`, which WordPress says will stop working (D-794).
