### Fixed

- An update from 1.6.0 no longer fails a composed picture job that was still running in the background. The job stopped on a stored setting's name that 1.6.0's code lacked (D-1351).

### Changed

- For developers: a release adds no constant and no static method to a class the previous release shipped. `PreviousMembersTest` checks this against the previous release's classes, which `tools/upgrade/calls.php` writes to `tests/Fixtures/previous-release/members.json` (D-1351).
- For developers: the names this release added move to new classes, `Support\StoredNames` (the picture failure and erased-builds options), `Rest\RestNamespace`, `Support\UuidPattern` and `Service\PictureHealth` (D-1351).
- For developers: the static methods this release added to the admin's classes move to new classes, each with one job: `Admin\UnitLabel::of()` (was `Labels::labelled()`), `Admin\SpecProblem::sentence()` (was `Sentences::specProblem()`), `Service\ThingsToFix::among()` (was `Health::toFix()`) and `Admin\BuildTab\AssemblyFields` (the Assembly card's field descriptions, `label()`, `note()` and `timeLabel()`). `SiteTime::day()` moves into `SpecTables\ChartList`, its one caller (D-1351).
- For developers: the domain's new static methods move to new classes, each with one job: `Domain\Pricing\PartCost::of()` (was `Pricer::cost()`), `Domain\Rule\BearingSlot::filled()` (was `BearingRule::fills()`) and `Domain\Saved\KeptBuild::read()` (was `SavedBuild::fromArray()`, with the kept time's format). `Pricer` and `BearingRule` keep every member 1.6.0 had (D-1351).
- For developers: `Support\Cast::id()` moves to `Support\PositiveId::of()`, a class of its own, and `PreviousMembersTest` lists no reach still to move (D-1351).
- For developers: `BuildLink::requested()` and `BuildLink::sent()` move to `Front\RequestedBuild::link()` and `::sent()`, and `Words::between()` to `Front\RangeWords::of()` (D-1351).
- For developers: `PreviousMembersTest` also reads a callback, `array( Name::class, 'method' )`, as the static call it makes later (D-1351).
- For developers: the order lines' keys move to `Order\LineKeys`, `OrderLines::kitOf()` to `Order\PartKitItem::of()` and `WorkshopView::label()` to `Order\OrderSlotLabel::of()` (D-1351).
- For developers: `Labels::specNamed()` and `::valueNamed()` move to `Admin\SpecByName::label()` and `::value()`, and `CheckFinding::parts()` to `Service\FindingParts::count()` (D-1351).
- For developers: the Build tab's cards' titles move to `Admin\BuildTab\CardTitles::of()`, the new control labels to `ControlLabels`, the notices' fields to `NoticeFields`, `Save::fromPost()` and `::kept()` to `PostedTab::read()` and `KeptRefusal::take()`, and the save's own notices to `SaveNotices`. `PreviousMembersTest` owes nothing (D-1351).
