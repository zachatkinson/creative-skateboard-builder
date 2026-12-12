### Changed

- For developers: the update checks start from 1.9.0, and what 1.9.0's code still reaches or its container lists stays until 1.11.0, each with a note naming the file that holds it (D-2580, D-2584).
- For developers: the 1.7.0 names `Front\Words\AssemblyWords`, `CardWords`, `FindingWords`, `GuideWords`, `LineWords`, `ListWords`, `NameWords`, `PriceWords`, `RefusalWords`, `SpecWords` and `SwapWords`, `Front\RangeWords` and `Front\StateAnswer\OwnerWords` are aliases of their `Words\` classes, and `Admin\Form\Assets` of `Admin\Form\KitAssets`, each with the same members. Their files go in 1.11.0 (D-2581).

### Removed

- For developers: `Order\OrderBoard::STYLES` and `Admin\PartSpecsLayout`'s `STYLES` and `PAIRS`, which 1.9.0's code does not read. The order board's rules are in its stylesheet (`Support\Sheets::BOARD_LAYER` and `ORDER_BOARD`), the Part specs panel's in `admin-part-specs.css`, and the pairs are `SpecsForm::PAIRS` (D-2582).
- For developers: twenty of `Front\Words`' delegates, which 1.9.0's code does not call: `riserLead()`, `finding()`, `problem()`, `delta()`, `change()`, `also()`, `pickedFor()`, `rating()`, `score()`, `boxed()`, `branded()`, `joined()`, `complete()`, `built()`, `swap()`, `swapped()`, `inSentence()`, `wheelsFor()`, `tier()` and `tierLine()`. Each is a method of a `Words\` class (D-2583).
