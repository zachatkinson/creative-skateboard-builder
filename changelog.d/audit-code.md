### Changed

- **Offer in the builder again offers 100 parts a press.** Where more are picked, the first 100 are offered and the page says how many were left for the next press, so one request never saves thousands of products. `cbuild_parts[]` takes 100 at most (D-803).
- **A wheel texture from `cbuild_scene` is drawn.** Where a plugin gives the wheels a texture of its own and leaves their face as the photo gave it, the 3D view draws the texture, not the photo (D-806).

### Fixed

- **Each row's menu in the admin's lists and tables is named by its row,** "Actions for Independent", so a screen reader tells them apart (D-801).
- **The units after the Build tab's fields are in the shop's language,** "po" for inches in French (D-802).
