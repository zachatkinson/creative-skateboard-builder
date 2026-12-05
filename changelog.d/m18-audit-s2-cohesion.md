### Changed

- For developers: a part is said with its slot by `Words\LineWords::named()` alone, and a build's parts are joined by `Words\NameWords::parts()`, which the builder's description and the workshop's both say (COH-3, D-2050).
- For developers: an order item's role is asked of `Order\ItemRole`, which ten readers of an order each asked for themselves (COH-9, D-2052).
- For developers: `Adapter\WooKits::isPublic()` asks `publicOf()`, so what makes a kit public is said once (COH-10, D-2053).
- For developers: the owner's slot labels, preset names and texts are `Words\OwnerWords`, which the carts and the order read; `Front\StateAnswer\OwnerWords` is deprecated, asks it, and goes in 1.9.0 (COH-13, D-2055).
- For developers: a kit line's cart picture is put together by `Cart\LinePicture`, which reads the deck's photo once; `Cart\ThumbnailHooks` passes its filters on (COH-4, D-2054).
