### Removed

- `CheckScreen::kinds()`, `SpecTablesScreen::charts()` and `::adding()`, `BuildCart::charged()` and `KitEditor::keyFrom()`, kept for the previous release's container and called by tests alone since it pins only the calls 1.6.0 makes from outside a class (C-57). Their homes are `Check\FindingsTable`, `SpecTables\ChartList`, `SpecTables\ChartForms`, `CartPricing` and `KitEditor\SlotsDocument`. `ImportScreen::steps()` is private.
