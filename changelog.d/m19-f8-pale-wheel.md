### Fixed

- The 3D view reads a pale wheel's photo: a soft shadow under the wheel no longer counts against its roundness, a pale wheel's tread is read from its pale samples, not its print, and on a cut-out only clear samples are its ground. Blotto's White 53 gets its face and a cream tread; the gel wheels read as before. The wheel face and pack split readers are the second, so a photo 1.8.0 refused is read again with the update (#266, D-2195).
- A wheel whose photo gives no face is drawn plain in 3D, in the view's wheel colour, not with the flat picture's side view wrapped round it. `view.scene.wheels.texture` is null unless `cbuild_scene` gives one (#266, D-2196).

### Added

- The Catalogue check names each wheel a kit offers whose photo gives the 3D view no face, with why and what photo gives one: `wheel_face_refused`, under "Plain wheel faces in 3D" with the packs, which that list was named for ("Packs with plain faces" before), and not a thing to fix (#266, D-2197).
