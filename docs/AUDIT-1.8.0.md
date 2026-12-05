# Release audit: 1.8.0

The whole codebase at the landed M18 stack, 4 December 2026. As D-1091 sets, the audit read the whole tree, not the milestone's diff. Seven fresh agents read it by area, with the code and the rules and no milestone review, and two fresh verifiers were told to disprove each finding from the code at 8fe28d4b. Where a verifier corrected a finding, the corrected form stands. Of 74 findings raised, 7 were duplicates folded into the finding they repeat and 3 were rejected on the code, which leaves 64 verified: 0 blockers, 18 should-fix and 46 minor.

Every verified finding was fixed in milestone 18, before the tag, as Zach's standing rule asks of minors too (D-1703). Two are fixed in part, each stated where it falls and again under [Open after the tag](#open-after-the-tag): TEST-1, whose second half is milestone 19's by Zach's call (D-2018), and COH-6, whose class stays until 1.9.0 by the audit's own removals rule while one of its notes was left unchanged.

Each dimension's verdict is the code's as it stands on the landed stack at 9730ef8e, by AUDIT.md's rules: **Pass** where every finding in it is fixed, **Pass with notes** where a finding is left in part, and **Fail** where a should-fix stands.

## Contents

- [How it was run](#how-it-was-run)
- [1. DRY and SOLID](#1-dry-and-solid)
- [2. Anti-patterns](#2-anti-patterns)
- [3. Security](#3-security)
- [4. Privacy and data handling](#4-privacy-and-data-handling)
- [5. Accessibility](#5-accessibility)
- [6. Internationalisation](#6-internationalisation)
- [7. SEO](#7-seo)
- [8. Performance](#8-performance)
- [9. Testing](#9-testing)
- [10. Upgrades and compatibility](#10-upgrades-and-compatibility)
- [11. Resilience and error handling](#11-resilience-and-error-handling)
- [12. UX and content](#12-ux-and-content)
- [Rejected and merged](#rejected-and-merged)
- [Counts](#counts)
- [Open after the tag](#open-after-the-tag)
- [For Zach](#for-zach)

## How it was run

The audit read the whole tree at 8fe28d4b, after the milestone's own spec review and auditor (whose findings are in `docs/reviews/M18.md`). Each finding's ID names the area that raised it:

| Prefix | Area |
| --- | --- |
| SEC | Security and privacy |
| UPD | Upgrades, rollback and uninstall |
| PERF | Performance |
| COH | Cohesion in the PHP: one home for each rule, one job a class, hooks that hold no logic |
| UX | UX and content, accessibility, internationalisation and SEO |
| DOCS | The public documents, the changelog and docblocks |
| JS, TEST | Cohesion in the TypeScript, and the tests and mutation runs |

The numbering has gaps where a finding was folded into another or rejected; see [Rejected and merged](#rejected-and-merged).

The audit also ruled which members could be removed, by 1.7.0's `services.json` and `reaches.json`: `Field::ROWS_LIMIT`, `StateAnswer::sizeName()` and `BuilderPage::requested()` go now; `Admin\PartSpecsLayout`, `Admin\Form\Assets`, `PageTitle::base()`, `StateAnswer::size()`, `::label()` and `::text()` and `BuilderPage::sent()` stay until 1.9.0, on D-1838's list (D-2015).

The fixes ran in four groups, each with a block of decision numbers:

| Group | Findings | Decisions |
| --- | --- | --- |
| A, lane 1 | The photo reading: COH-1, COH-2, SEC-2, PERF-3, PERF-4 | D-2012, D-2013, and D-2040 to D-2044 for the mutants on its lines |
| D1, no site | The documents: DOCS-1 to DOCS-14, UPD-3, UPD-4, UPD-6, UPD-8, JS-3, TEST-1's 1.8.0 half | D-2014 to D-2019 |
| D2, no site | Unit tests and Vitest: COH-5, JS-2, JS-4, UPD-9, TEST-1's tests, TEST-2, TEST-3, UX-4 to UX-8, UX-11, UX-13 | D-2020 to D-2025 |
| S, a site | Security, upgrades and performance: SEC-4 to SEC-8, UPD-1, UPD-2, UPD-5, UPD-7, PERF-1, PERF-2, PERF-5. Cohesion and accessibility: COH-3, COH-4, COH-9 to COH-14, COH-16, UX-1 to UX-3, UX-9 | D-2030 to D-2038 and D-2050 to D-2059 |

UPD-11's run of every release is D-2046's, with Zach's calls of 5 December. COH-14 and COH-15 were lane 2's, in D-2010. Each code fix came with a test or gate that failed first, quoted in its commit message, and a deliberate-break run. Each fix commit names its finding ID and its decision.

The measures are in `docs/reviews/M18.md`'s gates, on 9730ef8e.

## 1. DRY and SOLID

What holds: one reading of a photo for the wheels' faces, the parts' colours and a pack's split; one rule for a pack's faces, asked by the 3D view and the Catalogue check alike; every sent ID read by `PostId`. No class is on the size list and the dead-code baseline is empty.

- **COH-1**, should-fix, `src/Adapter/PhotoFaces.php:107`. Reading a photo under the cap and keeping the answer was written three times, each differently, in `PhotoFaces`, `WpWheelPacks` and `WpPartColours` (30 days and logged; an MD5 key and no log; a day and no log). PERF-3's missing file is folded in. Fixed: bb56a44f, `Adapter\PhotoReading` (D-2012).
- **COH-2**, should-fix, `src/Adapter/PhotoGrid.php:62`. A PNG whose header gives no size, held to the cap by its listed size, went on to readers that refuse it, and was logged `unreadable` rather than `unsized`. As the verifier corrected it, D-1090's listed-size fallback and D-1761's JPEG read stay. SEC-3, the uncapped JPEG decode, is folded in. Fixed: bb56a44f (D-2012).
- **COH-3**, should-fix, `src/Order/WorkshopWords.php:212`. `described()` copied `NameWords::built()`, and the "slot: part" pattern was written in four places beside `LineWords::named()`. Fixed: 76d74672, `NameWords::parts()` and `LineWords` alone (D-2050).
- **COH-5**, should-fix, `src/Admin/PartSpecs/PackSave.php:58`. The positive-ID rule was copied in five places, a regression of 1.7.0's COH-10. JS-1 is folded in, with its gate. `TicketPage.php:113` is a count, not an ID. Fixed: 2fef3ad9, every sent ID through `PostId`, `PackMeta`'s copy for the uninstall below the floor held equal to it (D-2020).
- **COH-6**, minor, `src/Admin/PartSpecsLayout.php:30`. A deprecated class with no caller in 1.8.0 and a note saying it goes once the previous release is 1.7.0. Fixed in part: the audit's removals rule keeps it until 1.9.0, as 1.7.0's container lists it, and 19e5fd83 puts it on D-1838's list (D-2015). Its docblock (`:19`, `:33`, `:68`) still says "goes once the previous release is 1.7.0", as do `Admin\Form\Assets` (`:20`) and `Port\Kits::forget()` and `::warm()` (`:67`, `:82`); `RemovalNotesTest` reads "goes in X", not that wording. Milestone 19's.
- **COH-7**, minor, `src/Front/PageTitle.php:33`. `base()` and its static flag were dead. Fixed as ruled: `base()` and `asking()` stay until 1.9.0 with notes that say so, 19e5fd83 (D-2015).
- **COH-8**, minor, `src/Front/StateAnswer.php:343`. Members only 1.6.0 reached, and docblocks saying "goes in 1.8.0". Fixed as ruled: `sizeName()` and `ROWS_LIMIT` removed in 0ecb8dcf (D-2021); `size()`, `label()` and `text()` stay until 1.9.0, and every note names 1.9.0, 19e5fd83 (D-2015).
- **COH-10**, minor, `src/Adapter/WooKits.php:428`. "A public kit" was decided twice. SEC-7's kits half is folded in. Fixed: 7344a4f3 (D-2053).
- **COH-11**, minor, `src/Admin/PartSpecs/HeldSettings.php`. A part's layer, Not offered and rank were read again beside `Adapter\PartMeta`. Fixed: 7b1d0bfa, `Support\PartSettings` (D-2056).
- **COH-13**, minor, `src/Front/StateAnswer/OwnerWords.php`. The cart and the order read the owner's words from the shopper's page. Fixed: 558754d1, `Words\OwnerWords`, with 1.7.0's class asking it until 1.9.0 (D-2055).
- **COH-14**, minor, `src/Domain/Scene/GridSplit.php:79`. A bare 4 for a pack's wheels, and a wheel's name in the sheet built in four places. Fixed: b6ac9dfe, `PackFaces::WHEELS` and `PackColumn::listed()`, made private in 62408af7 (D-2010).
- **COH-16**, minor, `src/Port/Kits.php:35`. `Port\Kits` held three jobs and `WooKits` 583 lines. Fixed as the verifier bounded it, `Kits` kept whole until 1.9.0: 17cfb708, `Port\KitOffers` and `Adapter\WooKitOffers`, which `Kits` extends (D-2051).
- **JS-2**, minor, `assets/src/builder/cart.ts:34`. A third copy of the slot key's rule, with no cap. Fixed: acfda2ad, the script carries any key for the server to judge (D-2023).
- **JS-4**, minor, `src/Front/BuilderPage.php:336`. Dead members with no caller and no reach from 1.7.0. DOCS-5's removals, COH-7's and COH-8's `ROWS_LIMIT` are folded in. Fixed: 0ecb8dcf (D-2021), with the notes in 19e5fd83.

COH-15 is rejected on the code; see [Rejected and merged](#rejected-and-merged).

**Verdict: Pass with notes.** COH-6, a minor, is left in part: three classes' notes name a release already out.

## 2. Anti-patterns

What holds: hooks call services and hold no logic; the browser decides nothing; SQL only in repositories and the installer (the gates).

- **COH-4**, should-fix, `src/Cart/ThumbnailHooks.php:63`. The hook put a kit line's picture together, with the deck-photo rule written twice. Fixed: 9ee361eb, `Cart\LinePicture` (D-2054).
- **COH-9**, minor, `src/Order/PartRowIndent.php:42`. An order item's role was checked inline about ten times. Fixed: 04918f69, `Order\ItemRole` (D-2052).
- **COH-12**, minor, `templates/admin/check.php:85`. The template decided what a check run found, and kept a dead 1.6.0 fallback. Fixed: 9adc8f5b, `Admin\Check\RunResult` and the fallback gone (D-2057). The finding's other half, that the template's count left out the parts kept out on purpose, is rejected on the code: that is the design, and `CheckScreenTest.php:393` holds it.
- **JS-3**, minor, `assets/src/builder/bar.ts:20`. The builder's reaches outside its root (`unclip()`, the custom properties and classes on `<html>`) were not among AUDIT.md's exceptions. Fixed: cafdec27, listed with their decisions, and gate 41 holds them to `tools/outside-root-allowed.txt` (D-2017).

**Verdict: Pass.**

## 3. Security

What holds: every save checks its capability and nonce; the pixel cap on every decode; the updater's HTTPS and checksum. The manifest's signature waits for Zach's key (D-1831).

- **DOCS-1**, should-fix, `docs/SECURITY.md:83`. The walk ended at v1.7.0 under all ten checks. SEC-1, with its gate, is folded in. Fixed: 9b134ea2, a v1.8.0 line under A01 to A10, and gate 40 refuses a version with fewer than ten (D-2014).
- **SEC-2**, minor, `src/Adapter/WpLayerRenditions.php:67`. The renditions job decoded with no pixel cap. Fixed: bb56a44f (D-2012).
- **SEC-4**, minor, `src/Rest/StateRoute.php:250`. The state route and the builder page logged a failure's message on a shopper's request. Fixed: 6aa4c262, the class and code alone (D-2030).
- **SEC-5**, minor, `src/Admin/PartSpecsPanel.php:282`. Part specs checked `edit_products`, which a role limited to its own products holds. Fixed: f99a4125, `edit_post` on the product that owns the part (D-2031).
- **SEC-6**, minor, `tests/Integration/WheelPackTest.php:143`. No case refused a pack's wheels sent without the capability. Fixed: f99a4125 (D-2031).
- **SEC-7**, minor, `src/Adapter/WpBuilderPosts.php:69`. A builder page's visibility was decided two ways, and the state route took a password page once its visitor had typed the password. Fixed: 937679ff, `Support\PublicPost::is()` (D-2032); the kits half is COH-10's.
- **SEC-8**, minor, `src/Front/SaveBuildState.php:57`. Any string in the address was looked up as a saved build. Fixed: a30dcb62, the UUID pattern first (D-2033).

**Verdict: Pass.**

## 4. Privacy and data handling

What holds: 1.8.0 stores nothing about a person; the photo readings and `_cbuild_pack` are the shop's own catalogue, each in PRIVACY.md.

- **DOCS-9**, minor, `docs/PRIVACY.md:41`. A 1.8.0 bullet sat under 1.2.0's heading, and the kit document's keys stopped at 1.5.0. Fixed: effec1b3 (D-2016, D-2019).
- **DOCS-13**, should-fix, `readme.txt:97`. "Products and orders are never touched", though uninstall deletes product meta. Fixed: 65445769.
- **UPD-6**, minor, `src/Install/Uninstaller.php:87`. Under a persistent object cache the transients outlive uninstall, and the comment and PRIVACY.md said otherwise. Fixed by record: effec1b3, the documents corrected, the code unchanged (D-2019).
- **UPD-7**, minor, `src/Install/Uninstaller.php:100`. Uninstall deleted product meta by a fixed list, so a rollback to 1.7.0 then an uninstall kept `_cbuild_pack`. Fixed: ac88ecf7, every `_cbuild_` key, prepared (D-2036).

**Verdict: Pass.**

## 5. Accessibility

What holds: axe on every project; pan's buttons (D-2011); the 3D view with every control off under axe.

- **DOCS-2**, should-fix, `docs/A11Y.md:246`. No 1.8.0 section, results row or script step. UX-10 is folded in. Fixed: 65445769.
- **UX-1**, should-fix, `templates/admin/part-specs.php:157`. The Mixed pack's "Wheels in this pack" search had no accessible name. Fixed: 7c3ad119 (D-2059).
- **UX-2**, minor (should-fix as raised; the verifier corrected it), `templates/admin/part-specs.php:148`. A pack's wheels were put in order only by dragging. Fixed: 663d1c83, Move up and Move down, with the French in ef1779c6 and 04616dad (D-2059).
- **UX-3**, should-fix, `templates/builder/step.php:31`. A width with no deck in stock was dimmed by opacity, 2.19:1 on Storefront. Fixed: b7be5c8d, `--cbuild-muted` (D-2059).
- **UX-9**, minor, `src/Front/BuilderView/ChipsView.php:45`. A chip's name, "Independent, 12", didn't say what 12 counts. Fixed: 1d8eb2d4, with the French plural in f7b134bf (D-2058).

UX-12 is rejected; see [Rejected and merged](#rejected-and-merged).

**Verdict: Pass.**

## 6. Internationalisation

What holds: every string in English and French; counts through `_n()`.

- **UX-4**, minor, `languages/creative-skateboard-builder-fr_CA.po:61`. « magasin » against D-1790's « boutique ». Fixed: 78ae2ed5 and 97e70d24, a glossary rule in the i18n check (D-2025).
- **UX-5**, minor, `src/Admin/BuildTab/Page.php:58`. French used two words each for a kit, a skatepark, a complete, Part specs and a drag. Fixed: 78ae2ed5 and 97e70d24 (D-2024, D-2025).
- **UX-6**, minor, `src/Admin/PackWords.php:41`. A count without `_n()`, and limits written as numbers in strings. Fixed: 5bab4518, `_n()` and `CountsInWordsTest` holding each to its constant (D-2024).

**Verdict: Pass.**

## 7. SEO

What holds: no template change touches robots, canonical or markup. PERF-2's new Lighthouse run on the 3D page first scored 0.85 for SEO, from the fixture page; 476c240c gave the fixture an intro and Quick Look's anchor an ID. No finding.

**Verdict: Pass.**

## 8. Performance

What holds: the photos read in the index job and kept 30 days; the Store API cart looks its builds over once a request (D-2012).

- **PERF-1**, should-fix, `src/Front/SceneView/SceneTextures.php:88`. No query count or benchmark held 1.8.0's reads of part colours and pack faces. Fixed: e51eda80 (the count, cold and warm), 15bcb3b0 (the readings primed together, D-2038) and 68305307 (the benchmark's three shapes, held to 47, 48 and 46 cold, D-2045, Zach 5 Dec).
- **PERF-2**, should-fix, `tools/lhci.sh:18`. Lighthouse never ran a kit that opens in 3D. Fixed: 476c240c, a fourth run on Kadence (D-2038).
- **PERF-4**, minor, `assets/src/builder/three/parts.ts:274`. A split pack's photo was loaded four times. Fixed: bb56a44f, one load an address (D-2012). The audit asked for a promise per address; the shared load keeps its callbacks, since a promise would draw a microtask later.
- **PERF-5**, minor, `src/Front/BuilderPage.php:321`. A failing build was worked out three times a request. Fixed: 74692e39 (D-2037).

PERF-3 is folded into COH-1.

**Verdict: Pass.**

## 9. Testing

What holds: spec cases first; 100 % of the domain's lines and branches; the integration suite in a new order each run (D-1960).

- **TEST-1**, should-fix, `infection.json5:2`. Infection mutates only the lines a unit test runs, and the config said everything was mutated; about 60 classes have under 90 % unit line coverage. Fixed in part, by Zach's call of 4 December: a95fc2fa says what the floor measures (D-2018), and 6b0a32b7 gives `PackMeta`, `PartSlotsOf`, `DrawnParts`, `MeasureWords` and `LayerColumn` unit tests, 296 of 296 mutants killed (D-2022). Sorting every class and `--with-uncovered` are milestone 19's.
- **TEST-2**, minor, CI run 47424051094. Five survivors on the diff lines. Fixed: 6b0a32b7 (D-2022); the photo grid's and cart's equivalents in 5ac7a38e, 1e4a4354, 25bf9746, 656edaa0 and d82c2572 (D-2040 to D-2044).
- **TEST-3**, minor, `tests/js/store.test.ts:135`. `reset()` left ten modules' state behind. Fixed: acfda2ad (D-2023).

**Verdict: Pass with notes.** TEST-1 is left in part, by decision, until milestone 19.

## 10. Upgrades and compatibility

What holds: the update from 1.7.0 in one request; `PreviousReachesTest`, `PreviousContainerTest`, `PreviousMembersTest` and `PreviousTemplateScopesTest` against 1.7.0; `schema_5` recorded as the one drop within 1.x (D-2016).

- **UPD-1**, should-fix, `tests/Integration/RollbackTest.php:31`. The previous schemas were 1.5.0's, and the rollback test sent none of 1.8.0's switches. Fixed: 9158b132, held to the tag by `PreviousSchemasTest` (D-2034).
- **UPD-3**, minor, `docs/DECISIONS.md:17123`. D-1955 said a rollback to 1.7.0 re-adds the columns, and AUDIT.md's "migrations only add" had no exception for `schema_5`. DOCS-14 is folded in. Fixed: effec1b3 (D-2016).
- **UPD-4**, minor, `src/Admin/Form/Field.php:49`. Stale removal notes, and nothing refused one. Fixed: 19e5fd83, `RemovalNotesTest` and D-1838's list (D-2015).
- **UPD-5**, minor, `tests/Integration/UninstallTest.php:93`. The test seeded the dropped column, so its insert failed silently, and seeded nothing of 1.8.0's. Fixed: ac88ecf7 (D-2036).
- **UPD-8**, minor, `src/Install/Migrations/SpecColumnsMigration.php:59`. The comment said the message is logged. Fixed: effec1b3.
- **UPD-9**, minor, `src/Words/ListWords.php:18`. The moved words said `@since 1.7.0`. Fixed: 6b0a32b7, with `ClassSinceTest`'s case (D-2022).
- **UPD-11**, minor, `.github/workflows/ci.yml:187`. `schema_5` changes migrations, and the run from every release was not run or recorded. Fixed by record: D-2046, with 697d57a3 and 497d7ccd. The run found 0.1.0 and 0.2.0 store no specs (#247, closed as out of scope); Zach set the window from 1.0.0 and the release run by risk; the first release run updated live from 1.7.0 alone, and an update from an earlier release is now made deactivated (Zach's option B). No commit names UPD-11.
- **DOCS-4**, should-fix, `src/Support/LayerMeta.php:25`. Notes said "1.8.0 removes" what 1.8.0 keeps. COH-8's and UPD-4's notes are folded in. Fixed: 19e5fd83 and a Deprecated fragment (D-2015).
- **DOCS-5**, should-fix, `src/Admin/Form/Field.php:49`. D-1900's `ROWS_LIMIT` and D-1799's `PageTitle` members were neither removed nor decided again. Fixed: 0ecb8dcf and 19e5fd83 (D-2015, D-2021).

**Verdict: Pass.**

## 11. Resilience and error handling

What holds: a photo the view can't read falls back to plain, logged once; the state route's failure logged once an hour per kind.

- **UPD-2**, should-fix, `src/Install/Migrations/MigrationRunner.php:52`. A failing migration retried hourly for ever, and Site Health never said. Fixed: 5c18dac8, after two failures (D-2035), with the French in f39602ae.

**Verdict: Pass.**

## 12. UX and content

What holds: every problem in the builder ends with what to do (D-1793); "Builder kit" (D-1799).

- **DOCS-3**, should-fix, `readme.txt:134`. The 1.8.0 changelog had one line, and Features said "turn and zoom". Fixed: 65445769.
- **DOCS-6**, minor, `changelog.d/m18-l3-pack-faces.md:7`. A fragment paired the wrong ports and adapters. Fixed: 19e5fd83.
- **DOCS-8**, minor, `changelog.d/m18-l3-shuffled-integration.md`. Test-only fragments, entries said twice and three times, and deprecations under Changed. UPD-10 is folded in. Fixed: 19e5fd83 (D-2015).
- **DOCS-10**, minor, `docs/SETTINGS.md:262`. The 3D settings' place, the option count and "lead time". Fixed: effec1b3.
- **DOCS-11**, minor, `src/Domain/Kit/PostId.php:18`. Docblocks named classes by their old names. Fixed: effec1b3.
- **DOCS-12**, minor, `docs/HOOKS.md:466`. Counts of Site Health tests and a queue group missing from STANDARDS.md. Fixed: effec1b3.
- **UX-7**, minor, `src/Front/SavedBuildForms.php:188`. Two awkward sentences. Fixed: 5bab4518 (D-2024).
- **UX-8**, minor, `src/Admin/SpecProblem.php:42`. Admin refusals with no next step. Fixed: 5bab4518, `SentencesTest` holds each (D-2024).
- **UX-11**, minor, `src/Admin/BuildTab/Page.php:58`. "this kit's Builder block" against the inserter's "Skateboard builder". Fixed: 5bab4518 (D-2024).
- **UX-13**, minor, `src/Admin/Settings/ProblemWords.php:44`. "Enter" against "type", and "Add chart" against "Add a chart". Fixed: 5bab4518, with the test's name in 7aff613e (D-2024).

DOCS-7 is rejected; see [Rejected and merged](#rejected-and-merged).

**Verdict: Pass.**

## Rejected and merged

Rejected on the code by the verifiers, and not counted:

- **COH-15**, minor, `src/Admin/PartSpecs/PackSave.php:71`. Send the Mixed pack card's write through the `WheelPacks` port. The port loads a fresh copy and saves it, so the admin save would save the product twice, and `save_post` and `woocommerce_update_product` would fire twice (WooCommerce 11.3.1, `class-wc-product-data-store-cpt.php:401`). Lane 2 confirmed it with a test, `PackSaveTest::test_one_admin_save_of_the_card_saves_the_product_once`, red at 2 saves where 1 was expected with the card writing through the port: f08a1477 (D-2010).
- **DOCS-7**, should-fix as raised. Delete three process fragments. The changelog has long listed developer tooling; at most it is marked "For developers:", as those three are.
- **UX-12**, minor. The refused row's stripe at 2.64:1 on a dark theme. The row carries its problem as text, so WCAG 1.4.11 doesn't apply to the stripe.

Duplicates, each folded into the finding kept: SEC-1 into DOCS-1, UX-10 into DOCS-2, UPD-10 into DOCS-8, DOCS-14 into UPD-3, PERF-3 into COH-1, SEC-3 into COH-2, and JS-1 into COH-5. In part: COH-8's and UPD-4's notes into DOCS-4; SEC-7's kits half into COH-10; DOCS-5's, COH-7's and COH-8's removals into JS-4.

## Counts

| Outcome | Should-fix | Minor | Total |
| --- | --- | --- | --- |
| Fixed | 17 | 45 | 62 |
| Fixed in part (TEST-1, COH-6) | 1 | 1 | 2 |
| **Verified findings** | **18** | **46** | **64** |
| Rejected (COH-15, DOCS-7, UX-12) | 1 | 2 | 3 |
| Duplicates folded in | 2 | 5 | 7 |

## Open after the tag

| Item | Status | Owner | When |
| --- | --- | --- | --- |
| TEST-1 | The floor's scope is recorded (D-2018); every class sorted and `--with-uncovered` on | Milestone 19 | 1.9.0 |
| COH-6 | `PartSpecsLayout`, `Form\Assets` and `Kits::forget()` and `::warm()` still say they go once the previous release is 1.7.0; the classes and members go in 1.9.0 (D-1838, D-2015) | Milestone 19 | 1.9.0 |
| The 1.9.0 removals | D-1838's list, `Words`' 1.7.0 aliases (D-2001), `StateAnswer\OwnerWords` (D-2055), `Kits`' offers (D-2051), `check.php`'s `@var` (D-2057) | Milestone 19 | 1.9.0 |
| The signed manifest | Waits for Zach's signing key (D-1831) | Zach | Open |
| The screen reader passes | 1.0.0's, 1.7.0's and 1.8.0's, owed (A11Y.md) | Zach | Open |

## For Zach

Each needs his decision or his time rather than code. The calls below were decided, recorded and flagged under his standing approval.

1. **The signed manifest** waits for his signing key (D-1831).
2. **The screen reader passes and the hallway test** for 1.8.0, with 1.0.0's and 1.7.0's (A11Y.md, step 20 new).
3. **Calls he made during the audit:** Infection's floor scope (D-2018, 4 Dec); the 3D shapes' query caps as measured (D-2045, 5 Dec); updates supported from 1.0.0, the release run by risk, and an update from before the previous release made deactivated (D-2046, 5 Dec).
4. **Calls recorded for him to see:**
   - COH-15 rejected: the Mixed pack card writes on the product WooCommerce saves (D-2010).
   - COH-12 in part rejected: a run that found only parts kept out says "nothing to fix" above their list (D-2057).
   - Transients under a persistent object cache lapse on their own after uninstall; the code is unchanged (D-2019).
   - The French glossary: one word each for a kit, a skatepark, a complete, Part specs and a drag (D-2025).
