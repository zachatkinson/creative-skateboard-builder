# Release audit: 1.7.0

The whole codebase at the landed M17 stack, 3 December 2026. As D-1091 sets, the audit read the whole tree, not the milestone's diff. Fresh agents read it by area, with the code and the rules and no milestone review, and a second fresh agent was told to disprove each finding from the code at 9aaf2d6d. Where the two disagreed, the verifier's verdict and severity stand. 105 findings were verified: 0 blockers, 25 should-fix and 80 minor.

Every should-fix and every minor was fixed in milestone 17, before the tag. Zach's standing rule is that minors are fixed too (D-1703). Four exceptions are stated where they fall and again under [Open after the tag](#open-after-the-tag): PERF-5's benchmark section waits on a quiet-machine run before the tag, SPEC-11 rides on that run and has no commit of its own, SPEC-12 was fixed in part, and SPEC-23's flakes were investigated but not fixed.

Each dimension's verdict is the code's as it stands on the landed stack, by AUDIT.md's rules: **Pass** where every finding in it is fixed, **Pass with notes** where only a minor is left in part, and **Fail** where a should-fix stands.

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
- [Counts](#counts)
- [Open after the tag](#open-after-the-tag)
- [For Zach](#for-zach)

## How it was run

The audit read the whole tree on the landed M17 stack, after the milestone's second pass and walkthrough. Each finding's ID names the area that raised it:

| Prefix | Area |
| --- | --- |
| SPEC | What M17's plan (`docs/reviews/M17.md`) and the 1.6.0 audit placed in the milestone, against what was built |
| DIFF | The milestone's own changes, across the dimensions |
| SEC | Security and privacy |
| UPD | Upgrades, rollback and uninstall |
| PERF | Performance |
| UX | UX and content, accessibility and internationalisation |
| DOCS | The public documents, the changelog and docblocks |
| COH | Cohesion: one home for each rule, and hooks that hold no logic |

The numbering has gaps (DIFF-8, UPD-5, UX-11): those IDs are not among the verified findings.

The fixes ran in five groups, each on its own tree and lane, with a block of decision numbers so that none clashed:

| Group | Findings | Decisions |
| --- | --- | --- |
| A | Documents, the API snapshot, the plan's records (SPEC-1, SPEC-3, SPEC-20 to SPEC-22, SPEC-24, the DOCS findings, and the privacy and security documents) | D-1700 to D-1707 |
| B | The domain's shared rules and cohesion (SPEC-4 to SPEC-6, SPEC-10, SPEC-12, DIFF-4, DIFF-5, the COH findings) | D-1730 to D-1743 |
| C | The updater, images, upgrades, privacy code and performance (SPEC-2, SPEC-7 to SPEC-9, DIFF-1 to DIFF-3, DIFF-6, the SEC code findings, the UPD findings, the PERF findings) | D-1760 to D-1778 |
| D | Copy, accessibility and French (SPEC-13 to SPEC-16, DIFF-9, the UX findings, SEC-12, DOCS-4, DOCS-12) | D-1790 to D-1807 |
| E | What was left: SPEC-17, SPEC-18, SPEC-23 and the placed items under SPEC-19 | D-1820 to D-1830 |

The lead's decisions at the landing are D-1660 to D-1664: among them, the two query regressions the merges made, which CI caught (D-1663, D-1664). Each code fix came with a test or gate that failed first, quoted in its commit message, and a deliberate-break run. Each fix commit names its finding ID and its decision. The walkthrough before the reviews found three defects, WALK-1 to WALK-3, listed under [12. UX and content](#12-ux-and-content).

The measures, from `docs/reviews/M17.md`'s gates on f069cf34, lanes 1 and 2:

| Measure | Result |
| --- | --- |
| `composer check` | Passed: PHPCS, PHPStan (level 9, the domain at 10, dead code and cognitive complexity), deptrac, the gates, unit tests and the API snapshot (477 entries) |
| Unit tests | 3,113 tests, 21,059 assertions |
| Domain coverage | 100 % of lines (2,251) and branches (2,271) in `src/Domain`, Xdebug path coverage |
| Integration | 1,076 tests, 16 skipped, on lane 1; the object-cache variant 1,025 OK on group C's stack |
| Vitest and `npm run check` | Passed |
| Budgets | The store 11,810 B of 15,360 B; styles 8,486 B of 10,240 B; 3D 147,857 B and 3D with AR 160,736 B gzipped of 204,800 B; QR 3,750 B; the heaviest admin page 135,316 B of 174,080 B |
| Benchmarks | Query counts within budget on lane 2: the state route 44 cold and 20 warm, 45 for wheels with a photo; the cart's add 58. Timing waits on PERF-5's quiet run |
| The update | 1.6.0 to 1.7.0 through the upload screen; the straddle proof draws 1.6.0's builder page on 1.7.0's files |
| Not yet in | The full CI run, Infection, StrykerJS, the browser projects, Lighthouse and Plugin Check on the merge commit (CI gates the merge, D-1660) |

## 1. DRY and SOLID

What holds: one home for each rule the audits found twice, among them the kit's type (D-1733), an ID (D-1734), a slot's key (D-1739) and the fit engine (one `ShopFit`, held by `OneFitEngineTest`). jscpd is under its baseline with `templates/` read (D-1103). No class is on the size list and none has dead code.

- **SPEC-4**, should-fix, `src/Domain/Rule/BoltLengthRule.php:81`. R4's shortest and usual bolt for a riser were worked out in three places (the 1.6.0 audit's S1-3). Fixed: 0e4ba43c, with 21baa513 for the duplication baseline (D-1730).
- **SPEC-5**, should-fix, `src/Domain/Guide/ReadyBuilds.php:51`. `ReadyBuilds` kept its own copy of the size picker's slots and their size specs (S1-4). Fixed: 72814d9f (D-1730).
- **SPEC-6**, should-fix, `src/Domain/Picture/Composition.php:140`. `Composition` and `Renditions` each kept a private copy of half-up rounding and of the fit (S1-5). Fixed: cfdbdcf7 (D-1730).
- **SPEC-12**, minor, `src/Front/Words/FindingWords.php:12`. The builder's words imported `Admin\Labels`, and no deptrac rule kept Front and Admin apart (S3-14). Fixed in part: c6974fb4 (D-1743). The builder's words no longer read the admin's, and deptrac and `OneOwnerTest` hold the direction. The words stay in `Front\Words`, and moving them to a shared namespace is milestone 18's.
- **SPEC-18**, should-fix, `docs/DECISIONS.md:11804`. S6-1, the Spec tables list drawn from the admin kit's table, was left undone by a decision that was not Zach's deferral. Fixed: e0b2b6d6, with 593ea783 for the list's sort (D-1826).
- **SPEC-19**, should-fix, `docs/reviews/M17.md:384`. About twenty findings the plan placed in M17 had no commit and no decision moving them. Fixed: each placed item was built or recorded. S4-10 by 8776ae5a, 5021401d and b1107107 (D-1820, D-1828); S2-13 by 9a1e97be (D-1821); S2-9, S12-3 and S12-10 by d215d9a5 (D-1822); S2-19 by bc2b35aa (D-1823); S3-13 left by decision in 9b5da867 (D-1824); S8-3 moved to milestone 18 (D-1700); the rest under SPEC-2, SPEC-4 to SPEC-10 and SPEC-12 to SPEC-17. S14-7's Redis run is part of PERF-5's pending run.
- **SPEC-22**, minor, `docs/reviews/M17.md:482`. The plan's owner calls were not recorded in DECISIONS.md. Fixed: 60db919e (D-1701, D-1702, D-1703).
- **SPEC-24**, minor, `src/Front/SavedBuildHooks.php:1`. No decision settled whether the builder's and My builds' hidden GET fields must match (S3-16). Fixed: 76723a48, one helper, `FormFields::form()` (D-1707).
- **DIFF-4**, should-fix, `src/Rest/BuildArguments.php:85`. Twelve calls in the plugin's own code, two in classes new in 1.7.0, still went through the `Front\Words` delegates. Fixed: 66d2f93a (D-1731).
- **DIFF-5**, minor, `src/Health/SiteHealth.php:60`. The REST namespace was still written out in three places beside `RestNamespace::NAME`. Fixed: f9811415, with 3254c3c8 for the route the merge moved (D-1732).
- **DOCS-14**, minor, `docs/STANDARDS.md:89`. STANDARDS.md still allowed an entry in `tools/size-allowed.txt`, which gate 35 refuses. Fixed: 75355a9e (docs).
- **DOCS-15**, minor, `src/Support/ThemeClasses.php:18`. The `ThemeClasses` docblocks cited a removed method and the wrong decision. Fixed: 4bc7835e (docs).
- **DOCS-16**, minor, `src/Service/Health.php:127`. A docblock named `toFix()`, which moved to `Service\ThingsToFix::among()`. Fixed: 4bc7835e (docs).
- **COH-1**, minor, `src/Cart/Refusals.php:58`. 1.7.0 code called ten of the 1.6.0 delegates, and the delegates test guarded 3 of 29. Fixed: 66d2f93a (D-1731).
- **COH-2**, should-fix, `src/Cart/CartHooks.php:300`. "Is this a kit?" was written inline in 9 places, not asked of `KitType::is()` (S4-12). Fixed: 31119588 (D-1733), and dcf9ae2a for the query count the merge raised (D-1663).
- **COH-3**, minor, `src/Admin/Check/Offer.php:69`. The Catalogue check's Offer kept its own ID rule, which accepted 19 digits. Fixed: 1e53af72 (D-1734).
- **COH-5**, minor, `src/Cart/LineHooks.php:218`. Naming a refused build's part was written in two hook classes and left out of a third. Fixed: 442049c3 (D-1736).
- **COH-7**, minor, `src/Support/LineWords.php:23`. `LineWords` held presentation words that know the assembly rule, in Support. Fixed: 53e84c3d (D-1738).
- **COH-8**, minor, `src/Rest/BuildArguments.php:39`. The slot key rule was written twice in PHP, with no test holding the two together. Fixed: b4cedb0d (D-1739).
- **COH-9**, minor, `src/Support/PartRank.php:36`. The deprecated Support classes kept for 1.6.0 held copies of the moved rules, and no test held them equal. Fixed: 18f455f9 (D-1740).
- **COH-10**, minor, `src/Service/BuildCheck.php:254`. `BuildCheck` wrote its own copy of the positive-ID rule. Fixed: 1e53af72, the rule now `Domain\Kit\PostId` (D-1734).

**Verdict: Pass with notes.** Every finding is fixed but the namespace move of SPEC-12, a minor, which is milestone 18's.

## 2. Anti-patterns

What holds: hooks call services and hold no logic; the browser decides nothing; SQL only in repositories and the installer (the gates).

- **COH-4**, should-fix, `src/Cart/AgainHooks.php:136`. `AgainHooks` held Order again's cart logic, with 153 more lines in 1.7.0, against "hooks call services". Fixed: 8d46cd0d, the rule now the `OrderAgain` service (D-1735).
- **COH-6**, minor, `src/Front/SavedBuildHooks.php:259`. `SavedBuildHooks::page()` put My builds' view together inside a hook class, with a dead condition. Fixed: c10d8a5f, `MyBuildsPage` (D-1737).

**Verdict: Pass.**

## 3. Security

What holds: the abilities' per-user rate limit (D-1101); the updater's HTTPS and checksum, now with the earlier filter's file hashed; one pixel cap on every image decode. The manifest's signature is milestone 18's by Zach's call (D-1700).

- **SPEC-1**, should-fix, `src/Updates/Updater.php:209`. L3-13, the signed manifest (D-1100), was not built, and nothing in the repository recorded its deferral. Fixed by record: 75e27f36 (D-1700). Zach deferred the signature to milestone 18 on 3 December, D-1100 is corrected, and the line is under "For M18" in `docs/reviews/M17.md`.
- **SPEC-2**, minor, `src/Updates/Updater.php:233`. The updater minors bundled with L3-13 (S8-2, S3-21, S11-16) were not done, though none needs the key. Fixed: 93d9a0c6 (D-1760), with the French for the next step in d1e103b4.
- **SPEC-7**, minor, `src/Adapter/WpLayerFile.php:124`. Layer images were decoded with no pixel cap, and the wheel photos kept their own library list (S8-1, S4-9). Fixed: 86c1abce (D-1761).
- **SEC-2**, should-fix, `docs/SECURITY.md:82`. SECURITY.md had no v1.7.0 walk, and its A01 v1.6.0 line still said S7-1 was open. Fixed: 75355a9e (docs).
- **SEC-3**, minor, `src/Updates/Updater.php:209`. A file an earlier `upgrader_pre_download` filter returned for the plugin's own package was installed without its SHA-256 checked (S8-2). Fixed: 93d9a0c6 (D-1760).
- **SEC-4**, minor, `src/Adapter/WpLayerFile.php:124`. Layer images were decoded by GD or Imagick with no pixel cap (S8-1). Fixed: 86c1abce (D-1761).
- **SEC-7**, minor, `src/Rest/StateRoute.php:241`. The once-an-hour failure mark was keyed by the request's unchecked kit ID, so a failing route wrote an options row per ID. Fixed: 3527f8f7 (D-1766), with a4afc11e for the object-cache variant.
- **SEC-14**, minor, `docs/SECURITY.md:41`. Rule 11 said uninstall removes everything, though the Undo copy stays in WooCommerce's sessions. Fixed: 75355a9e (docs).

**Verdict: Pass.**

## 4. Privacy and data handling

What holds: PRIVACY.md names every store 1.7.0 adds; a waiting import forgets its sender after an hour; the eraser reports what it keeps; the parts table's unread rows are purged daily (D-1773).

- **DIFF-7**, minor, `docs/PRIVACY.md:137`. The rate-limit row described only the state route's count per address, not the abilities' count per user (D-1101). Fixed: 75355a9e (docs).
- **SEC-5**, minor, `docs/PRIVACY.md:137`. The same row left out 1.7.0's per-user counts in the shared tally. Fixed: 75355a9e (docs).
- **SEC-6**, minor, `src/Rest/StateRoute.php:240`. The state route's new failure log line and its transient were missing from PRIVACY.md. Fixed: 75355a9e (docs).
- **SEC-8**, minor, `docs/PRIVACY.md:114`. PRIVACY.md said a failed migration logs the error's message, where since D-1111 it logs the class and code. Fixed: 75355a9e (docs).
- **SEC-9**, minor, `docs/PRIVACY.md:158`. The order item meta list left out the two keys 1.7.0 writes on the kit's item. Fixed: 8308cfce (D-1705).
- **SEC-10**, minor, `src/Install/Deactivator.php:57`. A waiting import's sender ID could outlive the promised hour after a deactivation, or when read on 1.6.0. Fixed: 2959dbb0 (D-1767, D-1768).
- **SEC-11**, minor, `src/Privacy/PrivacyHooks.php:147`. The eraser reported nothing retained, though a deleted build's copy can stay in the session for up to 7 days. Fixed: d97187f9 (D-1769), with the French in d1e103b4.
- **SEC-12**, minor, `src/Privacy/PrivacyHooks.php:199`. The suggested policy text did not mention the deleted build kept for Undo. Fixed: c7b0b181 (D-1796).
- **SEC-13**, minor, `src/Privacy/SavedBuildExport.php:88`. The export scaled saved prices by today's decimals, not those of the currency they were saved in. Fixed: aa39ff18 (D-1771).
- **UPD-4**, minor, `src/Install/NetworkFile.php:66`. Deleting a network's site left every customer's `{prefix}cbuild_erased` user option behind. Fixed: b4cf06f5 (D-1770).
- **DOCS-4**, should-fix, `src/Privacy/PrivacyHooks.php:199`. The policy text said saved builds are kept until deleted, and said nothing of the Undo copy or the erasure time. Fixed: c7b0b181 (D-1796).

**Verdict: Pass.**

## 5. Accessibility

What holds: axe on every browser project; 44 px targets on phones (D-1806); forced colours (D-1802); the heading outline tested (D-1803). The manual screen-reader passes for 1.7.0 are owed, and A11Y.md's 1.7.0 row says so (D-1701).

- **SPEC-21**, minor, `docs/A11Y.md:289`. A11Y.md had no 1.7.0 row, though the plan's O2 and O4 call adds one that reads "Owed". Fixed: 75355a9e (D-1701).
- **UX-6**, minor, `assets/src/builder/style/_forced-colours.scss:40`. Under forced colours, View in 3D's pressed state and a disabled trick lost their marker. Fixed: 31d0bb7a (D-1802).
- **UX-7**, should-fix, `docs/A11Y.md:244`. A11Y.md said nothing moves focus into WebXR's overlay, which 1.7.0 does, and had no 1.7.0 section or row. Fixed: 75355a9e (docs).
- **UX-8**, minor, `docs/A11Y.md:212`. A11Y.md cited file and line places that the splits had moved. Fixed: 75355a9e (docs).
- **UX-9**, minor, `templates/builder/builder.php:45`. The error summary's h3 came before the step's h2. Fixed: a29ea381 (D-1803).
- **UX-10**, minor, `templates/admin/check.php:186`. The Catalogue check's lists were h3s directly under the h1. Fixed: a29ea381 (D-1803).
- **UX-12**, minor, `tests/e2e/builder.spec.ts:4256`. The target-size tests never measured the builder's standalone links, so A11Y.md's 24 px and 44 px claims were unproven. Fixed: 68b641ec (D-1806).

**Verdict: Pass.**

## 6. Internationalisation

What holds: every string in English and French; counts through `_n()` (D-1798); the i18n check refuses a curly apostrophe or "media library" in English (D-1791); sentences joined through the two-sentence pattern (D-1794).

- **SPEC-13**, minor, `languages/creative-skateboard-builder.pot:712`. The POT mixed curly and straight apostrophes, and "media library" with "Media Library", and gate 8 was not extended (S11-15). Fixed: 9fa7d695, with e7684f94 for the tests (D-1791).
- **UX-1**, minor, `assets/src/builder/style/_motion.scss:130`. In right-to-left pages the old and new step panels slid in opposite directions. Fixed: bca0c532 (D-1801).
- **UX-2**, should-fix, `src/Cart/AgainHooks.php:277`. Translated sentences were still joined with a space in PHP through `implode()`. Fixed: f5d6e318 (D-1794).
- **UX-3**, should-fix, `templates/account/my-builds.php:44`. My builds' Undo notice joined two translated sentences with `echo ' '`. Fixed: f5d6e318 (D-1794).
- **UX-4**, minor, `templates/admin/build-tab.php:247`. The Build tab's Remove was named by a word, a space in the template and the row's legend. Fixed: 340003b2 (D-1800).
- **UX-5**, minor, `src/Admin/Sentences.php:179`. Counts in sentences went through `__()`, not `_n()`. Fixed: 589bc614, with e7684f94 for the tests (D-1798).
- **UX-13**, minor, `languages/creative-skateboard-builder-fr_CA.po:6409`. A French string had a capital in mid-sentence. Fixed: cdb07206 (D-1790).
- **UX-14**, minor, `languages/creative-skateboard-builder-fr_CA.po:4310`. The French used both « magasin » and « boutique » for the shop. Fixed: cdb07206, « la boutique » throughout (D-1790).

**Verdict: Pass.**

## 7. SEO

What holds: no Product markup on a kit's page (#141); robots as Rank Math and Yoast set them. No finding was raised under this dimension.

**Verdict: Pass.**

## 8. Performance

What holds, on query counts: products are loaded once on the imports, the renditions update, Site Health and the Start button (D-1774 to D-1776); parts rows are aged rather than emptied (D-1773); the two query regressions the merges made were caught by CI and fixed (D-1663, D-1664). The timings wait on PERF-5.

- **SPEC-8**, minor, `src/Service/ComposedPictures.php:278`. `prune()` globbed and statted the pictures folder before every job (S12-11). Fixed: c5907489 (D-1777).
- **SPEC-9**, minor, `src/Adapter/KeptPartFacts.php:91`. A brand or attribute term edit deleted every parts-table row, and no daily purge existed (S12-3, S12-10). Fixed: e3c7f985 (D-1773).
- **SPEC-11**, minor, `docs/BENCHMARK.md:543`. BENCHMARK.md had no Redis run of the state route for 1.7.0 and no v1.7.0 section (S14-7, O21). No commit found. It is the same work as PERF-5 and waits on that run.
- **PERF-1**, should-fix, `src/Adapter/WooKits.php:390`. Editing or deleting any brand or attribute term deleted every row of the parts table in every price context. Fixed: e3c7f985 (D-1773).
- **PERF-2**, minor, `src/Hooks/CardHooks.php:196`. A term edit in any taxonomy marked the Catalogue check out of date and built the Kits graph. Fixed: 829d9ac4 (D-1772).
- **PERF-3**, minor, `src/Adapter/KeptPartFacts.php:149`. The first request into a step after an idle spell re-read every candidate, and no benchmark measured it. Fixed: 4ece6bd1, the cost measured and stated (D-1778).
- **PERF-4**, should-fix, `src/Health/SiteHealth.php:262`. The Site Health pictures test ran directly on every load and its queries grew with the catalogue. Fixed: f63515d5 (D-1774, D-1775), with 3254c3c8 for its route after the merge.
- **PERF-5**, should-fix, `docs/BENCHMARK.md:28`. BENCHMARK.md has no v1.7.0 section, though M17 rewrote the state route's hot path, and the Redis run and S12-4's saving are unmeasured. Pending: a quiet-machine run of `composer test:benchmark:integration`, with the Redis run, written into a v1.7.0 section before the tag. No commit yet.
- **PERF-6**, minor, `src/Adapter/WpWheelFaces.php:87`. With the 3D view on and wheels picked, every answer read the wheel photo's post, meta and file, and no benchmark gave wheels a photo. Fixed: 4ece6bd1, with a4afc11e for the object-cache variant (D-1778). The face is kept for the hour by photo, and the benchmark has the step. Keeping the face in the parts table's look was considered and not chosen (D-1778).
- **PERF-7**, minor, `src/Service/RenditionBatch.php:52`. Each renditions run read every drawn part to choose 200, so its work grew with the square of the catalogue. Fixed: f63515d5, the drawn parts listed by ID (D-1774).
- **PERF-8**, minor, `src/Front/StartButton.php:229`. The Start button cost one product query per kit and checked every slot of every kit. Fixed: f63515d5 (D-1776).
- **PERF-9**, minor, `src/Adapter/WpLayerFile.php:123`. The picture job decoded layer images with no pixel cap, so an oversized layer could exhaust memory. Fixed: 86c1abce (D-1761).
- **PERF-10**, minor, `src/Service/ComposedPictures.php:276`. Each picture job globbed and statted the whole folder before it drew. Fixed: c5907489 (D-1777).
- **PERF-11**, minor, `src/Repository/PartFactsRepository.php:158`. Parts-table rows were kept for every price context and never purged. Fixed: e3c7f985 (D-1773).
- **PERF-12**, minor, `src/Service/LayerNeeds.php:59`. `LayerNeeds::of()` loaded each part on its own, one product query per row. Fixed: f63515d5 (D-1774).

**Verdict: Fail until PERF-5's run is written, then Pass.** Every other finding is fixed, and the query counts are within budget. By AUDIT.md's rules a should-fix not yet fixed holds the dimension at Fail.

## 9. Testing

What holds: the spec's cases first; 100 % of the domain's lines and branches; the mutation floors held in config. Two flakes are open with their evidence.

- **SPEC-10**, minor, `tests/Support/wp-shims.php:17`. The `esc_html`, `sanitize_text_field` and `wp_strip_all_tags` shims differed from WordPress (S13-13). Fixed: 617ade38 (D-1742).
- **SPEC-23**, minor, `tests/e2e/builder.spec.ts:12203`. Flakes #177 and #197 (L1-7) were not worked. Fixed in part. #197 was investigated over 97 CI runs with no recurrence and recorded as WebKit's: 36c2c17e (D-1827), the issue kept open as the watch. #177 was investigated over 70 runs on lane 3 without reproducing: de96ec82 (D-1829). It was not fixed, its quarantine stays and the issue stays open.
- **DIFF-3**, should-fix, `tests/Unit/PreviousTemplateScopesTest.php:1`. The template update check held only that a variable existed in the old caller's scope, never its type or keys. Fixed: 9aae7fc9 (D-1762).
- **COH-11**, minor, `tests/Integration/MigrationTest.php:707`. `test_the_real_log_takes_the_entry` asserted `true`. Fixed: fd63181f (D-1741).

Issue #93, a flake outside the verified findings, was worked in the same group: no cause found in about 5,500 loads, and its diagnostic now says whether the builder's init ran (8559851f, D-1830). The issue stays open.

**Verdict: Pass with notes.** SPEC-23, a minor, is left in part: #177 is open.

## 10. Upgrades and compatibility

What holds: the update from 1.6.0 through the upload screen; the straddle proof; `PreviousReachesTest`, `PreviousContainerTest`, `PreviousMembersTest` and `PreviousTemplateScopesTest`, now with types and keys; the API snapshot at 477 entries. What 1.7.0 keeps only for 1.6.0's code is listed under "For M18" in `docs/reviews/M17.md`.

- **SPEC-3**, should-fix, `tests/Fixtures/api-surface.json:102`. `_cbuild_line_assembly` and `_cbuild_line_build` were not in the API snapshot or PRIVACY.md at version 1.7.0. Fixed: 8308cfce (D-1705).
- **SPEC-20**, minor, `docs/DECISIONS.md:12604`. Decisions named a "For M18" list that lived outside the repository. Fixed: 60db919e, the list now in `docs/reviews/M17.md` (D-1701 to D-1704).
- **DIFF-1**, minor, `templates/admin/check.php:88`. The check page's template read `$offered` as a string, where 1.6.0's screen passes `int|null`. Fixed: 9aae7fc9 (D-1762).
- **DIFF-2**, should-fix, `templates/admin/spec-tables.php:70`. The Spec tables template read a key 1.6.0's screen never sets, so a straddling request warned and showed empty cells. Fixed: 9aae7fc9 (D-1762).
- **UPD-1**, minor, `assets/src/builder/share-link.ts:19`. On a page cached from 1.6.0, AR's Share and QR link was `undefined` where Link to this build is off. Fixed: 37ca18b2 (D-1764).
- **UPD-2**, minor, `src/Service/SpecImport.php:177`. An import left waiting by 1.6.0, or across a reactivation, never got an expiry job. Fixed: 2959dbb0 (D-1767, D-1768).
- **UPD-3**, minor, `src/Service/SpecImport.php:177`. After a rollback to 1.6.0, a pending expiry action failed and Site Health reported the background work as failed. Fixed: 2959dbb0, the job in a group of its own (D-1767).
- **UPD-6**, minor, `uninstall.php:10`. The docblock said the uninstaller loads four files below the floors, where it loads eight. Fixed: 4bc7835e (docs).
- **UPD-7**, minor, `src/Wiring/InstallWiring.php:53`. A comment counted nine migrations, where 1.7.0 has ten. Fixed: 4bc7835e (docs).
- **UPD-8**, minor, `docs/HOOKS.md:359`. HOOKS.md's scheduled actions left out `cbuild_import_expiry`. Fixed: 8308cfce (D-1705).
- **DOCS-1**, should-fix, `changelog.d/lane3-previous-methods.md:14`. A changelog fragment held a NUL byte in a class name, which would make CHANGELOG.md binary. Fixed: 2377b393, the check now refuses a control byte (D-1706).
- **DOCS-2**, should-fix, `docs/HOOKS.md:76`. The stability promise said no minor release removes or changes anything, yet 1.7.0 does both. Fixed: 60db919e (D-1704).
- **DOCS-3**, should-fix, `src/Port/ImportExpiry.php:33`. `cbuild_import_expiry` was missing from HOOKS.md, `Options::jobs()` and the API snapshot. Fixed: 8308cfce (D-1705).
- **DOCS-5**, minor, `changelog.d/l2-show-hooks-split.md:4`. A fragment said `ShowHooks::HANDLE` is removed, where it is kept until 1.8.0. Fixed: 599ec2dd (docs).
- **DOCS-6**, should-fix, `changelog.d/lane3-money-decimals.md:3`. A fragment named `Port\Money::decimals()`, which does not exist. Fixed: 599ec2dd (docs).
- **DOCS-7**, minor, `changelog.d/lane3-rest-namespace.md:3`. A fragment named the namespace's old home, not `Rest\RestNamespace::NAME`. Fixed: 599ec2dd (docs).
- **DOCS-8**, minor, `changelog.d/l2-help-where-fits.md:3`. A fragment named `Field::helpWhereFits()`, which no longer exists. Fixed: 599ec2dd (docs).
- **DOCS-9**, minor, `changelog.d/lane1-bar-link.md:3`. The Removed entry left out `cbuild-bar__picture--top`, which HOOKS.md had promised a theme. Fixed: 60db919e (D-1704).
- **DOCS-10**, minor, `src/Support/LayerMeta.php:23`. Four deprecated Support classes had no changelog entry. Fixed: 599ec2dd (docs).
- **DOCS-11**, should-fix, `README.md:143`. The README said CI updates from every release since 1.0.0, where with no support floor it updates from the previous release alone. Fixed: 75355a9e (docs).
- **DOCS-13**, minor, `docs/HOOKS.md:353`. The user option `{prefix}cbuild_erased`, new in 1.7.0, was not in HOOKS.md. Fixed: 75355a9e (docs).
- **DOCS-17**, minor, `readme.txt:343`. readme.txt's 1.7.0 changelog left out changes a shop owner or customer will see. Fixed: 75355a9e (docs).

**Verdict: Pass.**

## 11. Resilience and error handling

What holds: a failed state answer logged once an hour per kind of failure (D-1766); a missing schema read as none, without WordPress's warning (D-1828).

- **DIFF-6**, minor, `src/Front/SavedBuildForms.php:97`. A Delete the saved builds' table refused told the shopper it was logged, and nothing logged it. Fixed: 551d7373 (D-1765).

**Verdict: Pass.**

## 12. UX and content

What holds: every problem with a build ends with what to do (D-1793); "Builder kit" in every place (D-1799); Sign in goes to My account and back to the build (D-1825); no string says "please" (D-1795).

- **SPEC-14**, minor, `src/Front/Words/GuideWords.php:81`. The guided start's builds were named "Ready build", the presets' name (S11-4). Fixed: 2f997a2a, "Suggested build" (D-1792).
- **SPEC-15**, minor, `src/Front/Words/RefusalWords.php:67`. A build's problems named the problem but not what to do (S11-8). Fixed: a15e1991 (D-1793).
- **SPEC-16**, minor, `src/Hooks/KitHooks.php:82`. The kit was "Builder kit" in one place and "Skateboard kit" in another, and `PageTitle` kept static state (S11-14, S3-32). Fixed: 95bfac3c (D-1799).
- **SPEC-17**, minor, `src/Front/BuilderView/ReviewView.php:159`. Sign in (S14-9 with O9) was neither built nor recorded. Fixed: recorded in 60db919e (D-1702), built in acf8b28a (D-1825), and its query cost settled in 520eeb17 (D-1664).
- **DIFF-9**, minor, `src/Front/SavedBuildForms.php:100`. A new saved-build error named neither the problem nor the next step, and was the only builder copy with "Please". Fixed: 25992b37 (D-1795).
- **DOCS-12**, minor, `src/Admin/Settings/ProblemWords.php:51`. The field became "Assembly time", but the refusal, SETTINGS.md and readme.txt still said "lead time". Fixed: 2f602860 (D-1797).
- **WALK-1**, walkthrough, `src/Domain/Picture/Composition.php`. A build whose deck has no layer image got a composed picture of four wheels on white. Fixed: 2b765ddd (D-1763).
- **WALK-2**, walkthrough, `src/Order/EmailNotes.php`. The customer's emails printed the assembly time bare, on a line of its own. Fixed: 80084cde, after its label through the review's pattern (D-1804).
- **WALK-3**, walkthrough, `assets/src/inline/admin-build-tab.css`. At 390 px a Build tab slot's heading read "Hardware8 per build". Fixed: 7e7e800b (D-1805).

**Verdict: Pass.**

## Counts

| Outcome | Should-fix | Minor | Total |
| --- | --- | --- | --- |
| Fixed | 24 | 77 | 101 |
| Fixed in part (SPEC-12, SPEC-23) | 0 | 2 | 2 |
| Pending (PERF-5) | 1 | 0 | 1 |
| No commit found (SPEC-11) | 0 | 1 | 1 |
| **Verified findings** | **25** | **80** | **105** |

The walkthrough's three findings, WALK-1 to WALK-3, are fixed and are not in these counts.

## Open after the tag

| Item | Status | Owner | When |
| --- | --- | --- | --- |
| PERF-5 and SPEC-11 | BENCHMARK.md's v1.7.0 section, with the Redis run of the state route (S14-7, O21): pending a quiet-machine run | Claude Code | Before the tag |
| SPEC-12 | The builder's words read nothing of the admin's (D-1743); moving the words to a shared namespace is milestone 18's | Milestone 18 | 1.8.0 |
| SPEC-23, #177 | Investigated without a cause (D-1829); the quarantine stays and the issue stays open | Claude Code | The next sighting |
| #93 | Investigated without a cause; the diagnostic now says whether init ran (D-1830); the issue stays open | Claude Code | The next sighting |
| #197 | No recurrence in 97 runs, recorded as WebKit's (D-1827); the issue stays open as the watch | Claude Code | The next sighting |
| S8-3 | The manifest's signature, moved by Zach (D-1700) | Milestone 18, with Zach for the key | 1.8.0 |
| O2, O4 | The 1.7.0 screen-reader passes and the hallway test, owed (D-1701) | Zach | Open |

## For Zach

Each needs his decision or his time rather than code. The UX and copy calls below were decided, recorded and flagged under his standing approval.

1. **PERF-5, the quiet run.** The v1.7.0 timings and the Redis run need a machine with no other lane busy. Until they are written, Performance stands at Fail by AUDIT.md's rules.
2. **S8-3, the signed manifest.** Milestone 18, with the key made with Zach (D-1700). 1.7.0's updater must read the signed manifest when it comes.
3. **O2 and O4.** The 1.7.0 screen-reader passes and the hallway test are owed; D-1099's waiver covers 1.1.0 to 1.6.0 only (D-1701).
4. **Calls recorded for him to see:**
   - Sign in goes to My account with a return to the build (D-1702, D-1825).
   - The guided start's builds are "Suggested builds" and a preset stays a ready build (D-1792).
   - In French the shop is « la boutique » (D-1790); English writes the straight apostrophe and "Media Library" (D-1791).
   - D-208's with-ers stay written out, one in each class (D-1824).
   - The wheels' face is kept for the hour by photo, not in the parts table's look (D-1778).
   - The Spec tables list's query per chart (S12-5) and the Catalogue finding's three shapes (S3-7) are left as they are, and O19 moves to milestone 18 (D-1701).
