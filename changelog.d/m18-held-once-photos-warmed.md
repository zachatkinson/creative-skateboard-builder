### Changed

- The Store API's cart answer checks each build in the cart once, where it checked the whole cart again for each build's line (D-2012).
- The 3D view's part colours and wheel faces are read from the parts' photos when a product is saved, so a shopper's request reads what was kept. Every answer is kept 30 days (D-2012).
- A part photo whose file is missing or offloaded is noted once in the log and not looked for again within the hour (D-2012).
- A wheel pack's photo, drawn on its four wheels, is loaded once in the 3D view (D-2012).
- For developers: `Cart\HeldSentences::refusal()` decides what the Store API's check of a kit's line raises, as a `Cart\HeldRefusal`. `Service\PartPhotos` reads the parts' photos in the index job, and `Adapter\PhotoReading` is the one way a part's photo is read, kept and logged.

### Fixed

- A layer image over the pixel cap is no longer handed to the image editor for its renditions: none is made, and it is logged once (D-2012).
- A part photo whose file gives no size and that no library reads is logged as of no known size, not as unreadable (D-2012).
