### Fixed

- ImageMagick writes a print file to the disk itself, and the sRGB profile goes into it there: PHP no longer holds the file three times over, which ended the job for a photo's 600 DPI file in a 256 MB shop. PHP's memory rises about 1 MB whatever the file's size. The file is written under another name and moved into place once whole, so no file half written is ever downloaded (D-3051).

- ImageMagick writes a print file's PNG at the fastest deflate level: a photo's 600 DPI file took over a minute to write, past a background job's 30 seconds, and now takes about 12 seconds and is a fifth larger. The picture is the same (D-3053).

### Changed

- The print file's benchmark makes its file from a photo, as shoppers send, and holds how far PHP's memory rises for each file (docs/BENCHMARK.md, D-3050).
