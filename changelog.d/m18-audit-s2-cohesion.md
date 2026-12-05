### Changed

- For developers: a part is said with its slot by `Words\LineWords::named()` alone, and a build's parts are joined by `Words\NameWords::parts()`, which the builder's description and the workshop's both say (COH-3, D-2050).
- For developers: an order item's role is asked of `Order\ItemRole`, which ten readers of an order each asked for themselves (COH-9, D-2052).
- For developers: `Adapter\WooKits::isPublic()` asks `publicOf()`, so what makes a kit public is said once (COH-10, D-2053).
- For developers: the owner's slot labels, preset names and texts are `Words\OwnerWords`, which the carts and the order read; `Front\StateAnswer\OwnerWords` is deprecated, asks it, and goes in 1.9.0 (COH-13, D-2055).
- For developers: a kit line's cart picture is put together by `Cart\LinePicture`, which reads the deck's photo once; `Cart\ThumbnailHooks` passes its filters on (COH-4, D-2054).
- For developers: a part's layer, "Not offered in the builder" box and rank are read from its meta by `Support\PartSettings`, which the Part specs panel and the builder's adapter both ask (COH-11, D-2056).
- For developers: what the kits' slots offer is `Port\KitOffers`, answered by `Adapter\WooKitOffers`; `Port\Kits` extends it and keeps every method 1.7.0 calls until 1.9.0, and the kit editor's preset and notes checks take the narrower port (COH-16, D-2051).
- For developers: what a check run found is said by `Admin\Check\RunResult`, which the Check tab's template asked of the lists itself; the dead 1.6.0 fallback for `$offered` is gone (COH-12, D-2057).
