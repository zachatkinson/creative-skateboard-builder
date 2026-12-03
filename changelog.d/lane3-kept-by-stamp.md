### Changed

- For developers: a part's card and its look are kept by one reader, `Adapter\KeptByStamp`, keyed by part and by price context in the object cache and in the parts table alike, and what a price depends on is the `PriceContext` port (D-1119).
