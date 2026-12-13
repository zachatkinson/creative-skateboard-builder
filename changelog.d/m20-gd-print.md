### Fixed

- GD writes a print file to the disk itself, as ImageMagick does, at the fastest deflate level, and the sRGB profile goes into it there: a photo's 600 DPI file took close to a minute under GD and now takes about 12 seconds. The picture is the same and a photo's PNG is about a fifth larger; a JPEG is not changed. The file is written under another name and moved into place once whole (D-3060).
