### Changed

- The cart's build service is split by job: one class judges a build, one puts its lines in the cart, and one holds the builds taken between the two. `BuildCart` stays as the hooks' one door (the cohesion review's C-63, D-1223).
