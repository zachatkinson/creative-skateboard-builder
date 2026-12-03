### Changed

- For developers: a release adds no method that its code calls on an object of a class the previous release shipped. PHPStan's `PreviousMethodsRule` checks this against the previous release's classes, and it shares the boot-only list with `PreviousMembersTest` in `tests/Fixtures/previous-release/boot-only.json` (D-1352).
- For developers: `Fields::span()` and `::keyed()` move to `Domain\Kit\RowSpan::of()` and `KeyedFields::of()`, `Board::wheelSide()` to `Domain\Picture\WheelSide::of()`, and `SavedBuild::toArray()` to `KeptBuild::write()` (D-1352).
- For developers: `members.json` records public members alone, and the four reaches that exposed move: `Switches::on()` to `BuildTab\SwitchBox::value()`, `Sentences::ids()` to `Admin\IdList::of()`, `Field::ROWS` to `Form\RowsType::NAME` and `MyBuildsView::prime()` to `Front\BuildPartsMeta::prime()` (D-1352).
- For developers: `tools/upgrade/calls.php` reads a member named with a keyword, such as `print()` or `for()`, so `members.json` lists every public member 1.6.0 had (D-1352).
- For developers: `CheckFinding::isSceneOnly()` is now `Service\SceneOnly::is()` (D-1352).
- For developers: `npm run upgrade` measures which of the previous release's classes the admin, cron, WP-CLI, update, queue and REST requests load before the files are swapped. A class none of them loads, listed in `never-loaded.json`, may gain methods, and the run fails once a request loads it (D-1352).
- For developers: `OrderBuilds::sold()` is now `Service\SoldBuild::of()` (D-1352).
- For developers: `LayerCheck::needs()` is now `Service\LayerNeeds::of()`, which `SpecImport` takes as an optional last constructor argument (D-1352).
- For developers: `PartLayers::allNamed()` moves to a port of its own, `Port\NamedLayers`, which `WooPartLayers` implements and `SpecImport::withLayers()` takes as an optional third argument (D-1352).
- For developers: the erasure marks move to a port of their own, `Port\ErasureMarks`, and `SavedBuilds::erase()` and `erasedSince()` to `Service\ErasedBuilds::erase()` and `since()`. `PrivacyHooks` and `SavedBuildHooks` take it as an optional last constructor argument (D-1352).
- For developers: `Money::decimals()` is gone from the port; `Service\ShopDecimals::of()` reads the decimals from `Money::settings()` (D-1352).
