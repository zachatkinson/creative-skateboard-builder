### Fixed

- On a site with a persistent object cache, the 3D view's photos whose readings the cache no longer holds have their posts and meta read together, in two queries, not two a photo (D-2070).
- On a site with a persistent object cache, uninstall deletes the photo readings of the 3D view, each part's colour, each pack's split and each wheel's face, from the cache as well (D-2071).
