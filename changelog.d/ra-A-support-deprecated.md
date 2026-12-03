### Deprecated

- For developers: four Support classes that read a product's stored settings are deprecated, and 1.8.0 removes them. `Support\LayerMeta` reads through `Adapter\PartMeta` and `Domain\Picture\DrawnLayer`, `Support\PartRank` through `Adapter\PartMeta` and `Domain\Kit\RankText`, `Support\NotOffered` through `Adapter\PartMeta` and `Domain\Kit\KeptOut`, and `Support\StoredKit` through `Adapter\KitDocuments` and `Domain\Kit\StoredDocument` (the 1.6.0 audit's S2-18, D-1631).
