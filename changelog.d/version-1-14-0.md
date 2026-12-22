### Deprecated

- `Admin\Capability::held()`, `Admin\PartSpecs\Refusals` and `Service\Health::since()`, which no code of this release calls, wait for 1.15.0: 1.13.0's container still lists them, by the names its code calls on other objects (D-3899, D-3929). So do the members and classes 1.13.0's code still reaches or its container still lists, each noted where it is.

### Removed

- `Admin\Form\Field`'s thirteen list methods (`listed()`, `words()`, `ordered()`, `distinct()`, `fixed()`, `carries()`, `range()`, `narrow()`, `titled()`, `headed()`, `figures()`, `linking()` and `compact()`), `Admin\Form\Rows::edits()` and `::table()`, which only they read, `Admin\BuildTab\Cards::kinds()` and `::slotLabel()`, and `Abilities\CatalogueCheckAbility::CATEGORY` and `::category()`: only 1.12.0's code called them (ADM-7, ADM-12, W6-10; D-3899, D-3920). The category is `Abilities\AbilityCategory::NAME`.
