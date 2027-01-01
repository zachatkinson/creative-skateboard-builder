### Fixed

- A part changed while the background index was working through its jobs could be indexed again with its old specs, so the cart judged a build on specs the shop had changed: each part's job now reads the part as the shop holds it (#449).
