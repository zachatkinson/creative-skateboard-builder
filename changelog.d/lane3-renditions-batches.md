### Fixed

- The update step that queues the jobs making resized copies of each drawn part's layer image reads 200 parts a run and keeps its place, so a shop with thousands of drawn parts updates in runs that each end well inside a request, and a run cut short starts again where it stopped (S14-2).
