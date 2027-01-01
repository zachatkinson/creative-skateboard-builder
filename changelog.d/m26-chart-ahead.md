### Fixed

- The sizing chart opens at once on the first press of "I don't know" on hosts that add `Vary: Cookie` to every answer and on pages whose scripts set cookies after load: the builder asks for the chart ahead itself and keeps its answer for the minute, in place of the page's `<link rel="prefetch">`, which the browser could not reuse there (#445).

### Deprecated

- `Front\ChartAhead`, and `Front\ChartRoute::offered()`, `::keeps()` and `::of()`, which only it reads: the builder page no longer writes the prefetch link. 1.15.0's code still calls `ChartAhead::link()`, so each waits for 1.17.0 (D-4278).
