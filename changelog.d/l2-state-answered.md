### Fixed

- Tests: the board's turn-over tests wait for the builder to be ready and for the ready build's own answer before they look for the review, so a slow answer under load cannot fail them (#227).
