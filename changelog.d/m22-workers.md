### Changed

- For developers: every CI browser shard but WebKit's runs two sites and two Playwright workers, one a site, where only chromium-desktop's did; WebKit's keep one and get a fourth shard on desktop and phone, and the shard counts are planned again (D-3766, D-3788).
