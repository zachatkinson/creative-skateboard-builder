### Removed

- For developers: what 1.7.0 kept only for 1.6.0's code, now that the previous release is 1.7.0 (L3-8, D-1956): `Port\Kits::decimals()` (D-1581); each service that checks fit now requires the shop's one engine, `Service\ShopFit` (D-1630); the string arrays kept beside the domain's enums: `ShelfAsk::SORTS`, `KitSettings::OPENS`, `KitLayout::SIDES`, `SIZES`, `SEARCHES` and `MOTIONS`, and `BuildTerms::ORDERS` (D-1632).
