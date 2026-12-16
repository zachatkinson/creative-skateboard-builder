### Removed

- For developers: the files of the fifteen 1.7.0 names that only aliased a moved class, which 1.10.0's services list leaves out and no code of 1.10.0 or 1.11.0 reaches: the eleven `Front\Words\` classes (`AssemblyWords`, `CardWords`, `FindingWords`, `GuideWords`, `LineWords`, `ListWords`, `NameWords`, `PriceWords`, `RefusalWords`, `SpecWords` and `SwapWords`, now `Words\`), `Front\RangeWords` (now `Words\RangeWords`), `Front\StateAnswer\OwnerWords` (now `Words\OwnerWords`) and `Admin\Form\Assets` (now `Admin\Form\KitAssets`) (D-2581, D-3686). `Front\Words`' own delegates stay.
- For developers: `Domain\Graphic\GraphicRetention::due()`, which no code of 1.10.0 or 1.11.0 calls. The purge asks `GraphicKept`, and `endsAt()` stays (D-2507, D-3686).
