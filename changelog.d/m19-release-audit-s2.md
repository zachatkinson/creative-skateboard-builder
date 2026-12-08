### Fixed

- Under GD, a host that pins PHP's memory limit has its graphics' pixel cap worked out from that limit, not from WordPress's higher one for image work, which it can't apply, so a large photo is refused in words rather than stopping PHP part way (D-2290).
