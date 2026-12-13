### Fixed

- ImageMagick writes a print file to the disk itself, and the sRGB profile goes into it there: PHP no longer holds the file three times over, which ended the job for a photo's 600 DPI file in a 256 MB shop. PHP's memory rises about 1 MB whatever the file's size. The file is written under another name and moved into place once whole, so no file half written is ever downloaded (D-3051).
- ImageMagick writes a print file's PNG at the fastest deflate level: a photo's 600 DPI file took over a minute to write, past a background job's 30 seconds, and now takes about 12 seconds and is a fifth larger. The picture is the same (D-3053).
- A print file larger than the server lets ImageMagick draw is refused before it is drawn, and the order's note says which limit it is past and what to ask the host, where it said only that the file could not be read or written. Debian 12's and Ubuntu 24.04's ImageMagick 6 takes 16,000 pixels a side, and a 600 DPI file is 19,650 tall. Site Health gains a test, `cbuild_graphic_print`, with the numbers (D-3052).
- Adding a build with the shopper's own graphic to the cart works the build out once for the graphic, where it did three times: 42 queries in place of 56 on a seven-part build, and 57 in place of 71 for a process's first add (D-3054, D-3059).
- A placement in the graphic editor reads the one deck it names, where it worked the whole build out: on a kit of 2,000 parts a drag's placement takes about 5 ms and one query, where it took 54 to 81 ms and eight, against the editor's 150 ms beat (D-3055).

### Changed

- The benchmarks run with orders in WooCommerce's own tables, as a new shop has them, and the graphics' purge is held to 17 queries a graphic there, where it was 13 with orders as posts (D-3056). Three single cold requests of the state route's benchmark are each the median of three (D-3057).
- docs/SETTINGS.md says that a shop that prints photos should raise the largest file's size, with the numbers (D-3058).
- The print file's benchmark makes its file from a photo, as shoppers send, and holds how far PHP's memory rises for each file (docs/BENCHMARK.md, D-3050).
