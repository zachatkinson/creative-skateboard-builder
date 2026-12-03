### Changed

- For developers: the builder's stylesheet is split into one partial per piece under `assets/src/builder/style/`, and `npm run check` refuses a stylesheet over 600 lines, as it does a TypeScript module. The built CSS is unchanged (D-1296).
