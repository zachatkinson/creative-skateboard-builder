### Fixed

- **The kit's page keeps a campaign's tags behind a page cache.** WP Super Cache's Tracking Parameters takes `utm_*`, `gclid`, `fbclid` and the like out of the request before WordPress runs, so the kit page sent its visitor on to the Builder page without them. They are now read from the request's own query string (F44, #183, D-585).
