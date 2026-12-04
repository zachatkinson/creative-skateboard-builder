### Added

- The 3D view's hanger, bolts' heads and bearings take the colour their parts' photos show: the server reads each featured photo and names its metal raw, black or gold, or keeps its colour. The baseplate is drawn as raw metal. The state route's scene carries each colour and its finish, and the bearings the build counts (L3-3, L3-4, D-1953).

### Changed

- For developers: `view.scene` gains `trucks.finish`, `trucks.baseplate.color`, `bolts.color`, `bolts.finish` and `bearings`, and `trucks.color` is the hanger's colour from its photo. The new port `Port\PartColours` has the adapter `Adapter\WpPartColours`, and `Adapter\PhotoGrid` reads a photo into samples for it and for the wheels' faces.
