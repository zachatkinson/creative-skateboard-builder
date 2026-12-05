### Added

- In the 3D view, each wheel of a pack of four takes its own face: from the wheels listed in the pack, from four gallery photos where the pack is ticked as mixed, or from the pack's photo where it shows the four wheels in a square or a row (L3-5, D-1954).

### Changed

- For developers: `view.scene`'s wheels gain `faces`, the four faces of a wheel pack, each with its photo's address, its box in ten-thousandths of the photo's width and height and its tread's colour, and empty for wheels that are no pack. The new ports `Port\WheelPacks`, which wheels a pack lists, and `Port\WheelPackFaces`, the faces its photos give, have the adapters `Adapter\WooWheelPacks` and `Adapter\WpWheelPacks`.
