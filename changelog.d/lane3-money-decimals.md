### Changed

- For developers: `Service\ShopDecimals::of()` gives the shop's decimals, from the shop's money. Nothing in this release calls `Port\Kits::decimals()`, which asks it and stays `@api` for 1.6.0's code until 1.8.0 (D-1131, D-1352, D-1581).
