### Fixed

- In Firefox, about one page load in a thousand left the builder half started: its script ran after the page's interactive parts had started without it, so the builder never marked itself ready. The builder's script now runs before every other script module on the page (#93, D-2080).
