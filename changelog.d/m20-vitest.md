### Fixed

- For developers: three Vitest tests no longer run past Vitest's 5 s on a busy machine. The builder's stylesheet is compiled once a run in Vitest's global setup, not by `npx sass` inside each case (#307, #312, D-2795), and the test of a mesh's faces walks a tree of boxes rather than trying every triangle for every ray (#305, D-2796).
