### Removed

- What 1.14.0's container no longer lists, as it names each nowhere but in its own file (D-4119, D-3686): `Admin\BuildTab\Guides`, `Admin\Capability`, `Admin\PartSpecsLayout`, `Admin\PartSpecs\Refusals`, `Domain\Graphic\GraphicRoom`, `Hooks\CliHooks`, `Support\LayerMeta`, `Support\PartRank` and `Support\StoredKit`. Their homes are `WheelGuideCard`, `Support\StaffCapability`, `PartRefusals`, `Hooks\CliCommands`, `Adapter\PartMeta` and `Adapter\KitDocuments`.
- What only 1.13.0's code reached (D-208, D-4124): `Front\BuilderView\ForQuestion`, `Front\BuilderView\WidthAsked`, `Order\BoardForOrder` and `Cart\KitLineEntries`, whose home is `Cart\BuildLineEntries`; `Admin\Settings\PrintTermFields::summary()` and `::problem()`, whose homes are `PrintSummary::of()` and `PrintProblemWords::of()`; `Cart\BoardForHooks::posted()`, `Front\BoardFor::KEY` and `::kept()`, `Support\BoardForKeys::REQUEST`, `Front\LinkAdded::boardFor()`, and `Front\ArtworkStartAnswer::SIMPLE` and `::VARIABLE`, whose values `DeckPageForm` holds.

### Deprecated

- What 1.14.0's code still reaches, or its container still lists, waits for 1.16.0, each noted where it is (D-3686). `Domain\Kit\BuildTerms`' rate and proxy members are no longer kept for a previous release, and stay as its own read of the two settings (D-4120).
