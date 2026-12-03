### Fixed

- An update from 1.6.0 no longer leaves a page drawn across it broken: the builder keeps its layout classes, My builds shows no compare beside a single build and no warning, and the Catalogue check and the order's Build box draw their lists, where 1.6.0's code includes this release's template. A unit test holds each template to the variables the previous release's code gives it (the second pass's FRONT-1 and FRONT-2, D-1611).
