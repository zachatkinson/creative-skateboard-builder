### Changed

- A shopper's graphic may have up to 50 megapixels and 25 MB by default, where it was 30 and 10. A deck is about 1 to 3.75, so a filled photo prints only the strip its length covers: a 4:3 photo reaches about 249 DPI at 50 megapixels, where 30 gave about 193. A shop that saved Largest file or Most pixels keeps its value; only a shop that never saved them gets the new defaults. Under GD the memory still holds the pixels lower, as before (D-3080).
- A shopper's JPEG is saved again at its own quality, never above 92 nor below 70, where ImageMagick saves it, so a phone's photo at 80 comes back no larger than it was sent. Under GD, which can't read the quality, it is saved at 92 as before. PNGs, the display copy and the print file are unchanged (D-3081).
