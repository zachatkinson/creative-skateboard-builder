### Fixed

- The domain's path-coverage run measures the domain alone from its start, and the photo readers find a photo's ground in one call a grid, so `composer test:coverage` takes about a minute and a half where it took nearly eight, and CI's static job ends inside its limit (D-2013).
