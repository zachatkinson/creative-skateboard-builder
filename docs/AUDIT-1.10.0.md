# Release audit: 1.10.0

The whole codebase at the landed M20 stack, frozen at 2385196c on 10 December 2026. As D-1091 sets, the audit read the whole tree, not the milestone's diff. It ran in two passes, each checked by fresh verifiers told to disprove every finding from the code at 2385196c; where a verifier corrected a finding, the corrected form stands. Verified: 297 findings, 0 blockers, 72 should-fix and 225 minor, with 10 rejected whole, one in its main part, and 9 folded into the finding they repeat. Three walkthroughs stood beside it: one at the freeze, two more as the fixes landed. Their defects are listed apart, as "walkthrough D-n" and "walk2 N-n", so they aren't read as decisions.

The fixes ran in lanes after the walkthrough's groups, each with its own block of decision numbers, and all have landed on `m20-graphic-orders`, whose tip is facf67f2. Each finding below gives the decision that fixed it there, or says why it is not fixed. What was found while the fixes landed is under [Found while the fixes landed](#found-while-the-fixes-landed).

## Contents

- [How it was run](#how-it-was-run)
- [Scores](#scores)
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
- [Found while the fixes landed](#found-while-the-fixes-landed)
- [Rejected and merged](#rejected-and-merged)
- [Counts](#counts)
- [1.9.0's open items](#190s-open-items)
- [Owner calls](#owner-calls)
- [Process notes](#process-notes)
- [Open after the tag](#open-after-the-tag)
- [For Zach](#for-zach)

## How it was run

The working papers are in `~/web-projects/m20-release-audit/`, outside the repository: the briefs, each area's report, each verifier's file and each lane's handback.

**The frozen checkout.** `csb-rel110` at 2385196c, read only: no writes, no git command that writes, no `git stash`, no wp-env site (BRIEF.md, BRIEF-2385196c.md, BRIEF-ALL.md). It had no `vendor/`, so api:check, arch and the gates were not run there (REPORT-UPD.md).

**The walkthrough first.** Taken on one lane at 2385196c before any review, as M11 taught (PLAN.md, section 1). It found eleven defects and #304's polish (VERIFIED-walkthrough.md), which went to fix groups O, A and C (D-2815 to D-2828) and were not reported again by the auditors.

**The first pass, by area.** Eight fresh auditors, each with the unit map (D-2778): COH-P and COH-T (DRY and SOLID, PHP and TypeScript), SEC, UPD, PERF, TEST, UX, and DOCS with CI. Each gave its own scores. Fresh verifiers checked them in VERIFIED-SEC-UPD.md, VERIFIED-PERF-TEST-DOCS.md and VERIFIED-UX-COH.md on 10 December.

**The second pass, holistic.** Every file in each area read whole against dimensions 3 to 12 (BRIEF-ALL.md); with COH-P and COH-T, every file was read against all twelve. Twenty reports, ALL-A to ALL-T:

| Prefix | Area |
| --- | --- |
| ALL-A to ALL-G | `src/`: Admin (A), Domain (B), Service (C), Front (D), Adapter (E), Port, Order, Cart and Words (F), the rest and the entry files (G) |
| ALL-H, ALL-I | The builder's TypeScript (H); the admin's, the cart's and the inline TypeScript, and the templates (I) |
| ALL-J, ALL-N | The tools, CI and the hooks |
| ALL-K, ALL-M | The browser tests |
| ALL-L, ALL-P, ALL-Q, ALL-R | The benchmarks, the graphics' integration tests and support (L); the integration tests (P, Q); the unit tests and Vitest (R) |
| ALL-O, ALL-S | The living documents |
| ALL-T | The 20 files no other list held |

Fresh verifiers checked them on 11 December in VERIFIED-ALL-A-F.md, VERIFIED-ALL-G-L.md, VERIFIED-ALL-M-P.md and VERIFIED-ALL-Q-T.md. The last three confirm each verdict also holds on csb-x 05f71a8f, the landing tree the fixes started from.

**The fixes.** Lanes on branches from `m20-graphic-orders`, each test first: a test or gate that failed on the old code, then the fix, then a deliberate-break run; the commit carries the red run. Minors were fixed too (D-1703). The lanes, from the handbacks:

| Lane | Findings | Decisions |
| --- | --- | --- |
| S, security and retention (two passes) | SEC-1 to SEC-11, UPD-1 to UPD-8, TEST-6, P-1, P-2, P-3, P-9, P-15, ALL-G-1, ALL-E8, ALL-E13, ALL-O-15 | D-2830 to D-2839, D-2876 |
| W-tools | CI-1 to CI-6, ALL-J, ALL-N, ALL-M-8's gate | D-2860 to D-2867 |
| W-docs | UX-2, UX-4, UX-10, UX-12 to UX-14, DOCS-1 to DOCS-10, ALL-O, ALL-S | D-2880 to D-2889 |
| Schema | ALL-S-21, ALL-Q-1, ALL-A-1 with ALL-T-12, ALL-T-6, ALL-S-1 | D-2900 to D-2904 |
| uxcode | UX-5 to UX-8, UX-11, UX-15, ALL-I-8, DOCS-1's cause, DOCS-9, ALL-G-5, ALL-M-3, D-2822's mutants | D-2920 to D-2931 |
| Tests, PHP and Vitest | ALL-L, ALL-Q, ALL-R, ALL-T's test findings | D-2950 to D-2969 |
| Design, PHP (two lanes) | P-4 to P-8, P-11 to P-14, P-16 to P-18, P-20, ALL-A to ALL-F's design findings | D-2970 to D-2985, D-3020 to D-3026 |
| Tests, browser | TEST-1, TEST-3, TEST-4, ALL-K, ALL-M | D-3000 to D-3010, D-3090 |
| Performance | PERF-1 to PERF-5, ALL-L-2, ALL-L-4 | D-3050 to D-3059 |
| GD print | GD's print time and memory with a photo | D-3060, D-3061 |
| Object cache | #322 in part, My builds' cold count | D-3070 |
| Upload caps | walk2's caps | D-3080 to D-3082 |
| TS and templates | COH-T-3 to COH-T-9, #320 | D-3100 to D-3107 |
| Walk fixes | walk2 N1 to N4, walkthrough D-7 and D-4's rest | D-3130 to D-3135 |
| Theme shift | walk2 N5 | D-3150 |
| Cart thumbnail | walk3's Cart block thumbnail, the refuse button | D-3160 to D-3162 |
| Press cost | D-3150's cost to the speed gate | D-3170 |

The lead's own fixes for what CI found are D-2940 to D-2946 and D-3120 to D-3123. Between `origin/main` and facf67f2 the branch took 478 commits, 66 of them merges; `docs/DECISIONS.md` gained 328 headings from D-2490 to D-3170, with `m20-a3`'s D-2200 to D-2209 before them.

**CI.** Earlier full runs: integration green; the benchmark job once read 46 queries against 45, green on a rerun, the job queue's timing; the browsers green but the phone timing test, which D-3170 addressed, and WebKit's #319 pair. Final CI on facf67f2 green: integration 16 of 16 jobs (run 49225537191) and browsers 52 of 52 (run 49225533625). The benchmarks: a local run could not be made quiet (load 6 to 7, `fseventsd` holding a core), and there the state route read 172 ms where CI read 89, with ImageMagick's 300 and 600 DPI files at 9.0 and 30.9 s against 8 and 30, and GD's refusals at 13 ms against 10. CI's runner, on facf67f2, measured them well inside: ImageMagick 4.8 s and 14.7 s, GD's refusals 2.8 and 3.5 ms, GD's files 3.2 and 9.4 s. CI's numbers stand (D-3163).

## Scores

The rubric (Zach, 8 December): **10** no finding; **9** minors only; **7 to 8** should-fixes, none systemic; **5 to 6** several should-fixes or a systemic gap; **3 to 4** a blocker; **0 to 2** several blockers. "As found" rolls up every verified finding of both passes, each counted once, under the dimension it is filed under below. The walkthroughs' defects were not graded by a verifier; where they weigh on a score, the reason says so. 1.9.0's columns are from `docs/AUDIT-1.9.0.md`.

| # | Dimension | 1.10.0 as found | 1.10.0 after fixes | 1.9.0 as found | 1.9.0 after fixes | Why, as found |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | DRY and SOLID | 5 | 9 | 5 | 9 | 20 should-fixes, and a systemic gap: rules and readers with two or three homes across layers (P-4, ALL-C-2, ALL-E1, ALL-E3), and classes of two or three jobs (P-11, P-12, ALL-C-3, ALL-C-4, ALL-E4, ALL-E5, COH-T-5). COH-P scored 6, the ALL areas 4 to 7 |
| 2 | Anti-patterns | 7 | 9 | 7 | 10 | One should-fix, P-7: `PrintFileHooks` holds logic. The same rule broke in a minor (P-8, `GraphicOrderHooks`), which keeps it at 7. The areas scored 7 to 10 |
| 3 | Security | 6 | 9 | 6 | 10 | Six should-fixes: the review lock that assumed `add_option()` fails on a taken name (SEC-1, a double refund on two clicks), a sign-in carrying a session's graphics to any account (SEC-2), SECURITY.md's 1.10.0 walk (SEC-3), the staff rule in three homes (SEC-4), a rate limit ASSURANCE.md claims on two routes that take none (ALL-O-15), and the dev proxy's path matching (ALL-N-2). SEC scored 7 |
| 4 | Privacy and data handling | 5 | 10 | 6 | 9 | Eight should-fixes and a systemic gap: a graphic's hold kept by several homes, any of which could let a held graphic go (P-1, ALL-E13, UPD-2, ALL-G-1). With them the policy text (SEC-5), the guests' export (SEC-6), a test that couldn't fail (ALL-L-1) and a cart key missing from PRIVACY.md (ALL-O-2). SEC scored privacy 6 |
| 5 | Accessibility | 7 | 9 | 5 | 10 | Two should-fixes, none systemic: A11Y.md's 1.10.0 section (DOCS-5) and no browser test opening the three new settings cards with axe (ALL-M-3). 7, not 8, for the walkthrough's D-9 (a theme's transition fading the focus ring) and D-11 (the proof's confirmations under the bar) |
| 6 | Internationalisation | 6 | 10 | 7 | 10 | Three should-fixes, two of one gap: the shopper's graphic placed by physical sides, so RTL mirrors it on the proof (UX-3) and on the deck's photo (ALL-H-1); and "build" translated as a kit in French (UX-4) |
| 7 | SEO | 9 | 10 | 10 | 10 | One minor: the "graphic gone" link lacked the rail's state link (COH-T-8) |
| 8 | Performance | 5 | 9 | 6 | 10 | Seven should-fixes and a systemic gap: the print file held about three times in PHP with no memory check under ImageMagick (PERF-1, "measured 3.00x"), a 600 DPI sheet past a common ImageMagick policy (PERF-3), and benchmarks that measured flat bands, not photos (PERF-2, ALL-L-2). With them the Build tab's unprimed loads (ALL-A-2), My builds' queries per saved graphic (ALL-D-1) and oversized `sizes` (ALL-D-2). PERF scored 5 |
| 9 | Testing | 5 | 6 | 6 | 7 | Ten should-fixes and two systemic gaps: browser tests waiting on a proxy for the event (TEST-1 to TEST-3, covering #276, #310 and #316), and tests sharing state a failure leaves behind (ALL-K-3, ALL-M-2). With them false passes in admin saves (TEST-4) and the cart (ALL-M-1), unlabelled flakes (TEST-5), an untested lock takeover (TEST-6) and the flake sorter's filter (ALL-N-4). TEST scored 6, ALL-K 5 |
| 10 | Upgrades and compatibility | 5 | 9 | 6 | 9 | Eight should-fixes and a systemic gap: the rollback to 1.9.0 held by stale fixtures (ALL-Q-1) while the switch list's closed enum broke the next release's rollback (ALL-S-21). With them the Shop default leaving a kit's stale value (ALL-A-1), the delivery filters without the graphic's lead days (ALL-S-1), the API snapshot blind to new names (DOCS-1), the print job lost on deactivation (UPD-3), the pin check reading an alpha as no version (ALL-N-1) and HOOKS.md on ImageMagick's limits (ALL-O-7) |
| 11 | Resilience and error handling | 7 | 9 | 6 | 9 | Three should-fixes: the Bash hooks read past by a quoted here-document's marker and by wrappers (CI-1, ALL-N-3) and a replaced WooCommerce session never getting its cookie (ALL-E2). The two hook findings are one defect |
| 12 | UX and content | 6 | 9 | 6 | 10 | Four should-fixes (UX-1, UX-2, COH-T-1, COH-T-2) and the walkthrough's eleven defects, among them D-1 (every picture of a graphic build showed the stock deck after the review) and D-7 ("refunded" where nothing was) |

**After fixes.** Scored at facf67f2 from what is still open: every finding not fixed counts against its dimension, deferred or not, and so does an issue that is a real defect. A finding no commit or decision names was checked in the tree at facf67f2; where it still holds, it is open below.

| # | Dimension | After fixes | The evidence |
| --- | --- | --- | --- |
| 1 | DRY and SOLID | 9 | All 20 should-fixes fixed (D-2832, D-2837, D-2971 to D-2985, D-3020 to D-3022, D-3104, D-2827). Open minors, each still in the tree: ALL-G-3 (`SiteHealth.php`, 494 lines, five verdicts' words), ALL-G-7 (`manage_woocommerce` by name, `NameKeyAction.php:52` among nine), ALL-H-2 (the lathe and the stand written again, `parts.ts:431`, `:468`, `:471`, `truck.ts:212`), ALL-I-1 and ALL-I-11 (`maxlength="100"` in `my-builds.php:114`, `review.php:100`, `step.php:61`), ALL-I-4 (`max="999999999"`, `part-specs.php:252`), ALL-I-10 (`views.ts:16` copies `Options::PREFERENCES_SCOPE`) |
| 2 | Anti-patterns | 9 | P-7 fixed (D-2985), P-8 with it. Open minors: ALL-I-13 (a non-null cast, `part-link.ts:197`) and ALL-I-9 (template `@var` shapes), which no commit or decision names |
| 3 | Security | 9 | All six should-fixes and SEC-7 to SEC-11 fixed (D-2830 to D-2839, D-2862, D-2876). Open minor: ALL-I-12, a selector built from a field name without `CSS.escape` in the admin's table actions. `manage_woocommerce` still reads any graphic by token where no order is named (D-2102, kept beside D-2832): recorded, not a finding |
| 4 | Privacy and data handling | 10 | No finding open: the holds have one home each (D-2833, D-2836, D-2837, D-2974), uninstall no longer races the queue (D-2838), the policy text and the guests' export are 1.10.0's (D-2834), and PRIVACY.md lists `cbuild_graphic` with the cart's keys. This rests on Zach's answers to group S's flags below |
| 5 | Accessibility | 9 | Both should-fixes fixed (D-2885, D-2930), and the walkthrough's D-9 and D-11 (275b28fe, D-2823). Open minor: ALL-I-6, `import.php` prints `id="_wpnonce"` two or three times on one page (`:82`, `:185`, `:229`). The screen reader passes are owed, as before |
| 6 | Internationalisation | 10 | No finding open: UX-3 and ALL-H-1 (D-2827, D-2828), UX-4 and every minor (D-2888, D-2920, D-2923, D-2924) |
| 7 | SEO | 10 | COH-T-8 fixed (D-3103) |
| 8 | Performance | 9 | All seven should-fixes fixed (D-3050 to D-3061, D-2970, D-2977, D-2978, D-2959). Open: PERF-6 (`WooKitOffers` reads parts per slot) and PERF-7 (the purge's page loads orders twice), which no commit or decision names; walk2's kept JPEG 140 B larger than its source; and the speed gate's width press, now its longest moment (press-cost flag 3). CI's runner measured the print files well inside their budgets (D-3163) |
| 9 | Testing | 6 | TEST-1, TEST-4, TEST-6, ALL-K-3, ALL-M-1 to ALL-M-3, ALL-N-4 fixed (D-3002, D-3001, D-2830, D-3000, D-3004, D-3003, D-2930, D-2863). Open, and one gap: TEST-2, which no lane took (`3d.spec.ts:119`'s `still()` still polls the frame count), and TEST-3's nine waits D-3007 left because the page gives no signal for them. TEST-5 in part: the flakes it named are fixed but #277, and the repository still has no "flaky" label. Minors open: TEST-10 to TEST-12, ALL-M-7, ALL-M-15 (D-3008's "Not done"), ALL-L-3, and ALL-P's integration-test minors, which no lane was given (tests-PHP handback). Real issues: #319, #318, #322's local Redis drops, the pick-timing test under load, and `GraphicBuildShownTest`'s one failure in eight runs |
| 10 | Upgrades and compatibility | 9 | All eight should-fixes fixed (D-2900 to D-2904, D-2885, D-2927, D-2835, D-2861, D-2886), and D-3123's retyped kits on the update from 1.0.0. Open minor: the emails' WebP graphic, which Outlook desktop doesn't show (walk3) |
| 11 | Resilience and error handling | 9 | All three should-fixes fixed (D-2860, D-2976). Open minor: ALL-H-3, the editor's drag and drop call `void loading?.then( … )` with no rejection handler (`graphic-actions.ts:215`, `:224`) |
| 12 | UX and content | 9 | All four should-fixes and every walkthrough defect fixed (D-2812 to D-2828, D-2820, D-2885, D-3130 to D-3135, D-3160, D-3161). Open from walk3: WooCommerce's own refund record and "partially refunded" email on a refusal paid back by hand; the ticket's "Pay the shopper back yourself" staying after staff have paid; Storefront's footer rising 14 px below the fold |

## 1. DRY and SOLID

What holds: jscpd's plugin list at 4 clones, and from D-2882 a second list on the tests and tools, 295 clones, that only shrinks (W-docs handback).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| P-4 | should-fix | `ShopSwitches::read( get_option() )` in five places past `Port\ShopDefaults` | D-2985 |
| P-6 | should-fix | `/\A\d{1,5}\z/` in five copies; two msgids for one refusal | D-2985 |
| P-9 | should-fix | `GraphicReviewActions` has two jobs; `told()` outside `GraphicApproval` | D-2837 |
| P-11 | should-fix | `GraphicFolder` has two jobs and shares a static memo with `GraphicPosts` | D-3020 |
| P-12 | should-fix | The `GraphicReviews` port's nine methods; `WooGraphicReviews` three jobs | D-3021 |
| P-13 | should-fix, plausible | Fallbacks for `withLayers()`'s optionals that 1.9.0 always fills | Kept and recorded: the previous release's tests refuse them required (D-3022) |
| P-14 | should-fix | JPEG quality and the profile's embed in both print sheets | D-2985 |
| COH-T-5 | should-fix | `graphic/index.ts`, 552 lines, three jobs | D-3104 |
| COH-T-10 | should-fix | Staff's proof a second template and stylesheet. Also walkthrough D-8 | D-2827 |
| ALL-A-7 | should-fix | `REASONS_LENGTH = 2009` by hand; its copy's numbers literal. ALL-R-2 the same | D-2972 |
| ALL-B-1, ALL-B-2 | should-fix | The close-up's key and the shelf's sorts restated | D-2971 |
| ALL-C-2 | should-fix | The unordered clock in three homes | D-2973 |
| ALL-C-3, ALL-C-4 | should-fix | `GraphicUploads` and `IndexJobs`, two jobs each | D-2980, D-2981 |
| ALL-E1 | should-fix | `PostGraphicHolds` restates `HoldingOrders::of()` | D-2974 |
| ALL-E3 | should-fix | The request's cart, else the session's, read twice | D-2975 |
| ALL-E4, ALL-E5 | should-fix | `WooKits` three jobs; `WooPartLayers` two | D-2982, D-2983 |
| ALL-F-9 | should-fix | The same order-of-subject expression in `BuildBox` and `GraphicReviewBox` | With SEC-4, D-2832 |
| P-2, P-5, P-16 to P-18, P-20 | minor | A retention date, a prefix, the unused gate, a false positive, the settings merge, merge leftovers | D-2837, D-2984, D-3025 |
| COH-T-3, COH-T-4, COH-T-6, COH-T-7, COH-T-9 | minor | A forced layout, a move restated, duplicate selectors, the lightness formula, field IDs | D-3100, D-3106, D-3101, D-3102, D-3105 |
| ALL-A to ALL-F's other minors | minor | Copies in the domain, services, adapters and ports | D-2984, D-3025, D-3026 |
| ALL-J-4, ALL-J-5, ALL-K-1, ALL-Q-6, ALL-T-11 | minor | Copies in the tools and tests | D-2866, D-2882, D-2960 (the rest held in the shrinking list) |
| ALL-G-3, ALL-G-7, ALL-H-2, ALL-I-1, ALL-I-4, ALL-I-10, ALL-I-11 | minor | See dimension 1's evidence above | Open |

## 2. Anti-patterns

`tools/core-tables-allowed.txt`, the tables read outside WooCommerce's CRUD, now has five entries, two of them group S's (S2 handback).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| P-7 | should-fix | The deck line's name looked up three times past the port; `PrintFileHooks` holds logic | D-2985 |
| P-8 | minor | `GraphicOrderHooks` writes and reads line meta and orchestrates | D-2984 |
| ALL-C-1 | minor | No gate keeps WordPress out of `src/Service` and `src/Port` | Recorded: D-020 stands (D-2884); its examples moved (D-2973) |
| ALL-I-9, ALL-I-13 | minor | Template `@var` shapes; a non-null cast | Open |

## 3. Security

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| SEC-1 | should-fix | The review's lock assumed `add_option()` fails on a taken name; core upserts, so two Refuse clicks refund twice. With TEST-6 and SEC-8 | A repository lock, insert-or-fail and a compared takeover (D-2830) |
| SEC-2 | should-fix | A sign-in carries every session graphic to whichever account signs in | Only a sign-in the shop's own pages sent (D-2831) |
| SEC-3 | should-fix | SECURITY.md said 1.10.0 adds no sign-in hook. DOCS-3 the same | D-2831 |
| SEC-4 | should-fix | The staff rule in three homes. P-15 and ALL-F-9 with it | `Support\StaffSeesGraphic`, the strict rule (D-2832, Zach's call) |
| ALL-O-15 | should-fix | ASSURANCE.md claims a limit per address on every public route; the graphic's read and delete take none | A count on both (D-2839) |
| ALL-N-2 | should-fix | The dev proxy's refused paths pass when spelt otherwise | D-2862 |
| SEC-8 to SEC-11, ALL-E8 | minor | Approve outside the lock, classic confirmations without a same-origin check, the REST nonce in GET URLs, unescaped `glob()` | D-2830, D-2838, D-2876 (SEC-10 answers 404 for a stale nonce), D-2836 |
| ALL-I-12 | minor | A selector without `CSS.escape` | Open |

## 4. Privacy and data handling

What holds: ordered graphics kept on erasure (D-2103); print files sRGB (D-2237); the folder's keyed names (D-2700).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| P-1 | should-fix | The sixth upload could free a graphic the cart holds | D-2833 |
| ALL-E13 | should-fix | `PostGraphicHolds` read-modify-write with no lock, the write's answer dropped | A compared swap on postmeta, retried (D-2836); see Owner calls |
| UPD-2 | should-fix | The leftovers' sweep read the first 2,000 files in directory order. PERF-8 the same | D-2836 |
| ALL-G-1 | should-fix | Uninstall stopped on a queue row already gone and left graphics on disk | D-2838 |
| SEC-5, SEC-6 | should-fix | The privacy policy's text was 1.9.0's; guests' ordered graphics never exported | D-2834 |
| ALL-L-1 | should-fix | `GraphicCheckoutTest` read the kit's line, not the deck's | D-2953 |
| ALL-O-2 | should-fix | PRIVACY.md named four cart keys, not `cbuild_graphic` | PRIVACY.md's cart row (W-docs) |
| SEC-7, UPD-1, UPD-7, UPD-8, P-3, ALL-O-3 | minor | Another image kept the one it replaced; the refusal lock past uninstall; order meta deleted on uninstall; ended statuses in three homes; Site Health's new tests unlisted | D-2833, D-2830, D-2838, D-2837, PRIVACY.md |

## 5. Accessibility

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| DOCS-5 | should-fix | A11Y.md's 1.10.0 section missed four controls. UX-10 with it | D-2885 |
| ALL-M-3 | should-fix | No browser test opens the three new settings cards with axe | D-2930 |
| Walkthrough D-9, D-11 | not graded | A theme's transition fading the focus ring; the confirmations under the bar | 275b28fe; D-2823 |
| UX-6, ALL-I-8 | minor | "Open the original" unnamed; the form's keypad and lengths with no script | D-2922, D-2924 |
| ALL-I-6 | minor | Duplicate `id="_wpnonce"` on the import screen | Open |

## 6. Internationalisation

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| UX-3 | should-fix | The proof lacked `dir="ltr"` and mirrored an off-centre placement in RTL | D-2827 |
| ALL-H-1 | should-fix | The graphic on the deck's photo placed by `left`, which RTL flips | From its inline start (D-2828) |
| UX-4 | should-fix | "build" translated "ensemble" | D-2888 |
| UX-7, ALL-A-4, UX-8, UX-12, UX-13 | minor | `_n()` keyed on the total; a colon outside a string; a translator comment; French units | D-2920, D-2984, D-2923, D-2888, D-2924 |

## 7. SEO

COH-T-8, the "graphic gone" link without the rail's state link, was the only finding; fixed (D-3103).

## 8. Performance

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| PERF-1 | should-fix | ImageMagick held the print file about three times in PHP | Written to the disk with its profile there (D-3051) |
| PERF-2, ALL-L-2 | should-fix | The print and upload benchmarks drew flat bands | A photo and heavy art, PHP's memory held (D-3050, D-2959) |
| PERF-3 | should-fix | A 600 DPI sheet past a common ImageMagick policy, refused as a generic failure | The limits read first, a refusal by name (D-3052) |
| ALL-A-2 | should-fix | The Build tab's unprimed product loads | D-2970 |
| ALL-D-1 | should-fix | My builds' queries per saved build with a graphic | D-2978, D-3070 |
| ALL-D-2 | should-fix | `BoardPicture`'s sizes knew nothing of the stacked board | D-2977 |
| PERF-4, PERF-5 | minor | A placement ran the fit engine; a cart add worked the build out three more times | D-3055, D-3054 |
| PERF-9, ALL-L-4, ALL-L-7 | minor | BENCHMARK.md's 1.10.0 section; single requests held to a p95; the reports copied | D-2886, D-3057, D-2958 |
| PERF-6, PERF-7 | minor | Parts read per slot; the purge's page loads orders twice | Open: no commit or decision names them |

The measured figures:

- Cart add with a graphic: 56 queries to 42 (D-3054, D-3059).
- Placement: 35 queries to 25; a drag's median from 2.6 to 6.1 ms (D-3055).
- ImageMagick's print file: 6.4 s at 300 DPI, 26 s at 600 DPI against 30 s (perf handback).
- GD's print file with a photo: 3.5 to 4.1 s at 300 DPI against 4 s, a rise of 241 MB against a ceiling of 266; 10 to 11.9 s at 600 DPI against 12 s, 768 MB against 787 (D-3060, D-3061, gd-print handback).
- A rotated photo's upload at 50 MP: 9.9 to 11.5 s, held to 15 s (D-3082).
- The purge with HPOS on: 17 queries a graphic (D-3056).

## 9. Testing

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| TEST-1 | should-fix | AR tests waited on the button, not the model. Covers #276, #310, #316 | D-3002 |
| TEST-2 | should-fix | `still()` and `open()` in `3d.spec.ts` wait on the frame count; `settled()` reads a mark set a frame late | Open: no lane took it |
| TEST-3 | should-fix | Fixed waits in place of the event. ALL-K-5 and ALL-K-8 its class | In part: the layout-shift tests (D-3007); nine waits left, each needing a signal from the builder's script |
| TEST-4 | should-fix | Admin save helpers returned before the save | D-3001 |
| TEST-5 | should-fix | Open flakes without a fix or a quarantine | In part: #292, #278, #308 to #310, #316 fixed; #277 open; no "flaky" label |
| TEST-6 | should-fix | The lock's stale takeover untested | D-2830 |
| ALL-K-3, ALL-M-2 | should-fix | Shared kit changes undone at the test's end; a fixture that kept what tests saved | D-3000, D-3003 |
| ALL-M-1 | should-fix | The cart test could not fail without a script | D-3004 |
| ALL-N-4 | should-fix | The flake sorter passed PHPUnit an undecoded name | D-2863 |
| TEST-7, TEST-9, ALL-L-5, ALL-L-6, ALL-L-8, ALL-Q, ALL-R, ALL-T, most of ALL-K and ALL-M | minor | Adapters' failure paths, CI-only checks, assertions that couldn't fail, doubles, fixtures | TEST-7's commit; D-2865, D-2866 in part; D-2950 to D-2969; D-3005, D-3006, D-3008 to D-3010 |
| TEST-10 to TEST-12, ALL-M-7, ALL-M-15, ALL-L-3, ALL-P | minor | Page-wide selectors, staff's refusal never driven in a browser, Chromium-only layout shift, a running state behind an `if`, the visual spec unrun, warm sessions, the integration tests' part 1 | Open (D-3008's "Not done"; the tests-PHP handback) |

Coverage and mutation, from the handbacks: the domain at 3,011 of 3,011 lines and 3,165 of 3,165 branches (upload caps); `test:coverage:all` at 98.67 %, 25,540 of 25,883 lines; Infection against `origin/main` 1,863 mutations at 100 % MSI with 4 timeouts, the domain's 614 at 100 %; StrykerJS 400 killed, 100 % (tests-PHP handback). Unit tests 5,120 with 29,537 assertions and integration 1,496 at the cart thumbnail's tip; Vitest 118 files, 1,868 tests.

## 10. Upgrades and compatibility

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-S-21 | should-fix | `shop_switches`' closed enum breaks the next release's rollback | No enum on the switch list or the settings' choices (D-2900) |
| ALL-Q-1 | should-fix | The rollback test's fixtures were 1.9.0's and never held a followed switch | D-2901, D-2903 |
| ALL-A-1 | should-fix | The Build tab's Shop default left the kit's stale value. ALL-T-12 with it | D-2902 |
| ALL-S-1 | should-fix | The delivery filters lacked the graphic's lead days | `graphic_lead_days` (D-2904) |
| DOCS-1 | should-fix | The API snapshot blind to admin-post actions, `switch_defaults` and refusal codes | D-2885, D-2927 |
| UPD-3 | should-fix | The print job cancelled on deactivation and never queued again | D-2835 |
| ALL-N-1 | should-fix | The pin check read an alpha's version as none | D-2861 |
| ALL-O-7 | should-fix | HOOKS.md said ImageMagick's memory was held to PHP's | D-2886, D-3052 |
| UPD-4 to UPD-6, ALL-S, ALL-O's minors | minor | The key's adoption, a failed sweep, the job's group, the documents | D-2838, D-2836, D-2835, D-2880 to D-2889 |

The update from every release a shop could update from runs in `npm run upgrade:all -- --release`; it found D-3123 on the way (below).

## 11. Resilience and error handling

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| CI-1, ALL-N-3 | should-fix | The stash and self-wait hooks skipped lines after a quoted `<<EOF`, and passed wrapped commands | D-2860: 82 and 45 cases, under macOS's awk and mawk |
| ALL-E2 | should-fix | A WooCommerce session handler put in place of WooCommerce's never saved the graphic's owner | `Adapter\SessionKept` (D-2976) |
| CI-2 to CI-6, ALL-J-6, ALL-G-6 | minor | Gates that passed without having run | D-2864, D-2865 |
| UPD-5, ALL-E6, ALL-E7 | minor | A failed sweep stopping the purge, an hourly log, print sheets decoded without a named coder | D-2836, D-3026, D-3023 |
| ALL-H-3 | minor | Drag and drop with no rejection handler on the editor's chunk | Open |

## 12. UX and content

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| UX-1 | should-fix | "can't be added to the cart yet" left in two places. Also walkthrough D-5 | D-2820 |
| UX-2 | should-fix | readme.txt said the graphic is off until a kit turns it on | D-2885 |
| COH-T-1 | should-fix | The upload link put the first swap on row two | D-2812 |
| COH-T-2 | should-fix | No room kept on the deck step for the upload line | D-2814 |
| UX-5, UX-11, UX-14, UX-15, ALL-F-3 | minor | The shop's own reasons unfiltered, "JPEG or PNG", the refused email's claim, the file field's description, a review's unknown refund read as made | D-2926, D-2925, D-2888, D-2921, D-2826 |

The walkthrough's defects at 2385196c: D-1, D-2 and D-3 (group O, D-2815 to D-2819), D-4 (D-2825), D-5 (D-2820), D-6 (D-2821), D-7 (D-2826, then D-3133 after walk2), D-8 (D-2827), D-9 (275b28fe), D-10 (D-2822), D-11 (D-2823), #304 (D-2824).

## Found while the fixes landed

None reached a release; the demo was not touched.

| Item | Found | Outcome |
| --- | --- | --- |
| D-2807 | CI's zip lifecycle: a bare install made the graphics' name key | The key is made by the first file stored; the migration goes |
| D-2940, D-2941 | Plugin Check on the readme's changelog length; a json5 advisory on 12 December | Fixed |
| D-2942 | CI failed twice on 6f2d1b2a: Plugin Check reads a file's first 50 lines and the guard was on line 52; a catch with no variable broke the PHP 7.4 parse of `uninstall.php`'s files | Gates 17 and 39 refuse both, with fixtures |
| D-2943 to D-2945 | The static job's timeout; two visual baselines; the object cache's and Yoast's downloads | Fixed |
| #321, D-2946 | Zach's screenshot from the demo under Kadence: the editor drew the graphic small, top left | The graphic's two images keep their given size |
| walk2, at 9246449d | Walkthrough D-7 not fixed; N1 (the order page's image as tall as the art), N2 (the emails' pictures losing `cid:` and shape), N3 (the board picture bare after Fill on Kadence and Storefront), N4 ("cant" in plain-text emails), N5 (the stage's shift at 820 by 1180); the caps' kept JPEG 140 B larger | N1 to N4 and D-7: D-3130 to D-3135; N5: D-3150; the caps: D-3080, D-3081. N3 was the only blocker raised anywhere in the release |
| GD print budgets red with a photo | Perf handback flag 1 | D-3060, D-3061 |
| D-3120 | The update run failed twice at the 1.9.0 login: WordPress 7.2's `wp_attempt_focus()` selected the username as Playwright typed the password | Login waits for the page's own focus; no red run, the failure's picture is the evidence |
| D-3121 | `painted()` (D-3007) and the held editor room (#320, D-3100), each green alone, timed out together on a lazy picture inside a closed `<details>` | `painted()` leaves out a picture the browser is not rendering |
| D-3122 | gitleaks on the tests' made-up hex tokens | Allowed by pattern |
| D-3123 | `npm run upgrade:all -- --release` from 1.0.0: "0 kits read where 1.0.0 read 3"; a migration saved whole products while the kit class was unhooked, retyping kits as simple | Migrations write a kit's documents alone |
| walk3, at 86da5a1b | Everything earlier fixed; the Cart block's thumbnail as tall as the art; four notes and a residual | D-3160; the refuse button's words D-3161; the rest under [Open after the tag](#open-after-the-tag) |
| D-3162 | The oldest leg's double locator in the thumbnail test | Fixed |
| D-3170 | D-3150 moved the speed gate's deck moment from a median of 104 ms to 136, and CI failed it once at 224 | One resize observer reads and writes the sizes a frame later |
| Benchmark job | 46 queries against 45 once, green on a rerun | The job queue's timing (lead) |

## Rejected and merged

Rejected on the code by the verifiers, and not counted:

- **P-10** (D-2694 decided it) and **P-19** (D-2710's path guard).
- **ALL-A-3, ALL-A-8, ALL-G-2, ALL-I-2, ALL-I-3**: `CountsInWordsTest` holds each number to its constant (D-2024, D-2293, D-2330, D-2449).
- **ALL-F-5** (D-219), **ALL-H-4** (pinned both sides; D-2203), **ALL-I-7** (D-631).
- **DOCS-2** in its main part: the meta value is the token's name. Its remainder stands as a minor.

Re-graded by the verifiers: SEC-7 and UPD-1 to minor; P-2, P-3, P-5, P-8 and UX-5 to minor; PERF-4, PERF-5, TEST-9, CI-2 and DOCS-4 to minor; ALL-C-1, ALL-D-3, ALL-F-3 and ALL-F-4 to minor; ALL-G-3, ALL-H-2, ALL-I-1, ALL-I-4, ALL-I-10, ALL-I-11, ALL-J-4, ALL-J-5 and ALL-K-1 to minor; ALL-O-3 to minor. ALL-E13 was raised to should-fix.

Folded into the finding kept: P-3 into UPD-8; P-15 into SEC-4; TEST-8 into UX-9; PERF-8 into UPD-2; DOCS-3 into SEC-3; ALL-R-2 into ALL-A-7. COH-T-10 and UX-1 repeat walkthrough D-8 and D-5 and are counted once, as findings. ALL-A-4's SwitchTermFields half is UX-7's; ALL-K-8's three older lines are TEST-3's.

## Counts

Counted from each verifier's verdicts. The second pass's figures are the verifiers' own; the first pass's are counted from each verdict in VERIFIED-SEC-UPD.md, VERIFIED-PERF-TEST-DOCS.md and VERIFIED-UX-COH.md, with TEST-6, which VERIFIED-SEC-UPD.md lands with SEC-1, as a should-fix.

| Set | Should-fix | Minor | Total |
| --- | --- | --- | --- |
| SEC and UPD | 8 | 11 | 19 |
| PERF, TEST, DOCS and CI | 12 | 22 | 34 |
| UX, COH-T and COH-P | 17 | 24 | 41 |
| ALL-A to ALL-F | 17 | 30 | 47 |
| ALL-G to ALL-L | 5 | 38 | 43 |
| ALL-M to ALL-P | 10 | 56 | 66 |
| ALL-Q to ALL-T, with S-20, S-21 and R-9 | 3 | 44 | 47 |
| **Verified findings** | **72** | **225** | **297** |
| Rejected (whole) | | | 10 |
| Folded into another | | | 6 |

Blockers verified: 0. The walkthroughs' defects are apart: eleven and #304 at the freeze; at walk2 five new (N3 a blocker) and the caps' JPEG; one at walk3.

| Outcome | Should-fix | Minor |
| --- | --- | --- |
| Open at facf67f2 | TEST-2; TEST-3 and TEST-5 in part | ALL-G-3, ALL-G-7, ALL-H-2, ALL-H-3, ALL-I-1, ALL-I-4, ALL-I-6, ALL-I-9, ALL-I-10 to ALL-I-13, PERF-6, PERF-7, TEST-10 to TEST-12, ALL-M-7, ALL-M-15, ALL-L-3, and ALL-P's minors |
| Recorded, code unchanged | P-13 (D-3022) | ALL-C-1 (D-2884) |

Every other verified finding is fixed on `m20-graphic-orders`.

## 1.9.0's open items

| Item | 1.10.0 | Evidence |
| --- | --- | --- |
| ALL-F-1's rest: a login page answering 200 | Fixed | D-2640 |
| ALL-A-5: the unordered clock from an order's end | Built | D-2507, D-2690 |
| #274: REST routes piling up on one server | Fixed: a server per test, peak 1.56 GB to 303 MB | D-2603 |
| The flakes #268, #272, #273, #276 to #286 | Fixed but #277 | D-2489, D-2602 to D-2614 |
| COH-B5-5, `PartPhoto`'s raw read | Kept by Zach's call | D-2338 |
| `--cbuild-accent` | Done | `docs/AUDIT-1.9.0.md` |
| The 1.10.0 removals | Made: some went, some are aliases, the rest name 1.11.0 | D-2580 to D-2584 |
| The signed manifest | Waits for Zach's key, 2.0.0 | D-2775 |
| The screen reader passes | Owed | `docs/A11Y.md` |

## Owner calls

Answered by Zach, each recorded:

| Date | Call | Where |
| --- | --- | --- |
| 8 and 9 Dec | The plan's five answers; A4 and the removals in M20; 1.10.0 stays minor, 2.0.0 before the first outside shop | D-2490, D-2494 to D-2497, D-2774, D-2775 |
| 11 Dec | `graphic_lead_days` for ALL-S-1; `view.graphic` and `view.proof` private (S-5); jscpd on the tests and tools with a shrinking baseline, size ceilings on shipped code; the strict staff rule; a binned order keeps its hold (UPD-8); D-020 stands (ALL-C-1); #95 stays the canary's home | D-2904, D-2883, D-2882, D-2832, D-2837, D-2884, D-2881 |
| 12 Dec | The purge with HPOS on, 17 queries a graphic; a single cold request is a median of three; SETTINGS.md's line on the cap | D-3056, D-3057, D-3058 |
| 13 Dec | Caps of 50 MP and 25 MB; a JPEG at its own quality; the 50 MP photo at 15 s; the Cart thumbnail now; the refuse button reworded, WooCommerce's record and email to M21; keep N5's fix and cut the press cost; DPI bands and the faded copy (#323, #324) to M21 | D-3080, D-3081, D-3082, D-3160, D-3161, D-3150, D-3170 |

Decided by a lane and flagged, with no answer recorded:

- ALL-E13's compared swap on postmeta, a core-tables entry, in place of the option lock; and `PostGraphicHolds::keep()` throwing when its tries fail, which stops that checkout (S2 handback).
- SEC-10 answers 404 for a stale nonce, not 403 (S2 handback, D-2876).
- `graphic_white` and `graphic_print_type` lost their enums with the switch list, beyond the finding's words (D-2900, schema handback).
- The cart reads the lead days live, so a setting changed between cart and order changes the days said (schema handback).
- DOCS-9: Site Health's free-space test is critical sooner; English copy changed for UX-7 and UX-11 (D-2928, uxcode handback).
- `cbuild_graphic_not_on_deck` answers 409 on the add-item path, where it answered 400, a public status (D-3024); the 500-ticket cap is a constant (D-3026).
- ImageMagick's deflate level 1 makes print PNGs about a fifth larger; `ArtPlacing::holds()` kept as `@api` to 2.0.0 (perf handback).
- `PrintMemory` still asks 693 MB and 1,998 MB where an unturned graphic now takes 241 MB and 768 MB (D-3061).
- The JPEG floor of 70 (D-3081).
- D-3150 supersedes D-356 in part, and the #251 test now takes an injected lead (theme-shift handback).
- The unpaid refusal's words, and a square box for every line image in the Cart and Checkout blocks (D-3161, D-3160).
- The root sizes now update a frame later (D-3170), and `--cbuild-bar-size` and `--cbuild-stage-size` are public.
- The emails' `cid:` kept by an exact match, not by allowing it in kses site-wide (walk-fixes handback).
- TEST-9: the zip lifecycle is not in the handback (W-tools handback).
- DOCS-8: CLAUDE.md out of step. Step 5, gate 44 and `decisions-kept.sh` are in (2697b2ff, bb2827ce, c57eb655); gates 39 to 43 and the chunk budgets are not.
- ALL-L-3 not changed, plausible only (tests-PHP handback); #320's reverse case untested (ts-templates handback).

## Process notes

**Three walkthroughs found what the suites missed.** The first found eleven defects and #304 at the freeze, D-1 among them, every picture of a graphic build showing the stock deck. walk2 found the board picture bare after Fill on Kadence and Storefront (N3, a blocker) and the emails' pictures losing their `cid:`. walk3 found the Cart block's thumbnail. CI's update from 1.0.0 found the retyped kits (D-3123), which no unit or integration test held because none runs a migration with the kit class unhooked.

**Lanes landed on fast gates, their own tests and the integration suite, and CI ran the browser set** (Zach, 12 December). It kept the landing moving with up to three lanes at once. It also let two pairs of changes meet first in CI: `painted()` and the held editor room (D-3121), and the stage's strip and the speed gate (D-3170).

**The lead pushed twice with red gates.** CI failed twice on 6f2d1b2a for what no local gate read (D-2942). Both gates now read it.

**The update tool's login raced WordPress 7.2's focus script** under load and failed the landing's `npm run upgrade` twice (D-3120). The race couldn't be forced on a quiet machine.

**Load.** Lanes measured at load averages of 5 to 25 (design-PHP, perf, gd-print and tests-PHP handbacks). Time budgets went red locally and passed alone: the pick-timing test, ImageMagick's 600 DPI file at 24 to 37 s against 30 s, and the integration benchmarks. CI's run on facf67f2 measured the print files well inside their budgets (D-3163).

**Commits.**

- One helper's stray commit was amended (S handback, item 8), against the brief.
- Two commits carry another model's trailer (gd-print handback, flag 3).
- Two merges have git's default message with no trailer (0b39459f, 684cdbf0).
- Three commits lack the blank line after the subject (design-PHP handback).
- bff0915d carries a test meant for the next commit, said in D-3103.

The rest were not amended. No handback reports a `git stash`.

**A lane hit the usage limit** and the browser-test lane was taken over by a second agent (tests-e2e handback). The first design lane ran out of room before P-11 and P-12, and a second finished them (D-3020, D-3021).

## Open after the tag

| Item | Status | Owner | When |
| --- | --- | --- | --- |
| #319 | Two WebKit phone tests (`builder.spec.ts:1672`, `:2444`), flaky in CI; not fixed, a CI trace with `steady.ts`'s scroll logged suggested | M21 | 1.11.0 |
| #323, #324 | The graphic's DPI bands and the faded copy's strength on a dark theme | M21 | 1.11.0 |
| A refusal paid back by hand | WooCommerce's own refund record and its "partially refunded" email (walk3, D-3161) | M21 | 1.11.0 |
| The ticket's "Pay the shopper back yourself" | Stays after staff have paid | M21 | 1.11.0 |
| The kept JPEG | 140 B larger than its source at q85 (walk2, D-3081) | M21 | 1.11.0 |
| A shared `tab()` helper | For WebKit's Option-Tab in the browser tests (tests-e2e handback, D-3090) | M21 | 1.11.0 |
| The pick-timing test under load | `builder.spec.ts:2360`, 104 ms against 100 with two lanes running | M21 | 1.11.0 |
| Storefront's footer | Rises 14 px below the fold (walk3, N5's residual) | M21 | 1.11.0 |
| The emails' WebP graphic | Outlook desktop doesn't show it (walk3) | M21 | 1.11.0 |
| The speed gate's width press | Now its longest moment (press-cost flag 3) | M21 | 1.11.0 |
| `--cbuild-bar-size`, `--cbuild-stage-size` with `inherits: false` | Removes the last whole-page restyle; changes what a theme reads below the root (press-cost flag 2) | Zach, then M21 | 1.11.0 |
| Lane briefs | Cap long local browser runs | M21 | 1.11.0 |
| #322 | The local object-cache leg loses Redis about once a full run under load; Predis' read timeout suspected (object-cache handback) | M21 | 1.11.0 |
| `GraphicBuildShownTest` | Failed once in eight runs, its error not captured (walk-fixes handback) | M21 | 1.11.0 |
| TEST-2, TEST-3's nine waits, TEST-5's #277 and label | See dimension 9 | M21 | 1.11.0 |
| The open minors | Listed under [Counts](#counts) | M21 | 1.11.0 |
| #317, #318 | Storefront dark's visual start shots; `GraphicRouteTest`'s refusal after earlier tests | M21 | 1.11.0 |
| #93, #177, #197, #249, #253, #267 | Close once the release's full runs pass without them (PLAN.md) | Lead | At the merge |
| The flags above | Each a lane's call awaiting Zach's word | Zach | Open |
| The signed manifest; the screen reader passes | As before | Zach | Open |

## For Zach

1. **Scores after fixes**: 9, 9, 9, 10, 9, 10, 10, 9, 6, 9, 9, 9. Testing is the low one: TEST-2 was never taken, TEST-3's nine waits need signals from the builder's script, and #319 is open.
2. **Final CI on facf67f2 green**: integration 16 of 16 jobs (run 49225537191) and browsers 52 of 52 (run 49225533625). The benchmarks: a local run could not be made quiet (load 6 to 7, `fseventsd` holding a core), and there the state route read 172 ms where CI read 89, with ImageMagick's 300 and 600 DPI files at 9.0 and 30.9 s against 8 and 30, and GD's refusals at 13 ms against 10. CI's runner, on facf67f2, measured them well inside: ImageMagick 4.8 s and 14.7 s, GD's refusals 2.8 and 3.5 ms, GD's files 3.2 and 9.4 s. CI's numbers stand (D-3163).
3. **The flags under [Owner calls](#owner-calls)** are lanes' decisions with no answer from you. The public ones: the 409 (D-3024), the two schemas' enums (D-2900), the square line images (D-3160), and whether to register the two size properties with `inherits: false`.
4. **`PrintMemory`** asks far more than a print now takes (D-3061). Lowering it is your call.
5. **CLAUDE.md** is in step for step 5 and gate 44, not for gates 39 to 43 or the chunk budgets (DOCS-8).
6. **The signed manifest** and **the screen reader passes**, as before.
