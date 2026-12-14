### Changed

- A step's cards read their parts' meta in one query when none is cached, not one a part, on a site with no persistent object cache: a cold read of a step's cards asked 16 queries for four parts and 36 for twenty-four (the 1.11.0 audit's ALL-L4-4, D-3500).
