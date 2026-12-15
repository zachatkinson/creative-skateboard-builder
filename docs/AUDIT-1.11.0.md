# Release audit: 1.11.0

The whole codebase at the landed M21 stack, read in two passes. As D-1091 sets, the audit read the whole tree, not the milestone's diff, and Zach's rule of 14 December held for both passes: every solvable finding fixed in M21, minors included.

**The first pass**, frozen at 5f62bdcf on 14 December 2026. Every file in each area was read whole against all twelve dimensions, and fresh verifiers told to disprove every finding checked each one on the code at 5f62bdcf; where a verifier corrected a finding, the corrected form stands. Raised: 351 findings. Verified: 328, 0 blockers, 49 should-fix and 279 minor, with 17 refuted and 6 folded into the finding they repeat. One walkthrough stood before it, at 8de102c9; its sixteen defects are listed apart, as "walk-n", so they aren't read as decisions. Lanes F to P fixed them; at 3dcbd26a every one of the 328 is fixed (see [Counts](#counts)).

**The second pass**, at 5388ae25 on 14 December, once the first pass's fixes had landed: the spec review, the milestone's diff audit and six area reviewers reading the fixes and the code around them, then a verifier on every row. 62 ids, 58 verdicts, 57 confirmed and 1 rejected; 20 should-fix and 37 minor. Lanes Q, R, S and T fixed them (D-3540 to D-3610). Each fix round was read again by a fresh reviewer, and each read raised a smaller round: at 770e46ec, five (N-1 to N-5, 3 should-fix), which lane U fixed with the three left in part and three notes (D-3620 to D-3630); at 36fb1911, six (NF-1 to NF-6, 2 should-fix), which lane V fixed with I-2 (D-3640 to D-3648); and at c24df689, eight minors (N2-1 to N2-8), with no blocker and no should-fix left. Lane W fixed the eight (D-3660 to D-3667), its handback green at ecb30287. See [The rounds](#the-rounds).

Each finding below gives the lane, commit and decision that fixed it. The full first-pass list, one row a finding, is the [Finding map](#finding-map) at the end.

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
- [The walkthrough](#the-walkthrough)
- [Found while the fixes landed](#found-while-the-fixes-landed)
- [The second pass](#the-second-pass)
- [The rounds](#the-rounds)
- [Rejected and merged](#rejected-and-merged)
- [Counts](#counts)
- [1.10.0's open items](#1100s-open-items)
- [Owner calls](#owner-calls)
- [Process notes](#process-notes)
- [Open after the tag](#open-after-the-tag)
- [For Zach](#for-zach)
- [Finding map](#finding-map)

## How it was run

The working papers are in `work/m21-release-audit/` (the first pass's briefs, each area's report, each verifier's file and the jscpd baselines' review), `work/m21/audit2/` (the second pass: each reviewer's file, VERIFIED.md, FIX-BRIEF.md and AFTER-FIXES.md) and `work/m21/` (the walkthrough, the lanes' handbacks, RECONCILE.md and FOR-ZACH.md), outside what git tracks.

**The frozen checkout.** `csb-m21audit` at 5f62bdcf, read only: no writes, no git command that writes, no `git stash`, no install, no wp-env site (BRIEF.md). Lanes E and F's work and the milestone's open issues, #324 to #354, were given to the auditors as known and not reported again. Lane E's `40e73302` (#329's ALL-P minors) was not in the frozen tree, so six findings the verifiers confirmed were already fixed on `m21-ux` (see dimension 9).

**The walkthrough first.** Taken on lane 3 at 8de102c9 before any review, as M11 taught: Chromium, Twenty Twenty-Five and Kadence's dark scheme, English, French and right to left, desktop and 390 px (WALKTHROUGH.md). It found sixteen defects, which lanes E and F fixed (D-3270 to D-3274, D-3290 to D-3300).

**The first pass, by area.** Twenty-three reports, each reading every file of its area whole against the twelve dimensions, with a continuation where an auditor ran short of room:

| Prefix | Area |
| --- | --- |
| ALL-A | `src/Admin` |
| ALL-B | `src/Domain` |
| ALL-C | `src/Service` |
| ALL-D | `src/Front` and `templates/` |
| ALL-E | `src/Adapter` and `src/Port` |
| ALL-F | `src/Order`, `Cart`, `Words`, `Support`, `Install`, `Health`, `Rest`, `Wiring`, `Hooks`, `Repository`, `Privacy`, `Updates`, `Abilities`, `Cli`, the container and the entry files |
| ALL-H | `assets/src`: the builder's, the admin's and the cart's TypeScript and stylesheets |
| ALL-I, ALL-I2 | `tools/`, `.github/`, `.githooks/` and the root config |
| ALL-J, ALL-J2 | `tests/e2e` (J2: three specs read whole) |
| ALL-K, ALL-K2 to ALL-K5 | `tests/Unit`, `tests/Benchmark`, `tests/Support` |
| ALL-L, ALL-L2 to ALL-L5 | `tests/Integration`, `tests/js`, `tools/integration` |
| ALL-M, ALL-M2 | The living documents |

Fresh verifiers checked every finding on 14 December: V1 (A to C), V2 (D to F), V3 (H, I, I2, M, M2), V4 (J, J2, L to L5) and V5 (K to K5). A separate read-only review checked every entry of both jscpd lists at 440c9d13 (BASELINE-REVIEW.md): the plugin's four are file heads, and most of the tests' 273 are real copies, which ALL-L-1, ALL-K5-3 and lane M's ratchet (D-3468) take up.

**The fixes.** One brief for each pass (FIX-BRIEF.md): every confirmed finding fixed at its verified severity, minors included; a should-fix test first; a fix to a test that can't fail proved by a deliberate break; no floor or budget moved without Zach, no test weakened, no `git stash`, no amend, no `--no-verify`. A finding that needs Zach is written up, not built.

| Lane | Findings | Decisions | Landed |
| --- | --- | --- | --- |
| F, the walkthrough | walk-5 to walk-16 | D-3290 to D-3300 | 343dcdb2 |
| G | ALL-A, ALL-B, ALL-C, ALL-K3-8 | D-3310 to D-3339 | e6534df6, a5e8edb1 |
| I | ALL-H, ALL-I, ALL-I2, ALL-M (but M-4, M-10 to M-12), ALL-M2 | D-3340 to D-3355, D-3360 to D-3369 | 0cf20057 |
| H | ALL-D, ALL-E, ALL-F | D-3400 to D-3424, D-3370 | Yes |
| J | ALL-J, ALL-J2, ALL-L to ALL-L5 (but L4-4) | D-3430 to D-3440, D-3450 to D-3453 | Yes |
| K | ALL-K to ALL-K5 | D-3370, D-3387, D-3388 | Yes |
| M | ALL-M-4, ALL-M-10 to ALL-M-12 (CLAUDE.md), slevomat for ALL-C-11, C-12, C-15, the test files' split, gate 46, the duplication ratchet | D-3460 to D-3474 | Yes |
| N | ALL-L4-4's query a part | D-3500 to D-3503 | Yes |
| O | The integration classes' split by job | D-3510 to D-3516 | Yes |
| P | The first pass reconciled (RECONCILE.md), the four left in part, the tests' clones, the browser map | D-3520 to D-3531 | Yes |
| Q | The second pass's A, U, P, G-5, D-3, D-5, D-12, D-14, D-15 | D-3540 to D-3559 | Yes |
| R | The second pass's D-2, D-4, D-6 to D-11, D-16, D-17, U-2, G-3 | D-3560 to D-3571 | Yes |
| S | The second pass's D-1, D-18, T-1 to T-8, SR-3, G-1, G-2 | D-3580 to D-3592 | Yes |
| T | The second pass's SR-1, SR-2, S-1 to S-3, P-1, P-2, G-4, G-6, G-7 | D-3600 to D-3610 | a6a32c67 |
| U | N-1 to N-5, A-12's rest, A-14, T-1's rest, AP-1, AP-2, I-1, the Redis placement cap | D-3620 to D-3630 | 36fb1911 |
| V | NF-1 to NF-6, I-2, the Infection diff, the oldest leg's placement count | D-3640 to D-3648 | c24df689 |
| W | N2-1 to N2-8 | D-3660 to D-3667 | ecb30287, handback green in 65 minutes |

**CI.** Pull request #356. The full runs on f7f23ac9 failed (OrderEmailTest on the HPOS sync leg, D-3415; WebKit's #355), and on 440c9d13 twelve browser shards failed on a pipe under pipefail (D-3471, 89230a84). Lane J's full browser run 49404357809 was green; lane P's integration (49446850169) and full browser (49446853528) runs were green on 6af7a585; lane S's are 49471417965 and 49471421157. The pull request's run on 770e46ec passed (49481782677); run 49505271458 on 3dcbd26a was cancelled before its static, integration and browser jobs finished. The full run 49526034996 on bab60c40 had 57 jobs green and 1 red: "Integration (oldest)", `PlacementColdQueriesTest` at 24 queries of the plugin's own against 23, which lane V traced to WooCommerce before 11.3 and fixed (c24df689, D-3648). The final full run on the landing tree: The final full run, 49609582760 (`job=all`) on 8719a3f6, was green, 58 of 58 jobs, after its rtl shard was run again on #253 (reopened in milestone 22).

## Scores

The rubric (Zach, 8 December): **10** no finding; **9** minors only; **7 to 8** should-fixes, none systemic; **5 to 6** several should-fixes or a systemic gap; **3 to 4** a blocker; **0 to 2** several blockers. "As found" rolls up every first-pass finding the verifiers confirmed, each counted once, under the dimension the verifier gave it, else the first the auditor named (ALL-H-6 moves to Resilience by V3's verdict; ALL-A-4's rest stays in DRY and SOLID). The walkthrough's defects were not graded by a verifier; where they weigh on a score, the reason says so. The second pass's own scores and the read at 770e46ec are in [The second pass](#the-second-pass). The earlier columns are from `docs/AUDIT-1.10.0.md` and `docs/AUDIT-1.9.0.md`.

| # | Dimension | 1.11.0 as found | 1.11.0 after fixes | 1.10.0 as found | 1.10.0 after fixes | 1.9.0 as found | 1.9.0 after fixes | Why, as found (should-fix, minor) |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | DRY and SOLID | 5 | 8.5 | 5 | 9 | 5 | 9 | 26, 62. Several should-fixes in every layer, and two systemic gaps: values the domain owns written again in words and literals (ALL-A-1, A-3, A-5, K3-2), and test plumbing with no home, about 25 unit tests walking `src/` past `SourceCode` (ALL-K5-3) and the browser specs' copied plumbing (ALL-J-3, J-4, J2-8 to J2-12) |
| 2 | Anti-patterns | 9 | 9.5 | 7 | 9 | 7 | 10 | 0, 18. Minors only: style the code mostly keeps and no tool held (ALL-C-11, C-12, C-15), wording decided in templates (ALL-D-7), one handler holding its flow (ALL-D-8) |
| 3 | Security | 8 | 9 | 6 | 9 | 6 | 10 | 1, 10. One should-fix, none systemic: HOOKS.md, SECURITY.md and SPEC.md name `edit_shop_orders` where the staff rule asks the order's own `edit_shop_order` (ALL-M2-1). No code finding above minor |
| 4 | Privacy and data handling | 9 | 8.5 | 5 | 10 | 6 | 9 | 0, 5. Minors only: the archive's cap said nowhere (ALL-C-17), PRIVACY.md short of `graphic_least_dpi` (ALL-M-9), test orders never deleted (ALL-J-5), no log check for personal data (ALL-K-8), the cookie guard missing `wc_setcookie` (ALL-K3-10) |
| 5 | Accessibility | 9 | 8 | 7 | 9 | 5 | 10 | 0, 3. Minors only: A11Y.md's 1.11.0 step not yet written (ALL-M-6), a contrast helper reading a see-through ground as black (ALL-J2-6), a row named by spaces (ALL-L4-11). The walkthrough's keyboard pass at 390 px found nothing |
| 6 | Internationalisation | 6 | 9 | 6 | 10 | 7 | 10 | 3, 9. Three should-fixes, two of one gap: sentences joined by a space in PHP past D-1794 (ALL-D-2, F-8), and a second "in" with no context (ALL-K3-3). Scored as 1.10.0 scored its three with two of one gap |
| 7 | SEO | 9 | 9.5 | 9 | 10 | 10 | 10 | 0, 2. Minors only, both in tests: no positive control on the plain page's robots (ALL-L-7), a stale Yoast version in a docblock (ALL-L2-14) |
| 8 | Performance | 6 | 8.5 | 5 | 9 | 6 | 10 | 4, 13. A systemic gap: query-count tests that can't see a query a part, measured past the page's cap, at one size or with slack (ALL-L-3, L2-1, L2-2, L3-3, L4-4, K2-14), and behind one of them a real query a part on a cold step (ALL-L4-4, found by lane J). With them the Build tab's single-term lists (ALL-A-6) |
| 9 | Testing | 5 | 9 | 5 | 6 | 6 | 7 | 8, 109. Eight should-fixes and two systemic patterns of minors: assertions that can't fail (ALL-K2-1, L2-3, K3-1, K3-4 among the should-fixes; K2-6, K5-8, L4-9, L5-3 among the minors), and state a test leaves for the next (ALL-L5-4; L-12, L2-6, L3-9, L4-1, L5-6, K4-12, K2-13) |
| 10 | Upgrades and compatibility | 6 | 8.5 | 5 | 9 | 6 | 9 | 4, 13. A systemic gap: the API snapshot and HOOKS.md blind to 1.11.0's refusal codes and the pay-back (ALL-M-1, M-2, M-3). With it a replaced WooCommerce session handler passed over (ALL-E-1, D-2976's check left in one place) |
| 11 | Resilience and error handling | 8 | 9.5 | 7 | 9 | 6 | 9 | 1, 16. One should-fix, none systemic: the browser tests hear the plugin's script errors but not its failed requests or warnings, half of AUDIT.md's rule (ALL-J-1). Minors across the tools (ALL-I-2, I2-2) and the scripts (ALL-H-6 to H-8) |
| 12 | UX and content | 6 | 9 | 6 | 9 | 6 | 10 | 2, 19, and the walkthrough's sixteen. Verified: staff's Build box and ticket ask for the graphic without the order and show none (ALL-F-1), and a finding's link worded "The kit's slots" opens the presets (ALL-K2-2). The walkthrough found five more should-fix defects (walk-5 to walk-9) and #347's, which weigh it to 6, as 1.10.0's walkthrough did |

**Total as found: 86 of 120** (after fixes, 106.5), against 1.10.0's 73 and 1.9.0's 76. The thirteen points are in anti-patterns, privacy and accessibility, minors only this time; security and resilience, one should-fix each; and performance and upgrades, a point each. DRY, testing and UX stand where 1.10.0 found them.

**Against the lead's estimate of about 89.** This count is three lower. Three scores sit at the low end where a roll-up across areas lands below any one area's own score:

- **Internationalisation, 6.** Areas D and F scored it 8 and K3 7, each seeing one should-fix. Across them there are three, and two break one rule (D-1794). 1.10.0 gave the same shape 6.
- **Performance, 6.** Each area saw one or two weak query-count tests. Together they are one gap, and ALL-L4-4 showed it hid a real query a part (16 queries for 4 cards, 36 for 24).
- **UX and content, 6.** The verified findings alone would give 7 or 8. The walkthrough's five should-fix defects at 8de102c9 were open in the frozen tree, and 1.10.0 counted its walkthrough the same way.

Taking those three at 7 each gives 89.

**After fixes.** Scored by fresh reviewers, read only, from the code at each tree, every finding not fixed counted against its dimension. The final column is the release's "after fixes": c24df689, once lane V had landed, before lane W's eight minors. Each column before it is a round, read after a fix lane landed:

- **770e46ec**, the second pass's re-read once lanes Q, R and S had landed (`work/m21/audit2/AFTER-FIXES.md`), before lane T;
- **36fb1911**, after lanes T and U (FINAL-SCORES.md);
- **c24df689**, after lane V (FINAL-SCORES-2.md).

| # | Dimension | As found, 5f62bdcf | 770e46ec | 36fb1911 | After fixes, c24df689 | Verdict | What still costs it: code | What still costs it: process |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | DRY and SOLID | 5 | 7 | 8 | 8.5 | Pass with notes | N2-1 (three Site Health methods differing in a property), N2-2 (the step name's second PHP home and its TypeScript copies), N2-3 (the PHP side of `BuildRequestKeys` unheld), N2-6 (`Cards`' remaining "and"), N2-8 | jscpd could not run on the reviewer's tree; the last green duplication check was CI run 49526034996 on bab60c40 |
| 2 | Anti-patterns | 9 | 8.5 | 9 | 9.5 | Pass | `Primed`'s fallback is a query an ID (D-3627) | |
| 3 | Security | 8 | 8.5 | 8.5 | 9 | Pass | Gate 50 holds a count only where the walk states one; N2-5 | The walk "at the release audit" still to be ticked by the lead |
| 4 | Privacy and data handling | 9 | 7.5 | 8 | 8.5 | Pass with notes | N2-5 (gate 51 reads one `RouteGuard` call a file); S-3's teardown has a recorded break and no self-test | |
| 5 | Accessibility | 9 | 8.5 | 8 | 8 | Pass with notes | Nothing new | The manual passes owed for 1.11.0 and every release since 1.0.0 (A11Y.md); no browser run with axe on the reviewer's tree |
| 6 | Internationalisation | 6 | 8 | 9 | 9 | Pass with notes | A space held in a variable is still unseen (D-3628, D-3646); N2-7 | fr_CA's soft-band French held by `french.spec.ts` for one band only |
| 7 | SEO | 9 | 9 | 9 | 9.5 | Pass with notes | N2-4 (the noindex review page shown "(under)"); 0.92 is 0.02 over the 0.9 floor with no note of what costs the 8 points | |
| 8 | Performance | 6 | 8 | 8.5 | 8.5 | Pass with notes | The script has 278 B and the styles 234 B left; the cold rows over 80 ms under Redis (O21); the warm deck step with a graphic at 97.7 ms under Redis | No CI leg runs the benchmarks under Redis |
| 9 | Testing | 5 | 8.5 | 8.5 | 9 | Pass with notes | N2-7 (the reach self-test can't fail); N2-8 | No CI run on c24df689 when it was read; D-3648's fix proven on lane 2 and CI's oldest leg alone |
| 10 | Upgrades and compatibility | 6 | 8 | 8.5 | 8.5 | Pass with notes | | The canary (#95) red on WordPress trunk with WooCommerce 11.4.0-rc.1 since 15 December; the update leg not run on the reviewer's tree, though `npm run upgrade:all -- --release` passed on lane 3 at 3dcbd26a |
| 11 | Resilience and error handling | 8 | 9 | 9 | 9.5 | Pass | N-5's template fallback, kept for a request begun on 1.10.0 (D-3624) | |
| 12 | UX and content | 6 | 8.5 | 9 | 9 | Pass with notes | "Smaller or Fit to deck makes it sharper" still stiff | The manual walk of A11Y.md's step 24 owed |
| | **Total** | **86** | **99** | **103** | **106.5** | | | |

The second pass's own reviewers scored the tree at 5388ae25, before its fixes, at 104 (see [The second pass](#the-second-pass)); the drop to 99 at 770e46ec is lane T's five findings not yet landed and the three new should-fixes. Against 1.10.0's 73 as found and 108 after fixes, and 1.9.0's 76 and 113: 1.11.0 starts 13 points higher and ends near 1.10.0, with no should-fix left and its eight minors with lane W. Lane W's fixes are not scored here: each is a minor held by its own test, and the final CI run reads them.

## 1. DRY and SOLID

**What holds:** the size list and the dead-code baseline are empty and gates 27 and 35 refuse an entry; the plugin's four jscpd clones are file heads (BASELINE-REVIEW.md); the domain keeps one fit engine. The gap is copies the tools can't see: values written again in words, literals and tests.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-A-1 | should-fix | Limits written as words, which CountsInWordsTest (tests/Unit/CountsInWordsTest.php:51-141) doesn't hold to their constants. | Lane G, 374f8094, 260e990d (D-3310). |
| ALL-A-3 | should-fix | The domain's problem codes are copied as literals. | Lane G, 75ade4f8 (D-3311). |
| ALL-A-5 | should-fix | Enum and constant values are copied. | Lane G, 196de1a1 (D-3312). |
| ALL-C-1 | should-fix | The placement route's ceiling is written twice. | Lane G, 828bfc27 (D-3330). |
| ALL-C-2 | should-fix | The ID pattern has two homes. SentFields.php:111-113 `id()` restates the positive-ID rule `'/\A[1-9]\d{0,17}\z/'` that `Domain\Kit\PostId::of()` holds at PostId.php:40 (`'/\A[1-9][0-9]{0,17}\z/'`). | Lane G, 7217053d (D-3331). |
| ALL-C-3 | should-fix | The print job's arguments are written three times. | Lane G, c9769f0c (D-3332). |
| ALL-C-4 | should-fix | GraphicApproval has two jobs. GraphicApproval.php:28-36's docblock and its methods read as one sentence with two concerns: it decides a line under its lock (approve, again, refuse, held) and carries out a refusal's... | Lane G, 59407dd2 (D-3333). |
| ALL-C-5 | should-fix | ComposedPictures has several jobs. | Lane G, 4bc76842 (D-3335). |
| ALL-D-1 | should-fix | BuildLink's withers repeat the 15-argument constructor eleven times | Lane H, 21956320 (D-3400). |
| ALL-E-2 | should-fix | The rule "anything of the line left to refund", `$total + array_sum( $left )` compared with 0, has four homes: src/Adapter/LineRefund.php:65-66 (make),... | Lane H, def2e1c9 (D-3403). |
| ALL-E-3 | should-fix | The graphics folder's path, `UploadsFolder::of( Options::UPLOADS_FOLDER . | Lane H, 294b9cb1 (D-3404). |
| ALL-F-2 | should-fix | The lead days have two homes on one order. | Lane H, 08503bd5 (D-3424). D-3250 corrected. |
| ALL-H-1 | should-fix | One rule, a layer placed from `--cbuild-layer-x/y/width/height` at its inline start, is written three times: `assets/src/inline/board-layer.css:7-13`, `assets/src/builder/style/_tokens.scss:107-115`... | Lane I, e887ec7e, b271835f, 2b9da51b (D-3340). |
| ALL-J-3 | should-fix | Two measuring rules with many homes that disagree. | Lane J, 62080bc3 (D-3434). |
| ALL-J-4 | should-fix | Plumbing copied between specs. The fixture JSON reader (`readFileSync(tmp/e2e-builder.json)` or `e2e-cart.json`): 19 reads in 14 specs, with 8 separate `interface Fixture` (workshop:14, cart:21, 3d:22, ar:21,... | Lane J, 62080bc3 (D-3437). |
| ALL-J2-8 | should-fix | The e2e theme cookie block `{ name: 'cbuild_e2e_theme', value: theme, url: baseURL \ | Lane J, 62080bc3 (D-3434, D-3437). |
| ALL-J2-9 | should-fix | The whole build as a slot/SKU map is repeated: `builder-test-grip` appears 32 times in builder.spec.ts (for example :12292-12298, 13903-13911, 14232-14239, 14429-14442, 14668-14677, 14949-14979, 15176-15183), 3 in... | Lane J, 62080bc3 (D-3434, D-3437). |
| ALL-J2-10 | should-fix | The kit-settings read-modify-write (`$k->documents()['_cbuild_settings'] … KitDocuments::write( $k, '_cbuild_settings', $d ) | Lane J, 62080bc3 (D-3434, D-3437). |
| ALL-J2-11 | should-fix | builder.spec.ts writes the state route out as `/\/cbuild\/v1\/kits\/\d+\/state/` 8 times (:9433, 9441, 9447, 9465, 9472, 9481, 12370, 12442). | Lane J, 62080bc3 (D-3434, D-3437). |
| ALL-J2-12 | should-fix | A fix to the pixel read, say colour space or premultiplied alpha, lands in one copy only. | Lane J, 62080bc3 (D-3434, D-3437). |
| ALL-K-2 | should-fix | D-2958 ("the benchmarks' report, percentile and speed timing are each written once", ALL-L-7) is not kept. | Lane K, 51057ca0. |
| ALL-K2-4 | should-fix | src/Admin/CheckScreen.php:164; templates/admin/check.php:84 | Lane K, 783b63be, 4b9dda3b. |
| ALL-K3-2 | should-fix | KeyPattern's rule has 15 unheld copies in the schemas | Lane K, e362b626, 125c6334. |
| ALL-K5-3 | should-fix | SourceCode's docblock calls it "One reader for the tests that asked it in their own loops", yet only StaticStateTest and OneCartReadTest use it. | Lane K, 0ecbb35f, 122c6f6c, 2f68d536, 35307b64, 64812034. |
| ALL-L-1 | should-fix | `tools/duplication-tests-baseline.json` says its clones go "as its test or tool is next changed". | Lane J, aeea7661, 31260f89. Lane P (D-3531): the tests' list from 126 clones to 3, each kept one with its reason. |
| ALL-L-2 | should-fix | Helpers written again in each file, below jscpd's 70 tokens: `as( string $role )` in 11 integration tests (`AbilityTest`, `CheckScreenTest`, `GraphicReviewTest:919`, `ImportScreenTest`, `NotOfferedTest`,... | Lane J, c9fa3e91. |
| ALL-A-2 | minor | The settings option is read in Admin beside the ports that already read it. | Lane G, 874e5ec0 (D-3322). |
| ALL-A-4 | minor | Anchors are written in PHP and TypeScript with no test tying them. | Lane G, d4265479 (D-3314), the templates; 556df594 (D-3501), the stock anchor as `StockPlace::ANCHOR`. |
| ALL-A-9 | minor | src/Admin/BuildTab.php:354-398: groups() holds every card's intro sentence, while each card owns its title (BuildTab/CardTitles) and fields. | Lane G, 0365bdd7 (D-3317). |
| ALL-A-16 | minor | Stale docblocks. SettingsPage.php:53-58 lists only the early cards, with no graphics, printing or kit features. | Lane G, 7c7953a8 (D-3321). |
| ALL-A-17 | minor | The same work is written twice. | Lane G, 7c7953a8 (D-3321). |
| ALL-B-3 | minor | `private const int DAY = 86400;` appears at both src/Domain/Graphic/GraphicRetention.php:47 and src/Domain/Graphic/UnorderedDays.php:28. | Lane G, b1d8eee7 (D-3323). |
| ALL-B-4 | minor | src/Domain/Graphic/GraphicLine.php:24 `private const int LEAST = 25400;` ("1 in") restates `ArtSize::INCH = 25400` (ArtSize.php:36). | Lane G, b1d8eee7 (D-3323). |
| ALL-B-7 | minor | Enum values are written again as literal string keys: Rule/MessageCode.php:65 `VALUES` ('spec_missing', ...) | Lane G, 711333f2 (D-3328). |
| ALL-B-10 | minor | Trivial delegates: src/Domain/Graphic/GraphicSettings.php:121-123 `number()` only returns `TypedWhole::within(...)`, and src/Domain/Picture/Layout.php:256 `mm()` only returns `Board::mm(...)`. | Lane G, aeb655b3. Tidy. |
| ALL-B-11 | minor | Pixels at a density are worked out twice, in float: src/Domain/Picture/LayerImage.php:82-84 `(int) ceil( $length * self::DENSITY / 10000 )` and src/Domain/Picture/Renditions.php:99-101 `(int) ceil( $length * $halves... | Lane G, 73f8223b (D-3326). |
| ALL-C-6 | minor | The line's hold is written twice. | Lane G, 998f0ec0, f41de5a9 (D-3334). |
| ALL-C-7 | minor | The problem arrays are built many times. | Lane G, be18435c (D-3336). |
| ALL-C-8 | minor | The import plan's row shape is written eight times. | Lane G, a8fc5770. Tidy. |
| ALL-D-3 | minor | Which decisions a graphic line offers is decided in two templates | Lane H, a2e33d4b (D-3410). |
| ALL-D-4 | minor | PartCard writes the list separator again | Lane H, 93f7a64f (D-3407). |
| ALL-D-5 | minor | Two homes each for the Brand legend and the describedby join | Lane H, 93f7a64f (D-3407). |
| ALL-D-6 | minor | Each "empty twin" restates its view's whole shape by hand | Lane H, a4a7341d (D-3408). Found StepView::none lacked compact. |
| ALL-E-4 | minor | The pattern "silence PHP's warnings for one call" (`set_error_handler( static fn(): bool => true ) | Lane H, 2095d20f (D-3413). |
| ALL-E-6 | minor | src/Adapter/GraphicPrintFiles.php:124, `$listed[ substr( $name, 0, 32 ) ][] = $name;`. | Lane H, 1f8773fc (D-3416). |
| ALL-F-3 | minor | `src/Order/TicketPage.php:205-209` (`mayOpen`) restates `Support/StaffSeesGraphic.php:35-41`'s lookup (`get_post_type_object()`, then `cap->edit_post`, then `current_user_can`) with a different fallback:... | Lane H, aa2e70c2 (D-3414). |
| ALL-F-5 | minor | The line's review is read from its meta in three places: `Review::read( $item->get_meta( GraphicLineKeys::REVIEW, true ) )` at `src/Order/BuildGraphic.php:70`, `src/Order/Email/GraphicRefusedEmail.php:57` and... | Lane H, b3078b44 (D-3417). |
| ALL-F-6 | minor | `src/Health/SiteInfo.php:99-100` restate the card's labels: "Graphics the site keeps" and "Days a graphic is kept" are written again from `src/Admin/Settings/GraphicTermFields.php:123`, `:130`. | Lane H, 85e149a0 (D-3418). |
| ALL-F-7 | minor | `src/Abilities/BuildAbility.php:131`, `:133`, `:136` copy the descriptions "The kit product's ID.", "The picks: each of the kit's slot keys to a part's ID." and "Whether the shop assembles the build. | Lane H, 8365def1 (D-3419). |
| ALL-F-10 | minor | `src/Health/JobsVerdict.php:62` passes the literal `'recommended'` as the status. | Lane H, 11579d11. Tidy. |
| ALL-F-11 | minor | One concurrency rule in two homes. | Lane H, da478ac9, 8a747db8, 83ea085b (D-3420). |
| ALL-F-12 | minor | One row shape in two homes. A new field reaches one surface and not the other. | Lane H, 69198fe8 (D-3421). |
| ALL-F-14 | minor | Graded minor because nothing is past the ceiling and gate 27 is green. | Lane H, 71a81116 (D-3422): Hookables and Bindings split. Lane P, 9fed99e0 (D-3521): the additions listed by area. |
| ALL-H-2 | minor | `assets/src/builder/kit-search.ts:10` `const KIT = 'cbuild_kit';` copies `Options::PRODUCT_TYPE_KIT` (`src/Support/Options.php:188`). | Lane I, e64bef8d, b271835f, ce40341f (D-3348). |
| ALL-H-4 | minor | The coarse-pointer hint rule is written twice with only the class changed: `builder/style/_three.scss:165-177` (`.cbuild-3d__keys-touch/-fine`) and `builder/style/_graphic.scss:156-168`... | Lane I, a9bd8257 (D-3342). |
| ALL-I-6 | minor | infection.json5:56, :59 and :62 name Admin/Settings/Said.php, PartSpecs/Part.php and PartSpecs/InBuilder.php. | Lane I, 1b4ceca2 (D-3352). |
| ALL-I-7 | minor | The port-to-lane case is at verify.sh:110-115, handback.sh:101-106 and full-set.sh:31-35, beside lane.sh:30-35. | Lane I, 5d4440bc (D-3353). |
| ALL-I-8 | minor | Seven CBUILD_VERSION reads with three regexes: gates.sh:309, :755 and :834, upgrade.sh:24 and :56, upgrade-all.sh:17, build-zip.sh:9. | Lane I, e3d264fd, 5586abd8, 11c92549 (D-3365). |
| ALL-I-9 | minor | The awk at gates.sh:252 and :280 is the same apart from its first pattern. | Lane I, e3d264fd, 5586abd8, 11c92549 (D-3365). |
| ALL-I-10 | minor | composer.json:135, :138 and :143 write make-pot three times. | Lane I, 9d4ebb23 (D-3355). |
| ALL-I-12 | minor | The baseline's reason says "Each goes as its test or tool is next changed". | Lane I, db0fe239 (D-3368). The clone between LayerFiles and seed.php kept with its reason (D-3531). |
| ALL-I2-4 | minor | `function cbuild_po_entries` is declared at merge-po.php:32 (`string $po`) and i18n-lib.php:17 (`string $file`). | Lane I, 3ba2cbef (D-3360). |
| ALL-I2-5 | minor | verify.sh:230-235, full-set.sh:103-107 (shasum, the same mark file) and linux-lane.sh:88-92 (sha256sum). | Lane I, 60dcad93 (D-3354). |
| ALL-I2-6 | minor | integration-shards.php:119-157 and e2e-shards.mjs:66-105 are the same greedy split. | Lane I, 99ddd79e, bfcd9639 (D-3369). |
| ALL-I2-7 | minor | `cbuild_calls_in` (165-240) and `cbuild_calls_members_in` (340-442) walk tokens with the same state, and their clones are in the baseline: that part stands. | Lane I, 29271b02 (D-3368). |
| ALL-I2-10 | minor | lane-reset.php:64-71 (private, parent 0) restates PostGraphics.php:166-169. | Lane I, ed429a90 (D-3369). Lane P, e554e3c9 (D-3520): one home, `UnorderedGraphics::QUERY`. |
| ALL-J-12 | minor | builder.spec.ts is 15,316 lines with 204 tests, and its longest test is about 223 lines (:10630). | Lane J, 236bdba5 (D-3439). |
| ALL-K-9 | minor | D-2882's baseline rule, "each goes as its test or tool is next changed", isn't kept for two files M21 changed after the baseline: `tests/Support/PreviousReaches.php` (67301793, 14 Dec) keeps its clones with... | Lane K, 0a0bf6fa, 4f2ff6e0. |
| ALL-K2-5 | minor | The "a form's fields by ID, with the control each lands on" helper is copied seven times across six files. | Lane K, e171e379. |
| ALL-K2-20 | minor | tests/Support/Fakes/InMemoryGraphics.php:504 and :517 | Lane K, eae94ff8. |
| ALL-K2-21 | minor | tests/Support/wp-shims.php:185, :338, :540, :593, :602, :608 | Lane K, 8213869a, 70366411. |
| ALL-K2-22 | minor | tests/Support/PreviousReaches.php:40, :120, :373-405, :475 | Lane K, 0a0bf6fa. |
| ALL-K2-24 | minor | Three methods repeat `attachment()`'s temp path, `create_upload_object` and unlink. | Lane K, 28d0aee2. |
| ALL-K2-25 | minor | tests/Unit/Admin/Form/FormTest.php:272-278 = RowsTest.php:36-42 | Lane K, 39a2dbd4, e171e379. |
| ALL-K3-11 | minor | Copied test helpers | Lane K, ed4ed5d8 and eleven more. |
| ALL-K4-2 | minor | tests/Unit/Front/StateAnswerTest.php:135, :165, :211, :453, :1346, :1703 | Lane K, cbd25dbf. |
| ALL-K4-4 | minor | MyBuildsViewEntryTest.php:161; MyBuildsViewTest.php:164, :186, :188, :221 | Lane K, ed4ed5d8. |
| ALL-K4-14 | minor | ReservedSlotKeysMigrationTest.php:30 with ReservedSlotKeysTest.php:21 | Lane K, b29fe470, cfab2d91, 81a8f0da, 616ca4b3. |
| ALL-K5-1 | minor | `checkout()` writes a whole anonymous `GraphicDecks` (`offered`, `takes`, `taking`) and a whole anonymous `PlacedArts` (`of`, `keep`, `forget`). | Lane K, b48cb6f5. |
| ALL-K5-2 | minor | tests/Unit/Service/Graphic/OwnGraphicsTest.php:154-156 | Lane K, ed4ed5d8, 74d6d4e6. |
| ALL-K5-4 | minor | tests/Unit/Service/SavedBuildsTest.php:42, SavedBuildCheckTest.php:35, BuildStateTest.php:152 | Lane K, bd5b52a8. |
| ALL-K5-5 | minor | tests/Unit/Service/StepShelfTest.php:118, :295, :306 | Lane K, cbd25dbf. |
| ALL-K5-20 | minor | SpecImportTest.php:78 and :1151 | Lane K, cbd25dbf. |
| ALL-K5-24 | minor | IndexJobsTest.php:322-326 and :567-571 | Lane K, feeb326a, fc0f35e8, 5d3ac173. |
| ALL-L3-12 | minor | PartSpecsFormTest.php:151-160; WheelPackTest.php:560-565, :270-273, :480-483 | Lane J, be7c2112. |
| ALL-L3-19 | minor | UnitSignsTest:49; PreviousTemplatesTest:26, :51, :96 | Lane J, 3762a5d6. |
| ALL-L4-13 | minor | part-specs-start.test.ts writes the event name as a literal | Lane J, 92f182b5. |
| ALL-L5-8 | minor | copies jscpd can't see | Lane J, 0ce24952. |

## 2. Anti-patterns

**What holds:** no should-fix in any area. What was found is mostly style no tool held, which lane M's slevomat sniffs now hold (D-3464).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-B-9 | minor | Seven `use function` imports with no use: Guide/ReadyBuilds.php:28 `array_keys` | Lane G, 3a4f8c94 (D-3325). |
| ALL-C-9 | minor | Docblocks cite a method that doesn't exist. | Lane G, 346a2a25. Tidy. |
| ALL-C-10 | minor | Trailing whitespace after a closing parenthesis. | Lane G, 13484af0 (D-3338). |
| ALL-C-11 | minor | Constants left untyped. STANDARDS.md:92 says "Use typed constants". | Lane G, b54f5327; held by lane M's sniff (D-3337, D-3464). |
| ALL-C-12 | minor | Properties declared after methods. | Lane G, b1be92a4; held by lane M's sniff in part (D-3464). Tidy. |
| ALL-C-13 | minor | Prose docblock lines past the 120-column wrap the rest of the area keeps: SpecExport.php:24 (188 characters), GraphicRemoval.php:42 (224), SettingsEditor.php:34 (130), Mismatch.php:108 and OrderedPick.php:43, :57... | Lane G, a2ce9f95. Tidy. |
| ALL-C-14 | minor | `@param` names out of alignment. | Lane G, a2ce9f95. Tidy. |
| ALL-C-15 | minor | `use` lines out of order, and a cryptic name. | Lane G, 5b4f73ac; held by lane M's sniff (D-3464). Tidy. |
| ALL-D-7 | minor | Wording and branching held in templates | Lane H, 8a45e9dc, a2e33d4b (D-3409, D-3410). |
| ALL-D-8 | minor | GraphicForm's handler holds the whole flow (plausible) | Lane H, 59400376 (D-3412). |
| ALL-D-9 | minor | Stray blank lines in SavedBuildForms | Lane H, 11579d11. Tidy. |
| ALL-H-10 | minor | `builder/three/images.ts:84-85` `// An image of the shop's own origin is asked for as before | Lane I, 95beb80b (D-3347). |
| ALL-J-7 | minor | The plugin's own names written as literals in tests: `cbuild_graphic` (support/uploads.ts), `_cbuild_takes_graphic` (proof.spec.ts:624, 636 | Lane J, 62080bc3 (D-3437). |
| ALL-J-11 | minor | builder.spec.ts:3201, 3261: `page.goto(shelfAt(), { waitUntil: 'load' }).catch(() => null)` swallows any navigation error, a 500 or a timeout too, to step past the fixture's ready wait. | Lane J, 77aa0362 (D-3431). |
| ALL-J2-16 | minor | 3d.spec.ts:2615 `waitForLoadState('networkidle')`, which Playwright discourages. | Lane J, 60a7abe1 (D-3436). |
| ALL-K5-19 | minor | tests/Unit/Service/BuildCartTest.php (`use … Problem`), tests/Unit/Service/StepShelfTest.php (`use … Parts`) | Lane K, 64812034. |
| ALL-K5-23 | minor | BuildCartTest.php:460-463 (four blank lines), :495, :499 (`array() ,`) | Lane K, af5ed242. |
| ALL-M-15 | minor | docs/STANDARDS.md:137; docs/AUDIT.md:137 | Lane I, de7ba20a. |

## 3. Security

**What holds:** walked at the audit, no route or SQL was added in 1.11.0, every new file outside the domain has the direct-access guard, the third confirmation is the server's, and no run-time dependency changed but css-what's override (ALL-M-7's evidence). The one should-fix is in the documents, not the code.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-M2-1 | should-fix | docs/HOOKS.md:1254, :1142; docs/SECURITY.md:86, :87 | Lane I, e08003a9. |
| ALL-B-6 | minor | src/Domain/Spec/SpecTable.php:102 `preg_match( '/^(\d+)(?:\.(\d+))?$/', ... | Lane G, 5469304c (D-3324). |
| ALL-D-10 | minor | SameOrigin compares host and port, not the scheme (plausible) | Lane H, 5afb6eea, 3374d824 (D-3411). |
| ALL-F-4 | minor | `src/Order/GraphicReviewActions.php:247` calls `StaffSeesGraphic::may( $order )` without the order's type. | Lane H, aa2e70c2 (D-3414). |
| ALL-I2-9 | minor | gate-release.awk:111, :136 and :166 count only `secrets[.\[]`. | Lane I, 83b8b6b2 (D-3366). |
| ALL-L-4 | minor | Refusal helpers treat any `wp_die` as the refusal: `GraphicReviewTest.php:978-989` `stopped()` returns 403 for every `WPDieException`, and `GraphicNamesTest.php:584-603` `adopted()` returns `'refused'`. | Lane J, 23d24351. |
| ALL-L-9 | minor | Undo's IDOR is tried at integration level only with Ana's form replayed by Ben, which fails on the nonce (`SavedBuildsPageTest.php:476-480`). | Lane J, b1f92110. |
| ALL-L2-4 | minor | GraphicReviewTest.php:769-785. fetched() maps every wp_die except "not allowed to review" and "This form has expired" to 404. | Lane J, 23d24351. |
| ALL-L4-14 | minor | nothing checks that the ticket escapes a shopper's note or name | Lane J, fd607aae, b2d888b6. |
| ALL-M-7 | minor | Every v1.11.0 entry still reads "Planned ... | Lane I, e08003a9, abafc733. |
| ALL-M-14 | minor | `[SECURITY.md](SECURITY.md)'s policy` resolves from docs/ to docs/SECURITY.md, the checklist, not the root policy. | Lane I, de7ba20a. |

## 4. Privacy and data handling

**What holds:** no finding above minor in any area; the graphic's retention, export and erasure were not found wanting. The minors are a cap not said, a setting PRIVACY.md doesn't list, and gaps in the tests.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-C-17 | minor | BilledGraphics' archive stops at 1,000 orders without a word. | Lane G, a3532ee9 (D-3339). |
| ALL-J-5 | minor | Orders placed and never deleted: cart.spec.ts:571, proof.spec.ts:449 and builder.spec.ts:2952 press `#place_order`. | Lane J, 62080bc3 (D-3437). |
| ALL-K-8 | minor | AUDIT 4's automatic check, "a test that log lines written during the suites contain no email address or IP address", holds the integration suite only (`IntegrationTestCase::tear_down()`, `LogCollector::personal()`). | Lane K, 3fb0df45. |
| ALL-K3-10 | minor | The cookie guard misses wc_setcookie | Lane K, 7370eee8. |
| ALL-M-9 | minor | docs/PRIVACY.md:143, :126; docs/HOOKS.md:179 | Lane I, 1f51c2f6. |

## 5. Accessibility

**What holds:** axe in the browser tests, and the walkthrough's keyboard pass at 390 px in English, French and right to left. The minors are A11Y.md's step not yet written and two helpers in the tests.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-J2-6 | minor | Contrast helpers that read a transparent ground as black: builder.spec.ts:3514, 3736 (`document.body`'s background, `rgba(0,0,0,0)` on most themes) and 3814 take the channels without the alpha. | Lane J, 62080bc3 (D-3434, D-3437). |
| ALL-L4-11 | minor | a row named by a label of spaces is announced with no name, and the row has two naming rules | Lane J, 8f50708b (D-3452). |
| ALL-M-6 | minor | "What 1.11.0 draws" says "the script's step for it is written", but the manual script ends at step 23 (1.10.0) | Lane I, abafc733. |

## 6. Internationalisation

**What holds:** `composer i18n:check` and the translators gate green at 5f62bdcf, and the walkthrough's French and right-to-left passes found nothing. Two sites still join sentences in PHP, past the rule D-1794 set.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-D-2 | should-fix | UploadLink joins two sentences with a space written in PHP | Lane H, eedd8830 (D-3402). |
| ALL-F-8 | should-fix | `src/Cli/SpecsCommand.php:161-172` and `:183-194` join four translated sentences with `implode( ' ', ... | Lane H, eedd8830 (D-3402). |
| ALL-K3-3 | should-fix | A second home for the inch sign, with no context | Lane K, 4e3f75ee, 125c6334. |
| ALL-A-10 | minor | Check/FindingPlace.php:56 builds `$name . | Lane G, 7c45fcdc, 575d502a, f4a9439b (D-3318). |
| ALL-A-11 | minor | Settings/PrintTermFields.php:73, :87, :100 and :201 format their ranges with `%1$d` and `%2$d` and raw ints. | Lane G, 7c45fcdc, 575d502a, f4a9439b (D-3318). |
| ALL-A-12 | minor | Import/ReportTables.php:48 `sort( $specs )` and :98 `ksort( $columns )` order translated spec labels by bytes, so "Écart" sorts after "Z". | Lane G, 551aaca6 (D-3319). |
| ALL-B-5 | minor | src/Domain/Spec/TableRow.php:62 `strlen( $size ) > self::MAX_SIZE`. | Lane G, 02e96a8d (D-3327). |
| ALL-D-11 | minor | Row and line numbers in admin legends use `%d` | Lane H, 3e941aec. |
| ALL-F-9 | minor | `src/Abilities/CatalogueCheckAbility.php:123`: `__( 'The findings, the first 500 where there are more.' )`, beside `public const MOST = 500` at `:36`. | Lane H, 3e941aec. |
| ALL-H-5 | minor | `builder/style/_rail.scss:164` `left: 50%;` in the builder's stylesheet, whose header says "Logical properties throughout" (`style.scss:9`). | Lane I, 31d9c29f (D-3341). |
| ALL-I2-8 | minor | i18n-check.php:36 `/%(?:\d+\$)?[sdfF]/`. | Lane I, 41bae17d (D-3362). |
| ALL-K3-8 | minor | "199" is written by hand | Lane G, 374f8094 (D-3310). Fixed with ALL-A-1. |

## 7. SEO

**What holds:** no finding in the plugin's code. The two minors are in tests.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-L-7 | minor | `BuilderSeoTest.php:169-177`'s only assertion is `assertStringNotContainsString( 'noindex', self::robots() )`. | Lane J, f42fd3e9. |
| ALL-L2-14 | minor | BuilderYoastTest.php:175: the comment says Yoast SEO 28.8, but CLAUDE.md and tools/yoast.sh pin 28.9. | Lane J, 9305f158. Tidy. |

## 8. Performance

**What holds:** the state route at 38 queries cold and 14 warm under its caps of 45 and 20 (lane C), caps Zach then tightened to 40 and 16 (D-3461). The gap is in the query-count tests, which measured at one size or past the page's cap, and behind one of them a real query a part.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-A-6 | should-fix | On the Build tab, BuildTab/Cards.php:248-259 (Cards::terms) primes the term cache only when a list has more than one ID. | Lane G, 0cd07733, 207941e5 (D-3313). |
| ALL-L-3 | should-fix | `BuilderPageTest.php:508-534`: the page's query count compares 30 decks with 60. | Lane M, 0b765c7a (D-3462): BuilderPageTest holds 30 and 60 decks to 10's count, warm and cold. |
| ALL-L2-1 | should-fix | BuildTabTest.php:2009-2052. The test "the presets' picks and the slots' defaults are read together however many there are" varies only the presets. | Lane J, 7730fc59. |
| ALL-L2-2 | should-fix | CompareBuildsTest.php:362 `assertLessThanOrEqual( $two + 2, $three, ... | Lane E, 40e73302 (D-3278). Fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold. |
| ALL-A-7 | minor | PartSpecs/PanelLookups.php:68 calls `$this->kits->slotsOf()` on every call, with no memo. | Lane G, 18c5dcfd (D-3315). |
| ALL-A-8 | minor | Settings/Terms.php:218 has Terms::field() call `self::described()` for each field. | Lane G, c4592891 (D-3316). |
| ALL-C-16 | minor | BilledGraphics finds the same record again. | Lane G, a3532ee9 (D-3339). |
| ALL-C-18 | minor | PrintsOwed reads an order again for each graphic. | Lane G, 4e173cb0. No decision: lane G's block was used up. |
| ALL-J2-15 | minor | Page loads that do nothing. builder.spec.ts:1988 runs `ride(page,'8.5″')` and then `page.goto` at once. | Lane J, 236bdba5, 62080bc3 (D-3439). |
| ALL-K2-9 | minor | Each budget is scaled by the runner's speed before the series runs. | Lane K, 51057ca0. |
| ALL-K2-10 | minor | Imagick's 6,000 ms budget and its docblock come from a 30-megapixel measurement. | Lane K, 2caa4e88 (D-3388). |
| ALL-L3-3 | minor | The batch test holds an absolute ceiling, not growth. | Lane J, 9d2061ed. |
| ALL-L3-4 | minor | The spy counts only queries that start exactly with "SELECT * FROM wp_posts WHERE ID =", and nothing shows the spy can see a lone read. | Lane J, 8153b202. |
| ALL-L4-4 | minor | WooPartCardsTest.php:364-382 measures the query cost at one size, against a bound that grows with it | Lane N, e9e292bf and the test d6f857b4 (D-3500): a real query a part behind the test, 16 queries for 4 cards and 36 for 24, now 8 at both sizes. |
| ALL-M-8 | minor | The v1.11.0 section says "none is taken yet" and names only D-3177 and D-3172. | Lane I, a141e82a. |
| ALL-M-12 | minor | `npm run budget` is described without the graphic editor's own line, 5 kB with Brotli (D-2157), which BENCHMARK.md:70 and the script hold. | Lane M, 42ea7061 (D-3460). CLAUDE.md, approved by Zach 14 Dec. |
| ALL-M2-5 | minor | The budget column for the rotated Display P3 JPEG under Imagick says 10,000 ms. | Lane I, a141e82a. |

## 9. Testing

**What holds:** every unit test file green alone (683 files, area K's run). The findings are tests that can't fail and tests that lean on what another left.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-I-1 | should-fix | zip-lifecycle.sh:38 sets `kept=".../lifecycle-kept.txt"`. | Lane I, bae5249d (D-3349). |
| ALL-J-2 | should-fix | `tests/e2e/ar.spec.ts:377-380`: the third Quick Look test opens the view and waits for the button with a bare `toHaveAttribute('aria-disabled','false')`, the expect's 5 s and no `offered()`/`madeModels()`. | Lane J, e4ee0d70 (D-3433). |
| ALL-K2-1 | should-fix | The check that the purge leaves no run queued after itself asks the wrong Action Scheduler group, so it can never fail. | Lane K, 717c1cfc, b84a0922. |
| ALL-K3-1 | should-fix | The !important guard can't fail for most files | Lane K, c6b85946. |
| ALL-K3-4 | should-fix | The time-zone test can't catch a read at UTC midnight | Lane K, 2a22ac1d. |
| ALL-K4-1 | should-fix | The test is titled "the shop's own decimals", but its assertion can't fail on decimals. | Lane K, 25525bee. |
| ALL-L2-3 | should-fix | GraphicCheckoutTest.php:226 `assertArrayNotHasKey( 'soft', $this->deckLine()['cbuild'] ?? array() )`. | Lane J, 0946a9f1. |
| ALL-L5-4 | should-fix | the builder's init listeners outlive each test, and the tests step around them | Lane J, 2530fdad, f801cd75 (D-3450). |
| ALL-I-3 | minor | gates.sh:452: "A step's bash runs with -o pipefail (shell: bash, as ci.yml's defaults set it)". | Lane I, 1b4ceca2 (D-3352). |
| ALL-I-4 | minor | domain-present.sh:5 is refuted. | Lane I, 1b4ceca2 (D-3352). |
| ALL-I-11 | minor | domain-branches.sh:7 has no `--testsuite unit`, `--exclude-group cap` or `exhaustive`, against coverage.sh's `domain=(...)`. | Lane I, 9d4ebb23 (D-3355). |
| ALL-I2-1 | minor | 61 weights for 146 classes, 85 unweighed by basename, last written be0ed943 on 23 Nov. | Lane I, 1112dca5, d1acf7e1 (D-3350). |
| ALL-I2-11 | minor | The comments at merge-decisions.php:175 and merge-po.php:125 name a self-test that includes the functions, and none does. | Lane I, 3ba2cbef (D-3360). |
| ALL-I2-14 | minor | browser-php.mjs:122-133 follows `implements` only to `src/Port/<Name>.php`. | Lane I, 4146ce2b (D-3364). |
| ALL-J-9 | minor | support/state.ts `answerDrawn` sets `window.cbuildDrawn = 0` and then waits for any `cbuild:rendered` after the press. | Lane J, 77aa0362, 03e57cb1 (D-3431). |
| ALL-J-10 | minor | 3d.spec.ts:1693-1702 swipes and skips the test when `scrollY` hasn't reached 40 within 2 s (`.catch(() => false)`, then `test.skip(! scrolled, …)`). | Lane J, 60a7abe1 (D-3436). |
| ALL-J2-1 | minor | Next is pressed straight after a pick, before the pick's answer is drawn: builder.spec.ts:1198-1199 (`pickDeck` then `getByRole('button',{name:'Next: Trucks'}).click()`), 2005-2006, 2662-2665 and 8251-8252. | Lane J, b8672004 (D-3432). |
| ALL-J2-2 | minor | Tests written twice. builder.spec.ts:2964-2985 is `diff`-identical to :221-242 ("Add risers at the review opens the risers step…"), and its describe 'The review with JavaScript' (:2961) has no no-js skip. | Lane J, 62080bc3 (D-3434, D-3437). |
| ALL-J2-3 | minor | Titles that promise more than the assertions check. | Lane J, 60a7abe1 (D-3436). |
| ALL-J2-5 | minor | 3d.spec.ts:2679-2683: `grew` falls back to 0 when the document's transfer size isn't found, so `< 6 KiB` passes, and `lcp` can be '' on both sides. | Lane J, 60a7abe1 (D-3436). |
| ALL-J2-7 | minor | Reads taken once, where the page may still be changing. | Lane J, 62080bc3 (D-3434), the radio dot; 4a9fbb02 (D-3435), the other two reads polled. |
| ALL-K-3 | minor | `src/Adapter/WpTextFolding.php:35`'s fallback with no mbstring (`strtolower()`, #72) is run by no test. | Lane K, cf272bd8. |
| ALL-K-4 | minor | The saved builds' double orders ties differently from the table. | Lane K, 77d9e875. |
| ALL-K-5 | minor | Tests that assert the exact record a shim appends clear it only in `tearDown()`, so each passes only while every other test also cleans up: `ColdPartsTest.php:53` (`cbuild_test_primed`), `KeptPartFactsTest.php:125`,... | Lane K, 3de3c347. |
| ALL-K-6 | minor | The unit tests of the Imagick branch, which D-1666 says "most WordPress hosts" take, run only in CI's mutation job: `PictureRasterTest.php:360`, `PhotoGridTest.php:118`, `:133`, `:167` skip without Imagick,... | Lane K, ce9ae1ab (D-3387). |
| ALL-K-7 | minor | `tests/Unit/Service/Graphic/PrintFilesTest.php:94`: `Review::pending()->refuse( 'No', 3, new DateTimeImmutable() ) ?? Review::pending()`. | Lane K, 8e73d59d. |
| ALL-K2-3 | minor | tests/Unit/Admin/Form/FormTest.php:100-133, :169 | Lane K, dba00f44. |
| ALL-K2-6 | minor | `test_mysql_format_is_utc_datetime` can't fail. | Lane K, b3e2d522. |
| ALL-K2-7 | minor | `offered()` claims to read the form "as the admin kit lists" it, but it re-implements the script's rule differently. | Lane K, d4358dd4. |
| ALL-K2-11 | minor | tests/Benchmark/GraphicUploadBenchmarkTest.php:287-311 and :357-376 | Lane K, 2caa4e88 (D-3388). |
| ALL-K2-13 | minor | tests/Benchmark/StateRouteBenchmarkTest.php:231 and :614 | Lane K, fb3e49d4. |
| ALL-K2-14 | minor | The case "The request after it" asserts only the time, though its sibling requests also hold their query counts. | Lane K, fb3e49d4. |
| ALL-K2-15 | minor | tests/Benchmark/CartBenchmarkTest.php:120 | Lane K, 51057ca0. |
| ALL-K2-16 | minor | Budgets in one file are scaled inconsistently. | Lane K, 51057ca0. |
| ALL-K2-18 | minor | `cancelAll()` unsets only `pending[ $hook ]`, so actions queued with `enqueueDistinct()` and `scheduleDistinct()` survive it and `pending()` still counts them. | Lane K, afe3ef56. |
| ALL-K2-19 | minor | `warm()`'s order check passes once any forget has happened, for any IDs, so a warm of IDs that were never forgotten passes. | Lane K, d9e5f4df. |
| ALL-K2-26 | minor | tests/Unit/Admin/Check/PartEditingTest.php:25 | Lane K, e5c36c6a. |
| ALL-K2-27 | minor | A help passed to `->help()` in a variable without the translators' mark is neither reported as unmarked nor held to the 140-character limit. | Lane K, c39d49eb. |
| ALL-K2-28 | minor | The provider's labels from :94-95 are repeated in a ternary, and `mt_srand` leaves the process's generator seeded for every test after it. | Lane K, 99883cf8, babc08d2. |
| ALL-K2-29 | minor | tests/Unit/Adapter/EmbeddedProfileTest.php:110-111 (= :149, :153) | Lane K, 99883cf8. |
| ALL-K2-30 | minor | The queue helpers read QUEUE_GROUP alone, the same blind spot as ALL-K2-1. | Lane K, 717c1cfc. |
| ALL-K3-9 | minor | Weak assertions | Lane K, 384b80de. |
| ALL-K3-12 | minor | Guards that hand-list their files or cases | Lane K, 89a9d331, 5d3ac173. |
| ALL-K3-13 | minor | Stale or misplaced titles and comments | Lane K, 3c8dd5d0. |
| ALL-K3-14 | minor | Duplicated tests and assertions | Lane K, d31d2909. |
| ALL-K3-15 | minor | The TypedWhole guard matches one spelling only | Lane K, 89a9d331. |
| ALL-K3-16 | minor | ReadyBuildsTest's source check passes on a comment | Lane K, 89a9d331. |
| ALL-K3-17 | minor | SlotsTest's title promises a rule its body never checks | Lane K, 712dcb2d. |
| ALL-K3-18 | minor | UnitMarksTest's docblock claims a check it doesn't make | Lane K, ba143aa0. |
| ALL-K3-19 | minor | GridSplit's cell size is pinned in the wrong test and written by hand | Lane K, 5849a6a5. |
| ALL-K4-5 | minor | `$other = 'dddddddddddddddddddddddddddddddd';` repeats the value of `self::OWN` (:39) under another name. | Lane K, 04e5d1b3. |
| ALL-K4-6 | minor | The test title "the repository writes no list of its own" promises more than the body checks. | Lane K, 7370eee8. |
| ALL-K4-7 | minor | tests/Unit/Port/KitOffersTest.php:36 | Lane K, 04e5d1b3. |
| ALL-K4-8 | minor | SceneTexturesTest.php:57; SpecTablesMigrationTest.php:120-129 | Lane K, aeafde5c, 0ef59985. |
| ALL-K4-9 | minor | StateAnswerTest.php:594-601, :1071-1080 | Lane K, e2d2045b, 63b24c80. |
| ALL-K4-10 | minor | ChartSizeTest.php:36-43; MomentTest.php:42-47 | Lane K, 63b24c80, 440dd5a2, a5aeeef1. |
| ALL-K4-12 | minor | BuilderViewTest.php:1340-1367 with :66-68 | Lane K, 19ba943e. |
| ALL-K4-13 | minor | BuilderTest.php:656, :711-712, :738, :771, :799, :819, :1214, :1228, :1529, :1533, :1616 | Lane K, 28706608, BuilderTest. Lane P, 11c842d8 (D-3522), the other four. The second pass's T-1 found reflective reads left elsewhere. |
| ALL-K4-15 | minor | BuilderViewTest.php:813; BuilderTest.php:920, :1768-1771 | Lane K, b9995868. |
| ALL-K5-6 | minor | tests/Unit/Service/FindingPartsTest.php:21 against CheckFindingTest.php:34 | Lane K, 9e6d4a7c. |
| ALL-K5-7 | minor | The test is titled `test_every_constant_naming_a_document_is_one_of_the_seven`, but it checks only the constants whose names are in a hard-coded list of those seven: SLOTS, RULES, PRESETS, ASSEMBLY, PICTURE, LAYOUT,... | Lane K, 9e6d4a7c. |
| ALL-K5-8 | minor | This assertion can't fail. It builds `->with( KIT, PICKS, true, 'x', new DateTimeImmutable(), null, null )->art`, and `SavedBuild::with()` (src/Domain/Saved/SavedBuild.php:59, `SavedArt\ | Lane K, 9e6d4a7c. |
| ALL-K5-10 | minor | The title `test_the_carts_prices_asked_of_the_build_service_are_cart_pricings` and its comment say each answer is what `CartPricing` gives. | Lane K, af5ed242. |
| ALL-K5-11 | minor | The title `test_a_graphic_deleted_or_replaced_holds_nothing` says "replaced", but the body deletes and never replaces. | Lane K, 4a139978. |
| ALL-K5-12 | minor | The data row `'a discount that is no text' => array( array( 'discount' => array( '5' ) ), array() )` runs under `test_a_term_that_is_wrong_is_named_and_nothing_is_saved`, yet it expects no problem and one save (:457). | Lane K, 7230860b. |
| ALL-K5-13 | minor | The title `test_paypals_express_buttons_are_refused_with_the_others` promises a refusal. | Lane K, 35307b64. |
| ALL-K5-15 | minor | The title `test_each_public_name_of_the_graphics_and_the_wheel_faces_is_in_the_snapshot` is narrower than its data, which also holds Site Health's tests, the admin-post actions and the switch defaults (:113-115). | Lane K, 2f68d536. |
| ALL-K5-16 | minor | tests/Unit/Service/StepStopTest.php:27-30 | Lane K, 35307b64, 7370eee8. |
| ALL-K5-17 | minor | `hrtime` wall-clock assertion `< 2.0` seconds inside the unit suite, which Infection runs mutant after mutant on loaded runners | Lane K, 7343cf85. |
| ALL-K5-18 | minor | `kept()` names a graphic with `bin2hex( random_bytes( 16 ) )`. | Lane K, ab97e1d7. |
| ALL-K5-28 | minor | The comment says the part written before the failure was "written once, and counted as the same after", but only `written === [7]` is asserted. | Lane K, 7343cf85. |
| ALL-L-5 | minor | `GraphicReviewTest.php:252` builds the expected "Paid back on" and the date from `new \WC_DateTime()` after the mark (`:235`) and the box. | Lane J, cb55c7f6. |
| ALL-L-6 | minor | `GraphicReviewTest::ordered()` (`:844-846`) adds the graphic's record only when none exists, so it is held by the first order. | Lane J, 0e048536. |
| ALL-L-8 | minor | `tests/js/inline-assets.test.ts:94-103` loops over `assets/src/inline/*.ts` with no count. | Lane J, cb1f7f2d. |
| ALL-L-10 | minor | Loose retention bounds: `GraphicReleaseTest.php:181-182` (kept at +1 day, gone at +8) and `:191-192` (+6, +8) for the D-2689 and D-2690 paths. | Lane J, f8c108a3. |
| ALL-L-11 | minor | Wall-clock thresholds in the tools' tests: `tests/js/e2e-lock.test.ts:124-128` (`Date.now() - started < 1000` after a `spawnSync`) and `tests/js/e2e-loopback.test.ts:60-65` (`< STALL / 3`). | Lane J, b08c1764. |
| ALL-L-12 | minor | Cleanup left at the end of a test's body, where a failed expectation skips it and, with `sequence.shuffle` on, leaks into a later test. | Lane J, e3680bb3, cb1f7f2d. |
| ALL-L2-6 | minor | Global state that WordPress's test base doesn't reset for plugin tests (abstract-testcase.php:131 resets $_SERVER and taxonomies only under WP_RUN_CORE_TESTS). | Lane J, a1d41758. |
| ALL-L2-7 | minor | ActivationTest.php:333 `assertGreaterThan( 1, $without )` can't fail in practice. | Lane J, fe538d6e. |
| ALL-L2-8 | minor | CartAddTest.php:555-559 and CartShowTest.php:310-316 assert only inside `if` the line matches, with no count and no seen flag. | Lane E, 40e73302 (D-3278). Fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold. |
| ALL-L2-9 | minor | LayerColumnTest.php:63-74. import() runs at most five batches and never asserts the status is `done`. | Lane J, 1a72bb7f. |
| ALL-L2-11 | minor | CartAddTest.php:653 `assertCount( 1, self::errors() )` doesn't check which error. | Lane J, d5b37f31. |
| ALL-L2-13 | minor | CompareBuildsTest.php:213-217: the "Security (D-217): only the signed-in customer's own builds are read" docblock sits on the pricing test. | Lane E, 40e73302 (D-3278). Fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold. |
| ALL-L2-17 | minor | KitYoastTest.php:23-25 skips unless CBUILD_YOAST=1. | Lane J, ad01ae8e. |
| ALL-L3-1 | minor | The test that clears every group depends on a fixture check that looks at only one group. | Lane J, 0d00e3b2. |
| ALL-L3-2 | minor | The bounded-read test is negative only. | Lane J, 2d331038. |
| ALL-L3-5 | minor | This line removes nothing, and it misleads. | Lane J, 9305f158. Tidy. |
| ALL-L3-6 | minor | The lock's boundary is untried. | Lane J, d0fc7ecf. |
| ALL-L3-7 | minor | `$asked( 6 ) - 0` is a no-op subtraction. | Lane J, 9305f158. Tidy. |
| ALL-L3-8 | minor | tests/Integration/PictureFilesTest.php:107, :140, :172, :311 | Lane J, 1f0e3498 (D-3440). |
| ALL-L3-9 | minor | PlacementRouteTest.php:272-280, :298-303 | Lane J, a1d41758. |
| ALL-L3-10 | minor | OrderTest.php:493-494; ShareCardTest.php:252-253 | Lane E, 40e73302 (D-3278). Fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold. |
| ALL-L3-13 | minor | The private methods `seoPlugin()` and `keptUncached()` are called by reflection. | Lane J, 6de39f6f, `seoPlugin()`. Lane P, b8e4046b (D-3523), `keptUncached()` asked as the hook does. |
| ALL-L3-14 | minor | PrivacyTest.php:163-164, :227; WheelFacesTest.php:140, :236-237 | Lane J, 3a9701d3. |
| ALL-L3-15 | minor | The rate-limit tests put up with a real minute turning. | Lane J, 209ca1f2. |
| ALL-L3-18 | minor | 1.11.0's seventh print setting, graphic_least_dpi, isn't covered through the settings page. | Lane J, 6bbcb57a. |
| ALL-L3-20 | minor | The geolocation test writes three timings to STDERR on every run and asserts none of them. | Lane J, 9305f158. Tidy. |
| ALL-L4-1 | minor | ALL-L-12's class in places ALL-L-12 did not list | Lane J, b2de32b0 (D-3451). |
| ALL-L4-2 | minor | admin-chunks.test.ts:193 sets `process.env.WP_EXPERIMENTAL_MODULES = 'true'` and never restores it | Lane J, b2de32b0 (D-3451). |
| ALL-L4-3 | minor | WooPartCardsTest.php:217-219, the forget assertion can't fail | Lane J, d13395ad. |
| ALL-L4-5 | minor | the integration tests use the wall clock | Lane J, d13395ad. |
| ALL-L4-6 | minor | more wall-clock waits, and one test that depends on the environment | Lane J, b08c1764. |
| ALL-L4-7 | minor | test names that promise more than the test asserts | Lane J, 3366b75f, cb1f7f2d. |
| ALL-L4-8 | minor | admin-invalid-style.test.ts:23-35 holds a hand-kept list of four screens and checks a string | Lane J, 3366b75f. |
| ALL-L4-9 | minor | assertions that can't fail | Lane J, 3366b75f, 8f50708b, cb1f7f2d. |
| ALL-L4-10 | minor | state one test leaves for another makes some tests pass on another test's listener | Lane J, 92f182b5. |
| ALL-L5-1 | minor | tests named for focus, or for not fetching, that assert only "throws nothing" | Lane J, cb1f7f2d. |
| ALL-L5-2 | minor | negative-only or unanchored assertions | Lane J, 62b1cd39. |
| ALL-L5-3 | minor | loops and empty sets that pass with nothing in them | Lane J, b3b7b0a9. |
| ALL-L5-5 | minor | store.test.ts's beforeEach resets five of the state's fields, and the rest carry over (plausible) | Lane J, 791e05e2 (D-3453). |
| ALL-L5-6 | minor | state left for later tests, in files ALL-L-12 didn't name, and kinds it didn't name | Lane J, 791e05e2 (D-3453). |
| ALL-L5-7 | minor | the chip test drives a chip no longer in the document | Lane J, 548c8e19. |
| ALL-L5-9 | minor | a double cast through unknown that hides a type mismatch | Lane J, 6cc4c831, 7257d4c5. |
| ALL-L5-10 | minor | a whole partial excused from the opacity rule for one line | Lane J, 1b30d79c. |
| ALL-L5-11 | minor | a test of the fixture, not of code | Lane J, 1b30d79c. |
| ALL-M-4 | minor | Step 2 tells the lead to run the full set on a draft with `-f job=browsers -f form=full` and `-f job=integration`, and the commands list says a manual run "leaves no passed-code marker" and offers `static`, `js`,... | Lane M, 42ea7061 (D-3460). CLAUDE.md, approved by Zach 14 Dec. |
| ALL-M2-4 | minor | The v1.10.0 walk cites `GraphicCheckoutTest::test_the_line_is_the_decks_sent_read_through_the_kits_own_state`, which does not exist. | Lane I, e08003a9. |

## 10. Upgrades and compatibility

**What holds:** the alias files kept until 1.12.0 (D-3180) and `composer api:check` green for every member the snapshot reads. The gap is what it doesn't read: the new refusal codes and the pay-back in HOOKS.md.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-E-1 | should-fix | src/Adapter/WooCart.php:192-195. | Lane H, 309b3801 (D-3423). |
| ALL-M-1 | should-fix | docs/HOOKS.md:5; tools/api-surface.php:374-380 | Lane I, 2b9da51b (D-3351). |
| ALL-M-2 | should-fix | The `cbuild_graphic_review` admin-post row lists `decision` as `approve`, `refuse` or `again`, and `cbuild_graphic_said` as `approve`, `refuse`, `refuse_by_hand`, `refuse_unpaid`, `again` or "a refusal's code". | Lane I, e08003a9. |
| ALL-M-3 | should-fix | Two public items describe 1.10.0's refund, which 1.11.0 changed. | Lane I, e08003a9. |
| ALL-B-2 | minor | src/Domain/Graphic/PrintFloor.php:43 `return (int) $settings->values[ self::KEY ];` | Lane G, 5469304c (D-3324). |
| ALL-D-13 | minor | build-tab.php reads `removeNamed`, which its `@var` doesn't declare (ALL-I-9's pattern) | Lane H, 11579d11. Tidy. |
| ALL-I-5 | minor | dependabot.yml:9-10 github-actions `directory: /`. | Lane I, 1b4ceca2 (D-3352). |
| ALL-J-6 | minor | `'http://localhost:8898'` as a fallback for `baseURL` at proof.spec.ts:427 and builder.spec.ts:4077, 4202. | Lane J, 62080bc3 (D-3438). |
| ALL-J-8 | minor | fixtures/sample-shop.php:341-364 writes `cbuild_settings['attribute_mapping']`, which fixtures/reset.php deletes on every suite fixture run, so the sample shop loses its mapping after the next run. | Lane J, 60a7abe1 (D-3436). |
| ALL-J2-13 | minor | 3d.spec.ts:323-325: `` `localhost:${ process.env.CBUILD_TESTS_PORT ?? '8899' }` ``, a lane-1 fallback that ALL-J-6's list doesn't name. | Lane J, 62080bc3 (D-3438). |
| ALL-K5-14 | minor | The title `test_every_job_the_plugin_schedules_is_in_the_snapshot` doesn't hold. | Lane K, 2f68d536. |
| ALL-K5-21 | minor | RouteTermsTest.php:55; SpecImportTest.php:946 | Lane K, 0829bfbf, 2f68d536. |
| ALL-K5-27 | minor | tests/Unit/Service/RateLimitTest.php:47-52 | Lane K, 0829bfbf, ef8b6b82. |
| ALL-L2-5 | minor | The rule is the Clock everywhere. | Lane J, fe538d6e. |
| ALL-L3-16 | minor | The prose names the wrong release. | Lane J, 9305f158. Tidy. |
| ALL-M-5 | minor | changelog.d/ (no fragment); readme.txt:151 | Lane I, 899b45e4. |
| ALL-M2-3 | minor | "A kit is four JSON documents" and "Unlike the other four" are out of date. | Lane I, e08003a9. |

## 11. Resilience and error handling

**What holds:** no finding above minor in the plugin's code. The should-fix is in the tests' error fixture, which hears scripts but not failed requests.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-J-1 | should-fix | `tests/e2e/support/test.ts:23-71`: the `pluginErrors` auto-fixture records `pageerror`, and `console` messages of type `error` whose stack holds `/plugins/creative-skateboard-builder/`. | Lane J, 77aa0362 (D-3430). |
| ALL-B-1 | minor | src/Domain/Graphic/PlacedArt.php:47 `check( ..., int $floor = PrintBand::SOFT )` and PrintBand.php `of( int $dpi, int $floor = self::SOFT )` fall back to 100 without a word. | Lane G, 53b3cccc (D-3329). |
| ALL-D-14 | minor | settings-terms.php writes `maxlength` on a textarea even when it is 0 (plausible) | Lane H, 5e36b829. |
| ALL-H-6 | minor | Values from the page put into selectors unescaped: `builder/say.ts:130` `` root?.querySelector( `[id="${ swappedFrom }"]` ) `` | Lane I, 270339a3, 9eeefeed (D-3344). |
| ALL-H-7 | minor | `admin/form/draw.ts:87-93` `mountAll()` and `admin/form/table-view.ts:236-242` `mountTables()` map `mount()` and `mountTable()` over every kit with no isolation, though each throws by design (`printed.ts:27`,... | Lane I, 187a5525 (D-3345). |
| ALL-H-8 | minor | `builder/graphic-actions.ts:40` `chunk().then( asked, fallback );` and `:50` `void loading?.then( asked, () => undefined );` handle the chunk's failure to load (ALL-H-3's fix) but not a throw or rejection inside... | Lane I, 782cc079 (D-3346). |
| ALL-I-2 | minor | `grep -n "defaults:" .github/workflows/*.yml` finds only a comment (ci.yml:11). | Lane I, 1b4ceca2 (D-3352). |
| ALL-I2-2 | minor | gates.sh:167, :189, :482, :570 and :584 are bare `hits="$(php ...)"` under :64's `set -euo pipefail`. | Lane I, 88abbdfd (D-3367). |
| ALL-I2-3 | minor | screens.mjs:53 `.catch( () => {} )`, then :55 says the picture is in place unconditionally. | Lane I, 99ddd79e, bfcd9639 (D-3369). |
| ALL-I2-12 | minor | changelog.php:137-141 checks the argument count only, though its usage says `<YYYY-MM-DD>`. | Lane I, bcea9e5c (D-3361). |
| ALL-I2-15 | minor | inline-assets.cjs:66-72 runs regex minification over the whole text. | Lane I, 5119b203 (D-3363). |
| ALL-J2-14 | minor | 3d.spec.ts:1956-1960 and 2070-2074 each add their own `page.on('console')` warning listener, a per-test copy of the net ALL-J-1 asks support/test.ts to hold. | Lane J, 77aa0362 (D-3430). |
| ALL-K2-12 | minor | tests/Benchmark/SpecsBenchmarkTest.php:261-289 | Lane K, 28d0aee2. |
| ALL-K3-7 | minor | LayerPick gives an empty refusal sentence | Lane K, 65a2f32d. |
| ALL-K5-26 | minor | `members()` writes `cbuild-members-<pid>.json` to the temp folder on every `getRule()` and never removes it. | Lane K, 0829bfbf. |
| ALL-L2-12 | minor | LayerColumnTest.php:132, :171 and :190 move files into uploads/2025/01, /04 and /02. | Lane E, 40e73302 (D-3278). Fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold. |
| ALL-M2-2 | minor | The `cbuild_graphic_editor` row ends "Always added". | Lane I, e08003a9. |

## 12. UX and content

**What holds:** the 1.10.0 review's UX issues (#343 to #354) fixed in lanes A, D and E and walked right at 8de102c9, but for the five defects walk-5 to walk-9 found around them.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ALL-F-1 | should-fix | `src/Order/WorkshopView.php:173`: `'src' => GraphicShown::address( $graphic['line']->token )` passes no order ID. | Lane H, db8ba044 (D-3401). D-2832 corrected. |
| ALL-K2-2 | should-fix | src/Admin/Check/FindingPlace.php:128-129 with src/Admin/Check/FindingRows.php:102-104 | Lane K, 19a6d0d7, 17bf6f1c, 125c6334. |
| ALL-A-13 | minor | BuildTab/Refusals.php:268-293 (labels()) has no label for a preset's `image` or for `layers.<slot>`. | Lane G, 81466a7d (D-3320). |
| ALL-A-14 | minor | ImportScreen.php:206 says "Nothing has changed." while :276 says "Nothing was changed." for the same outcome. | Lane G, 81466a7d (D-3320). |
| ALL-D-12 | minor | Search box labels ignore the owner's slot labels | Lane H, 3badbbca (D-3406). Shopper copy: "Search deck". |
| ALL-D-15 | minor | A stale comment in review.php | Lane H, 11579d11. Tidy. |
| ALL-H-9 | minor | WordPress's error red in two shades: `admin/form/style.css:33` `color: #cc1818` for a list's refusal, against `#d63638` at `style.css:14-15`, `inline/admin-build-tab.css:223` and `inline/admin-part-specs.css:153` for... | Lane I, 0bf1ee53, 9db72787 (D-3343). |
| ALL-I-14 | minor | pull_request_template.md has no changelog line. | Lane I, 1b4ceca2 (D-3352). |
| ALL-J2-18 | minor | Stale words. graphic-editor.spec.ts:1331-1333: the comment "Spec review B1 (D-2227): the rights line…" sits over the 44 px test, but belongs to :1371. | Lane J, 60a7abe1 (D-3436). |
| ALL-K2-8 | minor | The tests lock in owner-facing sentences that have a hole where a value is missing. | Lane K, 407cba81, 7fc2b774, 4b9dda3b. |
| ALL-K3-5 | minor | The title says each refusal says what to do, but only a hand list is checked | Lane K, 3f7a0332. |
| ALL-K3-6 | minor | Tests lock in broken sentences | Lane K, b7d75fbf, 7fc2b774. |
| ALL-K5-22 | minor | BuildAgainTest.php:1-2, OrderBuildsTest.php:1-2, PhasesTest.php:1-2 (no file docblock) | Lane K, b9995868. |
| ALL-L2-15 | minor | GraphicRouteTest.php:712-719: an orphan docblock ("Dispatch a request as the server would") above assertAnswered's docblock. | Lane J, 9305f158. Tidy. |
| ALL-L2-16 | minor | KitProductTest.php:130 says "only the kit's own four keys are documents", and the test at :133 is named "only the kits four keys". | Lane E, 40e73302 (D-3278). Fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold. |
| ALL-L3-17 | minor | PrintFileTest.php:280; SiteHealthTest.php:104, :298-302, :656 | Lane J, 9305f158. Tidy. |
| ALL-M-10 | minor | `composer gates` "checks:" omits gates 16 (block.json's version), 21 (readme.txt's Features), 22 (core tables, tools/core-tables-allowed.txt), 23 (a unit suffix written as a literal), 32 (a quarantine whose issue is... | Lane M, 42ea7061 (D-3460). CLAUDE.md, approved by Zach 14 Dec. |
| ALL-M-11 | minor | "Continue the numbering from D-020." The file is at D-3257. | Lane M, 42ea7061 (D-3460). CLAUDE.md, approved by Zach 14 Dec. |
| ALL-M-13 | minor | The Features list is 1.2.0's: no 3D view, See it at real size, Help me choose, smart swaps, the admin, your own graphic or the proof and print file, all in readme.txt:35-45. | Lane I, 8ef24691. |
| ALL-M-16 | minor | The heading "Milestones 12 to 19" sits over a table running to 22 and 2.0.0. | Lane I, af34efd4. |
| ALL-M2-6 | minor | The Contents list under "After 1.0" leaves out three of its h3 sections: "Milestones 12 to 19" (:535), "Before the first outside shop" and "The siblings' admins, after milestone 15". | Lane I, af34efd4. |

## The walkthrough

Taken at 8de102c9, before the reviews (WALKTHROUGH.md). Defects 1 to 4 were milestone issues whose lanes had not landed when it was taken; lane E's fixes for them landed before the audit's checkout. Lane F fixed defects 5 to 16 (343dcdb2).

| # | Defect | Severity | Fix |
| --- | --- | --- | --- |
| walk-1 | A second file chosen during an upload dropped without a word (#350) | minor | Lane E, e387e066 (D-3271) |
| walk-2 | A file over 25 MB sent in full before the refusal (#354) | minor | Lane E, e387e066, d92ba91b (D-3272) |
| walk-3 | "Reasons to refuse a graphic" empty, with no sign of the plugin's three (#353) | minor | Lane E, f88718c4, 7aa1aba5 (D-3274) |
| walk-4 | The Kit features card unchanged (#347) | should-fix | Lane E, 1c2edf35, 07d6efcf, 50f0cd9a (D-3270) |
| walk-5 | The partial-refund email sent by Mark as paid back says the shop "will pay you back" | should-fix | Lane F, 510fff74 (D-3290) |
| walk-6 | An approval on an unpaid order contradicts itself in the email and the account (#349, #351) | should-fix | Lane F, 104dae75, 4c9a31d5 (D-3291) |
| walk-7 | A refused add of a graphic under the floor says nothing to the shopper | should-fix | Lane F, 27c7cd45, b81602f1 (D-3300) |
| walk-8 | A vertical drag can make the graphic jump sideways (#343) | should-fix | Lane F, 08b91531 (D-3299, amends D-3181) |
| walk-9 | After every upload, two warnings that read as opposites | should-fix | Lane F, 4c645273 (D-3298) |
| walk-10 | The band's advice names Fit to deck when the graphic is already fitted | minor | Lane F, 4c645273, 5a955eaf (D-3297) |
| walk-11 | The floor setting clamps out-of-range numbers and says "saved" | minor | Lane F, 684f3d6f (D-3296, reverses D-571) |
| walk-12 | Staff's box doesn't say the shopper confirmed a soft print | minor | Lane F, e81cb001 (D-3293) |
| walk-13 | The refusal by hand says its sentence twice | minor | Lane F, ac96efdf (D-3292) |
| walk-14 | The approved email's deck line still says the days are "for the shop to check it" | minor | Lane F, 104dae75 (D-3291) |
| walk-15 | The ticket of a refused deck still gives every step on the deck | minor | Lane F, 3516b361 (D-3294) |
| walk-16 | Mark as paid back records a refund on one press | minor, an owner call | Lane F, 4366eaf6, 1967b57c, 06339901 (D-3295) |

Walked right: #343's covering, #323's bands, #324's faded copy, #352, #351, #348, #349, #330 and #331, #345, #346, D-3250's lead days, the keyboard at 390 px, French and right to left. Not walked: a gateway that refunds, Storefront and Kadence's light scheme, WebKit and Firefox, the 3D view and the print file against a dragged placement, Hebrew, and a real phone.

## Found while the fixes landed

| Item | Found by | Fix |
| --- | --- | --- |
| A real query a part on the cold part-card step: 16 queries for 4 cards, 36 for 24 (behind ALL-L4-4) | Lane J, writing L4-4's test at two sizes | Lane N, e9e292bf, with the test d6f857b4 (D-3500): the parts' meta primed in one query, 8 queries at four parts and at twenty-four. CI red 49389174763 ("11 queries for four parts and 31 for twenty-four"), green 49389179895 |
| `StepView::none()` lacked the compact flag its view carries | Lane H, on ALL-D-6 | Lane H, a4a7341d (D-3408) |
| OrderEmailTest failed on CI's HPOS sync leg after lane E's mailer change | CI on f7f23ac9 | Lane H, ea5c48c6 (D-3415) |
| Twelve browser shards failed on a command piped under pipefail | CI on 440c9d13 | 89230a84 (D-3471) |
| Lane G's merge e6534df6 committed with `--no-verify`: the verify self-test ran on a half-done merge | Lane G | a3b203cb (D-3370) |
| WebKit desktop at 320 by 180: a card's radio reached by Tab not scrolled into view | CI on f7f23ac9 | #355, filed the same day; lane J 07fb0bc7, 411a0ee6, 0c9d182c (20 runs of 20) |
| Lane 1's browser site served stale PHP until Apache was reloaded (opcache on the OrbStack mount) | Lanes | Lane M, D-3465: each site's PHP checked on every request (`tools/opcache-revalidate.sh`) |
| Six integration findings already fixed on `m21-ux`: ALL-L2-2, L2-8, L2-12, L2-13, L2-16, L3-10 | V4 | Lane E, 40e73302 (#329, D-3278), outside the frozen tree |
| The update check found no version or schema once lane M typed every class constant | Lane M's landing | D-3474: the tools read the schema constant typed or not |
| CI's oldest integration leg: the kses shim answered as WordPress 7.2, not 7.0 | CI run 49384168268 | D-3472 |
| CI's oldest integration leg: WordPress 7.0 writes the tickets' line break as `<br />` | CI run 49431342642 | D-3529 |
| The state route's 80 ms check failed on the runner's scale (100.1 ms against 99.4) | CI run 49402331322 | Lane P, D-3527: the runner timed beside each request |
| A helper's own test leaned on two clocks | CI run 49431338129 | Lane P, D-3530 |
| The 3D view sized its renderer while AR's session held it | Lane J's net (D-3430) | Lane P, D-3525 |

## The second pass

At 5388ae25, once the first pass's fixes had landed, eight reviews read the fixes and the code around them: the spec review (SR), the auditor on the milestone's diff since v1.10.0 (A), and area reviewers for testing (T), accessibility, internationalisation, SEO and UX (U), security and privacy (S), performance and resilience (P), DRY, SOLID and anti-patterns (D) and upgrades with the docs and tools (G). A verifier then opened every finding at its file and line, searched DECISIONS.md and graded it against AUDIT.md and D-1085 (VERIFIED.md). Four auditor rows were the same as an area reviewer's and were settled as one: A-2 = S-1 and A-3 = S-2 as should-fixes, as the same false walk claims and missing log rows were in 1.9.0 and 1.10.0; A-4 = U-3 as minor, as 1.10.0 graded the same defect; A-7 = D-5 as should-fix. Fifteen rows were raised to should-fix by D-1085 (a rule, constant or message with two homes, or a class with two jobs, unless the row gives a reason); D-7 and A-14 stayed minor with their reasons.

The reviewers' scores of the tree at 5388ae25, and a read-only re-read at 770e46ec once lanes Q, R and S had landed (AFTER-FIXES.md), before lane T's fixes:

| # | Dimension | Second pass, 5388ae25 | Re-read, 770e46ec |
| --- | --- | --- | --- |
| 1 | DRY and SOLID | 7 | 7 |
| 2 | Anti-patterns | 9 | 8.5 |
| 3 | Security | 9 | 8.5 |
| 4 | Privacy and data handling | 9 | 7.5 |
| 5 | Accessibility | 9 | 8.5 |
| 6 | Internationalisation | 8 | 8 |
| 7 | SEO | 9.5 | 9 |
| 8 | Performance | 8.5 | 8 |
| 9 | Testing | 8.5 | 8.5 |
| 10 | Upgrades and compatibility | 8.5 | 8 |
| 11 | Resilience and error handling | 9 | 9 |
| 12 | UX and content | 9 | 8.5 |

The re-read scored privacy, security and performance down because lane T's S-1, S-2, S-3, P-1 and P-2 had not landed, and DRY at 7 on its three new should-fixes (N-1 to N-3).

| ID | Dim. | Severity | Finding | Fix |
| --- | --- | --- | --- | --- |
| SR-1 | 9 | minor | #340, #318 and #93 open on milestone 21 with nothing in the decisions on what is armed for their next failure (corrected: #318 gets no `flaky`, D-3203) | Lane T, 28731965 (D-3605): the three move to milestone 22, each armed |
| SR-2 | 10 | minor | The update check records an unplaced, unordered graphic only, and no tool reads `graphic_least_dpi` on a rollback | Lane T, 60df8732 (D-3608): a placed, saved and ordered graphic and 1.11.0's floor under the old release. CI green 49470889766, break 49467171819 |
| SR-3 | 9 | minor | No gate refuses a fixed wait; 21 remain in `tests/e2e`, not the plan's 10 (corrected), and `support/test.ts` | Lane S, 4b2c9d90 (D-3589): gate 47, 13 left, each with its "Fixed wait:" reason |
| T-1 | 9 | minor | Tests reach private members by reflection; D-3522's deferral has run out | Lane S, 25fa8b99 (D-3588): gate 48 refuses a new reach, 57 allow-listed; lane U moved five and gave the 52 kept their reasons, 85f981a6 (D-3629) |
| T-2 | 9 | minor | `GraphicAdapterFailuresTest` skips where ImageMagick is missing, against D-3440 | Lane S, 60e93e30 (D-3582) |
| T-3 | 9 | minor | `PictureFilesTest` writes to the console on every run | Lane S, 3a468128 (D-3583) |
| T-4 | 9 | minor | Three one-second waits in `ar.spec.ts` | Lane S, b55759da (D-3590) |
| T-5 | 9 | minor | `e2e-lock.test.ts` reads the start after the child holds the lock, then the wall clock | Lane S, 7cce4678 (D-3585) |
| T-6 | 9 | minor | Two Vitest cases assert only `not.toThrow()` | Lane S, add9bb84 (D-3586) |
| T-7 | 9 | minor | `RunnerSpeedTest`'s tear-down unsets CI's `CBUILD_BENCHMARK_SHARED` | Lane S, 4ad86771 (D-3584) |
| T-8 | 9 | minor | Fixed waits in `board-view.spec.ts` and `builder-theme.spec.ts` | Lane S, 586f8c39 (D-3592) |
| U-1 | 6 | should-fix | `moves.ts` joins the server's three translated sentences with a space | Lane Q, 7b1a842c (D-3545) |
| U-2 | 6 | minor | Unbounded counts not through `number_format_i18n()` (corrected: only those four matter) | Lane R, 84db8e7d, 7b29af80 (D-3569) |
| U-3 = A-4 | 5 | minor | The pay-back select and checkbox repeat unnamed on an order with two graphic decks | Lane Q, 689a73b7 (D-3558) |
| U-4 | 12 | minor | "This graphic isn't here." names no next step | Lane Q, e07fb8bb (D-3553) |
| S-1 = A-2 | 3 | should-fix | SECURITY.md's 1.11.0 walk says false things of the diff: no `$wpdb` added (OptionLock adds three statements), no logger call added (`BilledGraphics` adds one), 23 files added | Lane T, a7517443, a6a32c67 (D-3600): gate 50 holds the walk to the diff; 73 files added outside the domain once Q and R landed |
| S-2 = A-3 | 4 | should-fix | PRIVACY.md has no Log row for `BilledGraphics` or `SpecTableEditor`, and never says the archive stops at 1,000 orders | Lane T, 0a80685a, 9577bd53 (D-3601): gate 51 |
| S-3 | 4 | minor | Nothing reads the browser suite's log lines for personal data | Lane T, bcd2e91c (D-3607). CI green 49467168607, break 49467174866 |
| P-1 | 8 | minor | BENCHMARK.md's v1.11.0 section has no builder's files, Lighthouse medians or Redis run | Lane T, 546aebdc (D-3606): gate 52 |
| P-2 | 8 | minor | The state route's own caps (the move, the scene shapes, a graphic placed) kept their old numbers, with stale comments (corrected: tightening them is Zach's) | Lane T, 1ae415c8 (D-3609, Zach's word on 14 December): each held to its measure in CI run 49460120618 plus 2. Green 49463290426, break 49463263846 ("38 is equal to 37 or is less than 37") |
| P-3 | 8 | minor | `early-scroll.ts`'s capture listener is never removed | Lane Q, 320ae958 (D-3541) |
| P-4 | 8 | minor | The email's copy is encoded again on every email | Lane Q, 13a4c76e (D-3555) |
| P-5 | 11 | minor | The plain graphic form catches only three refusals | Lane Q, 9048e4fa (D-3556) |
| D-1 | 1 | should-fix | Six tests walk `src/` past `SourceCode::files()` | Lane S, 410935c5 (D-3580) |
| D-2 | 1 | should-fix | Site Health writes the shop's terms' labels again | Lane R, 98ba7098 (D-3562) |
| D-3 | 1 | should-fix | Two shopper sentences written twice each | Lane Q, c7831f34 (D-3544) |
| D-4 | 1 | should-fix | `build-link.ts` writes the panel and the ids' prefix again, untied to PHP | Lane R, 1eb74222 (D-3564) |
| D-5 = A-7 | 1 | should-fix | `cart.ts`'s pattern of the confirmations' names, untied to the server's keys | Lane Q, 35889cf9 (D-3543) |
| D-6 | 1 | should-fix | The posted field's reader written in five places | Lane R, 6ed43d78 (D-3571) |
| D-7 | 1 | minor | `Cards.php`'s two lists share a shape (reason kept) | Lane R, ba1be80a (D-3566) |
| D-8 | 1 | should-fix | The terms' field names are literals in four classes | Lane R, 98ba7098 (D-3563) |
| D-9 | 1 | should-fix | 86400 in five classes beside `Day::SECONDS` | Lane R, df1e519e, cd8a2dc4, 3453d5b0 (D-3560); two kept below the PHP floor, held by `DaySecondsTest` |
| D-10 | 1 | should-fix | The failed jobs' address in two classes | Lane R, 25ccde0a (D-3561) |
| D-11 | 1 | should-fix | One msgid for a field's note and its help in four places | Lane R, 7a8dfd23 (D-3565) |
| D-12 | 1 | should-fix | The nudges written out twice, and four again in `three/steps.ts` | Lane Q, 98ef3255 (D-3542) |
| D-14 | 2 | should-fix | `GraphicCartHooks` decides the trust rule and the refusal in the hook | Lane Q, 895c5ba0 (D-3546) |
| D-15 | 2 | should-fix | `PageHooks` orders the module queue and builds the title in the hook | Lane Q, 39ce33d9 (D-3547) |
| D-16 | 8 | minor | The shop defaults read each kit's product and meta unprimed | Lane R, 7572dccd (D-3567) |
| D-17 | 2 | minor | 28 double blank lines in `src` and `templates` | Lane R, e84fd180 (D-3570) |
| D-18 | 1 | should-fix | `IntegrationTestCase`, 686 lines and 31 functions | Lane S, 5e17e9a6 (D-3581): 306 lines and four traits |
| A-1 | 1 | should-fix | `GraphicReviewView` decides the band outside `PrintBand::of()` | Lane Q, e4cee0e3 (D-3540) |
| A-5 | 1 | should-fix | The paid-back mark read in two places, and `PaidBack::owed()` asked twice a line | Lane Q, 8e24e3d3 (D-3550) |
| A-6 | 1 | minor | The order box's template joins the soft sentence | Lane Q, 97638c4f (D-3554); its fallback is N-5 (D-3624) |
| A-8 | 1 | should-fix | The confirmation rule held in the handler, and `paid_back` a literal in five places | Lane Q, bc6806ff (D-3548); its siblings are N-1 (D-3620) |
| A-9 | 8 | minor | `settled()` reads the order's lines once an item | Lane Q, 125cffdf (D-3549) |
| A-10 | 12 | minor | After an amount-only refund the box keeps asking | Lane Q, 6f9274b2 (D-3559): the box says so under the button |
| A-11 | 12 | minor | An empty "It said:" (corrected: the 1.10.0 case is D-3252's) | Lane Q, f8f31617 (D-3551) |
| A-12 | 12 | minor | "Make it smaller with Smaller." | Lane Q, 5ffbf467 (D-3552); the rest lane U, 957fc003 (D-3623) |
| A-13 | 12 | minor | The paid-back notice never says the shopper is emailed | Lane Q, 8f038bd6 (D-3557) |
| A-14 | 1 | minor | `FollowShop`'s help and note say one thing twice (reason kept: the help is the note's 140-character form) | Kept by design, recorded by lane U, ac099941 (D-3625) |
| G-1 | 10 | minor | The sample shop's mapping, removed by the reset | Lane S, 9dc76a3b (D-3591), by its docblock |
| G-2 | 10 | minor | Tests still name 1.7.0 or 1.6.0 as the previous release, and CMYK | Lane S, c89f7cc3 (D-3587) |
| G-3 | 10 | minor | `MigrationRegistry`'s `@api` reason names 1.6.0 | Lane R, 96b0d4a0 (D-3568) |
| G-4 | 10 | minor | `api-surface.php`'s header leaves out three groups | Lane T, b97da1d7 (D-3604) |
| G-5 | 10 | minor | No case for a 1.10.0 refusal by hand, refunded then and with no mark | Lane Q, 6f9274b2 (D-3559) |
| G-6 | 10 | minor | The header's version grepped in four places | Lane T, 76ead571 (D-3602) |
| G-7 | 10 | minor | `upgrade.sh` works out the release below again | Lane T, 3c7827a9 (D-3603) |

Rejected (1): D-13, a second home of the lanes' ports, which D-3353 and `tools/lane-ports-selftest.sh` already tie. Lane T also fixed the pre-commit self-test, which lacked a gate's scanner (e37523a3, D-3610), from lane R's report.

## The rounds

The second pass's fixes were read again after each fix lane, by a reviewer who had not read the code before, until no should-fix was left:

| Round | Read at | Raised | Fixed by |
| --- | --- | --- | --- |
| The second pass | 5388ae25 | 57 confirmed: 20 should-fix, 37 minor | Lanes Q, R, S and T (D-3540 to D-3610) |
| AFTER-FIXES.md | 770e46ec | N-1 to N-5: 3 should-fix, 2 minor; A-12 and T-1 in part, A-14 unrecorded; AP-1, AP-2 and I-1 noted | Lane U (D-3620 to D-3630) |
| FINAL-SCORES.md | 36fb1911 | NF-1 to NF-6: 2 should-fix, 4 minor; S-1 and S-2 found moved into NF-1 | Lane V (D-3640 to D-3648) |
| FINAL-SCORES-2.md | c24df689 | N2-1 to N2-8: 0 should-fix, 8 minor | Lane W: all eight fixed, D-3660 to D-3667 |

The second pass ends with 0 blockers and 0 should-fixes. At 36fb1911 the reviewer judged every earlier finding fixed but S-1 and S-2, whose gap had moved to the plain form's log line (NF-1), and kept A-14, N-5 and T-1's rest by decisions whose reasons hold (D-3625, D-3624, D-3629). At c24df689 every NF finding and I-2 were fixed and D-3648 was judged sound.

### Lane U

From 770e46ec, with origin/m21-ux merged in at 3dcbd26a; handback green at 36fb1911 (82 minutes, `focused.sh` whole).

| ID | Dim. | Severity | Finding | Commit | Decision |
| --- | --- | --- | --- | --- | --- |
| N-1 | 1 | should-fix | The review's decision names `approve`, `refuse` and `again` are literals in four files; A-8 gave only `paid_back` one home | 7b6cf806 | D-3620 |
| N-2 | 1 | should-fix | The address's field reader written five times (`GraphicReviewActions`, `TicketPage` three times, `SaveBuildState`); D-3571 moved only the posted one | a992518c (`Support\Queried`) | D-3621 |
| N-3 | 1, 9 | should-fix | "A sentence is written once" held by two tests with different patterns and scopes, with `src/Service`, `src/Adapter`, `src/Support` and the emails in neither | 21705873: one test over all of `src` and `templates` | D-3622 |
| N-4, A-12's rest | 12 | minor | `ArtWords.php` still says "Make it smaller with Smaller or Fit to deck." on the Low band with Fit to deck | 957fc003, 090364e5 (the `.po`) | D-3623 |
| N-5 | 11 | minor | `templates/admin/order-graphic.php` falls back to `PrintsAtWords::of()` without the band | 523f9eb8: the fallback kept for a request begun on 1.10.0 (D-1611), with the band | D-3624 |
| A-14 | 1 | minor | Kept by design with nothing in DECISIONS.md to say so | ac099941 (the record alone) | D-3625 |
| T-1's rest | 9 | minor | The 57 reaches allow-listed, not moved where a public path exists | 85f981a6: five moved, 52 kept, each with its reason | D-3629 |
| AP-1 | 2 | not graded | `PageHooks` at 360 lines with closures registered inside `kitLayout()` | 31e921c9, 954295fa: `KitPageLayout` and `KitTemplate`, named methods | D-3626 |
| AP-2 | 2 | not graded | WordPress's `_prime_post_caches()` and `_prime_term_caches()` in 24 places, no decision naming the risk | 9c9de76e, 954295fa (`Support\Primed`, with a public fallback) | D-3627 |
| I-1 | 6 | not graded | The joined-words test reads the graphic editor's modules only | 066e5c2b: all of `assets/src`, and a real join found in `chips.ts` | D-3628 |
| The Redis placement cap | 8 | not graded | Under Redis the first graphic placement with nothing kept asks 27 queries against its cap of 25, and no CI leg runs the benchmarks under Redis | 36fb1911: the two more are WordPress's and WooCommerce's; the cap holds 25 without a persistent cache and 27 with one, and `PlacementColdQueriesTest` holds the plugin's own to 23 under both, in CI's object-cache leg | D-3630 |

### Lane V

From origin/m21-ux at bab60c40; handback green at c24df689 (68 minutes).

| ID | Dim. | Severity | Finding | Commit | Decision |
| --- | --- | --- | --- | --- | --- |
| NF-1 | 3, 4 | should-fix | SECURITY.md's A09 walk says one log line was added and the diff adds two; no PRIVACY.md Log row for the plain form's failure line; gates 50 and 51 can't see a log through `RouteGuard::failed()` | a572b479 | D-3640 |
| NF-2 | 1 | should-fix | `Cards.php` names the Build tab's controls and reads terms and products from WordPress: two jobs | 4c589190: `ChosenNames` and `IdNames` | D-3641 |
| NF-3 | 1 | minor | `cart.ts`, `nav.ts` and `card-actions.ts` write the picks, assembly, replace and step names untied to the server's | 18df9690: `Service\BuildRequestKeys`, held by `ConfirmationNamesTest` | D-3642 |
| NF-4 | 7 | minor | 1.11.0's Lighthouse table gives no SEO score | 7055bacf: SEO 0.92 on the indexable pages (run 49529764857), gate 52 asks for it | D-3643 |
| NF-5 | 8 | minor | `GraphicPlacementBenchmarkTest`'s cold cap has no allowance for a persistent cache | 1623b814: 32, or 29 under Redis | D-3644 |
| NF-6 | 2 | minor | Site Health still registers closures that decide in the hook | 2ec09c37: no class of `src` registers a closure on a hook | D-3645 |
| I-2 | 6 | not graded | The joined-words test misses a template literal's space | 26e009f3 | D-3646 |
| The Infection diff | 9 | not graded | The handback's diff run at 49.38 %: the moved code uncovered | a6a3a065: 72 of 72 killed | D-3647 |
| The oldest leg | 8 | not graded | CI run 49526034996, "Integration (oldest)": `PlacementColdQueriesTest` at 24 of the plugin's own queries against 23 | c24df689: before WooCommerce 11.3 the plugin reads the deck's post itself; one more allowed there, the total of 25 kept | D-3648 |

### Lane W

The eight minors FINAL-SCORES-2.md raised at c24df689, all fixed (D-3660 to D-3667). N2-6 keeps `Cards` as one class: read whole, each member draws a document's field on a card, and a split would add delegates for 1.10.0's callers rather than move code (D-3665).

| ID | Dim. | Severity | Finding | Commit | Decision |
| --- | --- | --- | --- | --- | --- |
| N2-1 | 1 | minor (reason kept) | `SiteHealth`'s `spaceTests`, `graphicsTests` and `nameKeyTests` differ only in a property | ee6b04c2 | D-3660 |
| N2-2 | 1 | minor (reason kept) | `StepView.php:85` writes the step's name beside `BuildLink`'s, and `nav.ts` and `card-actions.ts` write it again where the server sends `stepName` | 65719f84 | D-3661 |
| N2-3 | 1 | minor | Nothing holds the PHP side of `BuildRequestKeys` | 2cbec22a | D-3662 |
| N2-4 | 7 | minor | `lhci-summary.php` marks the noindex review page "(under)" though it is not asserted (D-147) | 60b39a02 | D-3663 |
| N2-5 | 4 | minor | Gate 51 reads the first `RouteGuard` call of a file only | b02931a4 | D-3664 |
| N2-6 | 1 | minor (reason kept) | `Cards.php`'s sentence still needs one "and" | 0ff4f261 (kept one class, redocumented) | D-3665 |
| N2-7 | 6, 9 | minor | The joined-words test's reach self-test can't fail, and an inline exemption reaches the next line too | f426fd79 | D-3666 |
| N2-8 | 9 | minor | `PlacementColdQueriesTest` repeats `Products.php`'s WooCommerce 11.3 boundary | c678ccd8 | D-3667 |

## Rejected and merged

First pass, refuted by the verifiers (17): ALL-A-15, B-8, E-5, F-13, I-13, I-15, I-16, I2-16, J2-4, J2-17, K-1, K2-17, K2-23, K5-25, L2-10, L3-11, L4-12. Each verifier file gives the evidence.

First pass, folded into the finding they repeat (6): ALL-F-15 into F-1, H-3 into A-4, I2-13 into M-12, K4-3 into K5-5, K4-11 into K5-3, K5-9 into K-7.

Second pass: D-13 rejected; A-2, A-3, A-4 and A-7 settled with S-1, S-2, U-3 and D-5.

## Counts

| Verifier | Areas | Raised | Refuted | Folded | Should-fix | Minor |
| --- | --- | --- | --- | --- | --- | --- |
| V1 | A, B, C | 46 | 2 | 0 | 9 | 35 |
| V2 | D, E, F | 36 | 2 | 1 | 8 | 25 |
| V3 | H, I, I2, M, M2 | 64 | 4 | 2 | 6 | 52 |
| V4 | J, J2, L to L5 | 104 | 5 | 0 | 16 | 83 |
| V5 | K to K5 | 101 | 4 | 3 | 10 | 84 |
| | **First pass** | **351** | **17** | **6** | **49** | **279** |
| | **Second pass** | **62 ids, 58 verdicts** | **1** | **4 pairs** | **20** | **37** |
| | **Re-read at 770e46ec** | **5** | | | **3** | **2** |

No blocker in either pass. By dimension, the first pass's should-fix and minor: DRY and SOLID 26 and 62; anti-patterns 0 and 18; security 1 and 10; privacy 0 and 5; accessibility 0 and 3; internationalisation 3 and 9; SEO 0 and 2; performance 4 and 13; testing 8 and 109; upgrades 4 and 13; resilience 1 and 16; UX and content 2 and 19. Area I's report says its jscpd run could not be made, and K's found 281 clones in the tests and tools against the baseline's 273.

**The first pass at 3dcbd26a: all 328 fixed.** Lane P's reconcile at 76a3f0f3 found 324 fixed and 4 in part (ALL-F-14, I2-10, K4-13, L3-13); lane P then closed the four (9fed99e0 D-3521, e554e3c9 D-3520, 11c842d8 D-3522, b8e4046b D-3523). The seven the draft left open (ALL-J-8, J-10, J2-3, J2-5, J2-16, J2-18 and ALL-A-4's stock half) were fixed by 60a7abe1 (D-3436) and 556df594 (D-3501), and ALL-L-3 by 0b765c7a and 0b3216f4 (D-3462). The tests' clone list went from 126 to 3, each kept one with its reason (D-3531).

**The second pass, at c24df689:** all 57 fixed or kept by a decision whose reason holds (A-14 D-3625, T-1's rest D-3629), with S-1 and S-2's moved gap closed as NF-1 (D-3640). The rounds after it: N-1 to N-5 fixed by lane U, NF-1 to NF-6 and I-2 by lane V; N2-1 to N2-8, eight minors, fixed by lane W (D-3660 to D-3667). No blocker or should-fix is left.

## 1.10.0's open items

| Item | In M21 |
| --- | --- |
| #319, two WebKit phone tests | Lane B, dbb29eb8 (D-3206): the tests wait for the pick's answer drawn. Not reproduced; watched |
| #323, #324 | Lane A, eadbcbbc (D-3182), 9d7c728d (D-3183) |
| A refusal paid back by hand | D-3176: Mark as paid back, lane D 89df782c, a666b5b3 (#330, #331, D-3252); walk-5, walk-16; second pass A-5, A-8 to A-11, A-13, G-5 |
| The ticket's "Pay the shopper back yourself" stays | Lane D (#330, #331, D-3252): the ticket reads "Paid back on" once marked |
| The kept JPEG 140 B larger | Accepted (#332, D-3276) |
| A shared `tab()` helper | Lane B (D-3202) |
| The pick-timing test under load | #334, lane B (D-3204); still 104 ms under heavy local load, left |
| Storefront's footer | Lane E, 8d94cf11, 6aa972d1 (#335, D-3275, TEST-12 in part, D-3282) |
| The emails' WebP graphic | Lane E, 0cd6297d (#336, D-3273) |
| The speed gate's width press | Lane C (#338, D-3222), PERF-6 4fea1747 (D-3228), PERF-7 959d3863 (D-3227) |
| `inherits: false` | Lane C, 72335dba (#338, D-3173, D-3221, D-3222) |
| Lane briefs cap long local browser runs | In the M21 briefs |
| #322 | Already fixed by D-3070; lane E ran both tests under Redis. Close |
| `GraphicBuildShownTest` (#340) | Not reproduced in 24 seeds; moved to milestone 22, armed (D-3605) |
| TEST-2, TEST-3, #277 | Lane B, dbb29eb8, 620a3220, eefce420 (D-3200, D-3201, D-3207) |
| The open minors | Lane C, the ALL-G, ALL-H and ALL-I minors (D-3224 to D-3228) |
| #317, #318 | #317 lane E c18d6392 (D-3277); #318 not reproduced, moved to milestone 22, armed (D-3605) |
| #93 | Not seen in 58 CI runs; moved to milestone 22, armed (D-3605) |
| #177, #197, #249, #253, #267 | Close once the release's full runs pass |

## Owner calls

Answered:

| Date | Call | Where |
| --- | --- | --- |
| 14 Dec | The bands for #323 | D-3171 |
| 14 Dec | #343's covering rule | D-3172 |
| 14 Dec | #338: `inherits: false` | D-3173 |
| 14 Dec | css-what's override | D-3174 |
| 14 Dec | M21's scope; the owner's UX list is M22 | D-3175 |
| 14 Dec | A refund the gateway can't send is paid by hand and marked paid back | D-3176 |
| 14 Dec | The lanes' 1.10.0 calls kept; PrintMemory by turn | D-3177 |
| 14 Dec | The CLAUDE.md edits from ALL-M-4, M-10, M-11 and M-12 | D-3460 |
| 14 Dec | The state route's caps at 40 cold and 16 warm | D-3461 |
| 14 Dec | 1.10.0's ALL-L-3: the warm cap kept, the cold first placement held to its own | D-3462 |
| 14 Dec | No setting to cancel the whole build on a refusal (#346) | D-3463 |
| 14 Dec | slevomat as a dev tool | D-3464 |
| 14 Dec | A size gate on the test files | D-3467 |
| 14 Dec, night | The route's move, scene and placed caps tightened to each one's measure plus 2 | D-3609 |

Built on the lanes' call and open to change: D-3296 (out-of-range numbers refused, not clamped; reverses D-571), D-3295 (a required tick before Mark as paid back), D-3293 (1.10.0's soft orders counted as confirmed), D-3299 (only the axis that broke cover brought back; amends D-3181), D-3300 (Add to cart held under the floor, Save build not), D-3406 (the search box reads "Search deck", from the owner's slot label).

Waiting for Zach: where Creative Checkout's issues for #344 and #352 go. No repository by that name was found; the texts are in lane D's handback.

## Process notes

- The first pass ran read only on its own checkout, and the fixes in lanes with their own decision blocks, so no two lanes wrote one file. Lane G's block ran out at C-18, which has no decision.
- Lanes I and K worked without sites (lane 1 held). Their site tests then queued on lane 1.
- Lane G's merge used `--no-verify`, against the brief; D-3370 fixes the self-test that made it.
- The landing tree's lane 1 sites wouldn't start ("Strange wp-config.php file"), so lane C landed from its own checkout, and lane 3 needed an OrbStack restart in lane M's run.
- The duplication baselines were read entry by entry for the first time (BASELINE-REVIEW.md), which turned lane M's ratchet (D-3468 to D-3470) into a list that only shrinks, and lane P took the tests' list from 126 to 3.
- A second pass on the first pass's fixes found 20 should-fixes, 15 of them by D-1085's rule that a second home is a should-fix unless the row says why. Its area reviewers graded more leniently than its verifier.
- Lanes S and T found the gates list in CLAUDE.md behind the gates they added; the lead's 2a120b71 added 47, 48 and 50 to 52.
- Lane O's handback could not run while every lane's ports were held, so its steps ran by hand.

## Open after the tag

| Item | Status | Owner | When |
| --- | --- | --- | --- |
| Lane W (N2-1 to N2-8, minors) | Fixed | Lane W | Landed in 1.11.0 |
| The benchmarks under Redis | Measured by hand (D-3630, D-3644); no CI leg runs them | Lead | M22 |
| The release's manual accessibility passes (A11Y.md step 24) | Owed | Lead, and a tester Zach arranges | Open |
| #340, #318, #93 | Moved to milestone 22, armed (D-3605) | Lanes | M22 |
| #334's timing under heavy local load | Left as is | Lead | Watched |
| WooCommerce 11.4.0's deprecation notice in the canary (run 49456264960) | Four failures in `StateRouteCardsTest` and `StateRouteQueriesTest` | Lead | Early in M22 |
| Creative Checkout's issues (#344, #352) | Waiting | Zach | Open |
| Not walked in M21: a refunding gateway, the light schemes, WebKit and Firefox, the 3D view and the print file against a dragged placement, Hebrew, a real phone | Open | Lead | M22's walkthrough |
| The signed manifest; the screen reader passes | As before | Zach | Open |

## For Zach

- As found, the first pass scored 1.11.0 at 86 of 120, against 73 for 1.10.0 and 76 for 1.9.0. No blocker in either pass; 49 should-fixes in the first and 20 in the second, most in DRY and the tests.
- All 328 first-pass findings are fixed, and the second pass ends with no blocker and no should-fix after three more rounds (lanes U and V). Lane W has its eight minors.
- One real defect came out of a test finding: a query a part on the cold part-card step (ALL-L4-4), fixed by lane N.
- The caps you approved on 14 December are in: 40 cold and 16 warm (D-3461), and the move, scene and placed caps at their measure plus 2 (D-3609).
- After fixes: 106.5 of 120 at c24df689, by a fresh reviewer, against 86 as found (see [Scores](#scores)).
- One question: where Creative Checkout's issues for #344 and #352 go.

## Finding map

One row a verified first-pass finding, as at 3dcbd26a. "Dim." is the dimension it is scored under. Lane E's six were fixed before the audit's checkout was read. The second pass's rows are in [The second pass](#the-second-pass).

| ID | Dim. | Severity | Lane | Commit(s) | Decision | State | Note |
| --- | --- | --- | --- | --- | --- | --- | --- |
| ALL-A-1 | 1 | should-fix | G | 374f8094, 260e990d | D-3310 | fixed | |
| ALL-A-2 | 1 | minor | G | 874e5ec0 | D-3322 | fixed | |
| ALL-A-3 | 1 | should-fix | G | 75ade4f8 | D-3311 | fixed | |
| ALL-A-4 | 1 | minor | G, N | d4265479, 556df594 | D-3314, D-3501 | fixed | |
| ALL-A-5 | 1 | should-fix | G | 196de1a1 | D-3312 | fixed | |
| ALL-A-6 | 8 | should-fix | G | 0cd07733, 207941e5 | D-3313 | fixed | |
| ALL-A-7 | 8 | minor | G | 18c5dcfd | D-3315 | fixed | |
| ALL-A-8 | 8 | minor | G | c4592891 | D-3316 | fixed | |
| ALL-A-9 | 1 | minor | G | 0365bdd7 | D-3317 | fixed | |
| ALL-A-10 | 6 | minor | G | 7c45fcdc, 575d502a, f4a9439b | D-3318 | fixed | |
| ALL-A-11 | 6 | minor | G | 7c45fcdc, 575d502a, f4a9439b | D-3318 | fixed | |
| ALL-A-12 | 6 | minor | G | 551aaca6 | D-3319 | fixed | |
| ALL-A-13 | 12 | minor | G | 81466a7d | D-3320 | fixed | |
| ALL-A-14 | 12 | minor | G | 81466a7d | D-3320 | fixed | |
| ALL-A-16 | 1 | minor | G | 7c7953a8 | D-3321 | fixed | |
| ALL-A-17 | 1 | minor | G | 7c7953a8 | D-3321 | fixed | |
| ALL-B-1 | 11 | minor | G | 53b3cccc | D-3329 | fixed | |
| ALL-B-2 | 10 | minor | G | 5469304c | D-3324 | fixed | |
| ALL-B-3 | 1 | minor | G | b1d8eee7 | D-3323 | fixed | |
| ALL-B-4 | 1 | minor | G | b1d8eee7 | D-3323 | fixed | |
| ALL-B-5 | 6 | minor | G | 02e96a8d | D-3327 | fixed | |
| ALL-B-6 | 3 | minor | G | 5469304c | D-3324 | fixed | |
| ALL-B-7 | 1 | minor | G | 711333f2 | D-3328 | fixed | |
| ALL-B-9 | 2 | minor | G | 3a4f8c94 | D-3325 | fixed | |
| ALL-B-10 | 1 | minor | G | aeb655b3 | none | fixed | tidy |
| ALL-B-11 | 1 | minor | G | 73f8223b | D-3326 | fixed | |
| ALL-C-1 | 1 | should-fix | G | 828bfc27 | D-3330 | fixed | |
| ALL-C-2 | 1 | should-fix | G | 7217053d | D-3331 | fixed | |
| ALL-C-3 | 1 | should-fix | G | c9769f0c | D-3332 | fixed | |
| ALL-C-4 | 1 | should-fix | G | 59407dd2 | D-3333 | fixed | |
| ALL-C-5 | 1 | should-fix | G | 4bc76842 | D-3335 | fixed | |
| ALL-C-6 | 1 | minor | G | 998f0ec0, f41de5a9 | D-3334 | fixed | |
| ALL-C-7 | 1 | minor | G | be18435c | D-3336 | fixed | |
| ALL-C-8 | 1 | minor | G | a8fc5770 | none | fixed | tidy |
| ALL-C-9 | 2 | minor | G | 346a2a25 | none | fixed | tidy |
| ALL-C-10 | 2 | minor | G | 13484af0 | D-3338 | fixed | |
| ALL-C-11 | 2 | minor | G | b54f5327; held by lane M's sniff | D-3337, D-3464 | fixed | |
| ALL-C-12 | 2 | minor | G | b1be92a4; held by lane M's sniff in part | D-3464 | fixed | tidy |
| ALL-C-13 | 2 | minor | G | a2ce9f95 | none | fixed | tidy |
| ALL-C-14 | 2 | minor | G | a2ce9f95 | none | fixed | tidy |
| ALL-C-15 | 2 | minor | G | 5b4f73ac; held by lane M's sniff | D-3464 | fixed | tidy |
| ALL-C-16 | 8 | minor | G | a3532ee9 | D-3339 | fixed | |
| ALL-C-17 | 4 | minor | G | a3532ee9 | D-3339 | fixed | |
| ALL-C-18 | 8 | minor | G | 4e173cb0 | none | fixed | no decision: lane G's block was used up |
| ALL-D-1 | 1 | should-fix | H | 21956320 | D-3400 | fixed | |
| ALL-D-2 | 6 | should-fix | H | eedd8830 | D-3402 | fixed | |
| ALL-D-3 | 1 | minor | H | a2e33d4b | D-3410 | fixed | |
| ALL-D-4 | 1 | minor | H | 93f7a64f | D-3407 | fixed | |
| ALL-D-5 | 1 | minor | H | 93f7a64f | D-3407 | fixed | |
| ALL-D-6 | 1 | minor | H | a4a7341d | D-3408 | fixed | found StepView::none lacked compact |
| ALL-D-7 | 2 | minor | H | 8a45e9dc, a2e33d4b | D-3409, D-3410 | fixed | |
| ALL-D-8 | 2 | minor | H | 59400376 | D-3412 | fixed | |
| ALL-D-9 | 2 | minor | H | 11579d11 | none | fixed | tidy |
| ALL-D-10 | 3 | minor | H | 5afb6eea, 3374d824 | D-3411 | fixed | |
| ALL-D-11 | 6 | minor | H | 3e941aec | none | fixed | |
| ALL-D-12 | 12 | minor | H | 3badbbca | D-3406 | fixed | shopper copy: "Search deck" |
| ALL-D-13 | 10 | minor | H | 11579d11 | none | fixed | tidy |
| ALL-D-14 | 11 | minor | H | 5e36b829 | none | fixed | |
| ALL-D-15 | 12 | minor | H | 11579d11 | none | fixed | tidy |
| ALL-E-1 | 10 | should-fix | H | 309b3801 | D-3423 | fixed | |
| ALL-E-2 | 1 | should-fix | H | def2e1c9 | D-3403 | fixed | |
| ALL-E-3 | 1 | should-fix | H | 294b9cb1 | D-3404 | fixed | |
| ALL-E-4 | 1 | minor | H | 2095d20f | D-3413 | fixed | |
| ALL-E-6 | 1 | minor | H | 1f8773fc | D-3416 | fixed | |
| ALL-F-1 | 12 | should-fix | H | db8ba044 | D-3401 | fixed | D-2832 corrected |
| ALL-F-2 | 1 | should-fix | H | 08503bd5 | D-3424 | fixed | D-3250 corrected |
| ALL-F-3 | 1 | minor | H | aa2e70c2 | D-3414 | fixed | |
| ALL-F-4 | 3 | minor | H | aa2e70c2 | D-3414 | fixed | |
| ALL-F-5 | 1 | minor | H | b3078b44 | D-3417 | fixed | |
| ALL-F-6 | 1 | minor | H | 85e149a0 | D-3418 | fixed | |
| ALL-F-7 | 1 | minor | H | 8365def1 | D-3419 | fixed | |
| ALL-F-8 | 6 | should-fix | H | eedd8830 | D-3402 | fixed | |
| ALL-F-9 | 6 | minor | H | 3e941aec | none | fixed | |
| ALL-F-10 | 1 | minor | H | 11579d11 | none | fixed | tidy |
| ALL-F-11 | 1 | minor | H | da478ac9, 8a747db8, 83ea085b | D-3420 | fixed | |
| ALL-F-12 | 1 | minor | H | 69198fe8 | D-3421 | fixed | |
| ALL-F-14 | 1 | minor | H, P | 71a81116, 9fed99e0 | D-3422, D-3521 | fixed | |
| ALL-H-1 | 1 | should-fix | I | e887ec7e, b271835f, 2b9da51b | D-3340 | fixed | |
| ALL-H-2 | 1 | minor | I | e64bef8d, b271835f, ce40341f | D-3348 | fixed | |
| ALL-H-4 | 1 | minor | I | a9bd8257 | D-3342 | fixed | |
| ALL-H-5 | 6 | minor | I | 31d9c29f | D-3341 | fixed | |
| ALL-H-6 | 11 | minor | I | 270339a3, 9eeefeed | D-3344 | fixed | |
| ALL-H-7 | 11 | minor | I | 187a5525 | D-3345 | fixed | |
| ALL-H-8 | 11 | minor | I | 782cc079 | D-3346 | fixed | |
| ALL-H-9 | 12 | minor | I | 0bf1ee53, 9db72787 | D-3343 | fixed | |
| ALL-H-10 | 2 | minor | I | 95beb80b | D-3347 | fixed | |
| ALL-I-1 | 9 | should-fix | I | bae5249d | D-3349 | fixed | |
| ALL-I-2 | 11 | minor | I | 1b4ceca2 | D-3352 | fixed | |
| ALL-I-3 | 9 | minor | I | 1b4ceca2 | D-3352 | fixed | |
| ALL-I-4 | 9 | minor | I | 1b4ceca2 | D-3352 | fixed | |
| ALL-I-5 | 10 | minor | I | 1b4ceca2 | D-3352 | fixed | |
| ALL-I-6 | 1 | minor | I | 1b4ceca2 | D-3352 | fixed | |
| ALL-I-7 | 1 | minor | I | 5d4440bc | D-3353 | fixed | |
| ALL-I-8 | 1 | minor | I | e3d264fd, 5586abd8, 11c92549 | D-3365 | fixed | |
| ALL-I-9 | 1 | minor | I | e3d264fd, 5586abd8, 11c92549 | D-3365 | fixed | |
| ALL-I-10 | 1 | minor | I | 9d4ebb23 | D-3355 | fixed | |
| ALL-I-11 | 9 | minor | I | 9d4ebb23 | D-3355 | fixed | |
| ALL-I-12 | 1 | minor | I, P | db0fe239 | D-3368, D-3531 | fixed | one clone kept with its reason |
| ALL-I-14 | 12 | minor | I | 1b4ceca2 | D-3352 | fixed | |
| ALL-I2-1 | 9 | minor | I | 1112dca5, d1acf7e1 | D-3350 | fixed | |
| ALL-I2-2 | 11 | minor | I | 88abbdfd | D-3367 | fixed | |
| ALL-I2-3 | 11 | minor | I | 99ddd79e, bfcd9639 | D-3369 | fixed | |
| ALL-I2-4 | 1 | minor | I | 3ba2cbef | D-3360 | fixed | |
| ALL-I2-5 | 1 | minor | I | 60dcad93 | D-3354 | fixed | |
| ALL-I2-6 | 1 | minor | I | 99ddd79e, bfcd9639 | D-3369 | fixed | |
| ALL-I2-7 | 1 | minor | I | 29271b02 | D-3368 | fixed | |
| ALL-I2-8 | 6 | minor | I | 41bae17d | D-3362 | fixed | |
| ALL-I2-9 | 3 | minor | I | 83b8b6b2 | D-3366 | fixed | |
| ALL-I2-10 | 1 | minor | I, P | ed429a90, e554e3c9 | D-3369, D-3520 | fixed | |
| ALL-I2-11 | 9 | minor | I | 3ba2cbef | D-3360 | fixed | |
| ALL-I2-12 | 11 | minor | I | bcea9e5c | D-3361 | fixed | |
| ALL-I2-14 | 9 | minor | I | 4146ce2b | D-3364 | fixed | |
| ALL-I2-15 | 11 | minor | I | 5119b203 | D-3363 | fixed | |
| ALL-J-1 | 11 | should-fix | J | 77aa0362 | D-3430 | fixed | |
| ALL-J-2 | 9 | should-fix | J | e4ee0d70 | D-3433 | fixed | |
| ALL-J-3 | 1 | should-fix | J | 62080bc3 | D-3434 | fixed | |
| ALL-J-4 | 1 | should-fix | J | 62080bc3 | D-3437 | fixed | |
| ALL-J-5 | 4 | minor | J | 62080bc3 | D-3437 | fixed | |
| ALL-J-6 | 10 | minor | J | 62080bc3 | D-3438 | fixed | |
| ALL-J-7 | 2 | minor | J | 62080bc3 | D-3437 | fixed | |
| ALL-J-8 | 10 | minor | J | 60a7abe1 | D-3436 | fixed | |
| ALL-J-9 | 9 | minor | J | 77aa0362, 03e57cb1 | D-3431 | fixed | |
| ALL-J-10 | 9 | minor | J | 60a7abe1 | D-3436 | fixed | |
| ALL-J-11 | 2 | minor | J | 77aa0362 | D-3431 | fixed | |
| ALL-J-12 | 1 | minor | J | 236bdba5 | D-3439 | fixed | |
| ALL-J2-1 | 9 | minor | J | b8672004 | D-3432 | fixed | |
| ALL-J2-2 | 9 | minor | J | 62080bc3 | D-3434, D-3437 | fixed | |
| ALL-J2-3 | 9 | minor | J | 60a7abe1 | D-3436 | fixed | |
| ALL-J2-5 | 9 | minor | J | 60a7abe1 | D-3436 | fixed | |
| ALL-J2-6 | 5 | minor | J | 62080bc3 | D-3434, D-3437 | fixed | |
| ALL-J2-7 | 9 | minor | J | 62080bc3, 4a9fbb02 | D-3434, D-3435 | fixed | |
| ALL-J2-8 | 1 | should-fix | J | 62080bc3 | D-3434, D-3437 | fixed | |
| ALL-J2-9 | 1 | should-fix | J | 62080bc3 | D-3434, D-3437 | fixed | |
| ALL-J2-10 | 1 | should-fix | J | 62080bc3 | D-3434, D-3437 | fixed | |
| ALL-J2-11 | 1 | should-fix | J | 62080bc3 | D-3434, D-3437 | fixed | |
| ALL-J2-12 | 1 | should-fix | J | 62080bc3 | D-3434, D-3437 | fixed | |
| ALL-J2-13 | 10 | minor | J | 62080bc3 | D-3438 | fixed | |
| ALL-J2-14 | 11 | minor | J | 77aa0362 | D-3430 | fixed | |
| ALL-J2-15 | 8 | minor | J | 236bdba5, 62080bc3 | D-3439 | fixed | |
| ALL-J2-16 | 2 | minor | J | 60a7abe1 | D-3436 | fixed | |
| ALL-J2-18 | 12 | minor | J | 60a7abe1 | D-3436 | fixed | |
| ALL-K-2 | 1 | should-fix | K | 51057ca0 | none | fixed | |
| ALL-K-3 | 9 | minor | K | cf272bd8 | none | fixed | |
| ALL-K-4 | 9 | minor | K | 77d9e875 | none | fixed | |
| ALL-K-5 | 9 | minor | K | 3de3c347 | none | fixed | |
| ALL-K-6 | 9 | minor | K | ce9ae1ab | D-3387 | fixed | |
| ALL-K-7 | 9 | minor | K | 8e73d59d | none | fixed | |
| ALL-K-8 | 4 | minor | K | 3fb0df45 | none | fixed | |
| ALL-K-9 | 1 | minor | K | 0a0bf6fa, 4f2ff6e0 | none | fixed | |
| ALL-K2-1 | 9 | should-fix | K | 717c1cfc, b84a0922 | none | fixed | |
| ALL-K2-2 | 12 | should-fix | K | 19a6d0d7, 17bf6f1c, 125c6334 | none | fixed | |
| ALL-K2-3 | 9 | minor | K | dba00f44 | none | fixed | |
| ALL-K2-4 | 1 | should-fix | K | 783b63be, 4b9dda3b | none | fixed | |
| ALL-K2-5 | 1 | minor | K | e171e379 | none | fixed | |
| ALL-K2-6 | 9 | minor | K | b3e2d522 | none | fixed | |
| ALL-K2-7 | 9 | minor | K | d4358dd4 | none | fixed | |
| ALL-K2-8 | 12 | minor | K | 407cba81, 7fc2b774, 4b9dda3b | none | fixed | |
| ALL-K2-9 | 8 | minor | K | 51057ca0 | none | fixed | |
| ALL-K2-10 | 8 | minor | K | 2caa4e88 | D-3388 | fixed | |
| ALL-K2-11 | 9 | minor | K | 2caa4e88 | D-3388 | fixed | |
| ALL-K2-12 | 11 | minor | K | 28d0aee2 | none | fixed | |
| ALL-K2-13 | 9 | minor | K | fb3e49d4 | none | fixed | |
| ALL-K2-14 | 9 | minor | K | fb3e49d4 | none | fixed | |
| ALL-K2-15 | 9 | minor | K | 51057ca0 | none | fixed | |
| ALL-K2-16 | 9 | minor | K | 51057ca0 | none | fixed | |
| ALL-K2-18 | 9 | minor | K | afe3ef56 | none | fixed | |
| ALL-K2-19 | 9 | minor | K | d9e5f4df | none | fixed | |
| ALL-K2-20 | 1 | minor | K | eae94ff8 | none | fixed | |
| ALL-K2-21 | 1 | minor | K | 8213869a, 70366411 | none | fixed | |
| ALL-K2-22 | 1 | minor | K | 0a0bf6fa | none | fixed | |
| ALL-K2-24 | 1 | minor | K | 28d0aee2 | none | fixed | |
| ALL-K2-25 | 1 | minor | K | 39a2dbd4, e171e379 | none | fixed | |
| ALL-K2-26 | 9 | minor | K | e5c36c6a | none | fixed | |
| ALL-K2-27 | 9 | minor | K | c39d49eb | none | fixed | |
| ALL-K2-28 | 9 | minor | K | 99883cf8, babc08d2 | none | fixed | |
| ALL-K2-29 | 9 | minor | K | 99883cf8 | none | fixed | |
| ALL-K2-30 | 9 | minor | K | 717c1cfc | none | fixed | |
| ALL-K3-1 | 9 | should-fix | K | c6b85946 | none | fixed | |
| ALL-K3-2 | 1 | should-fix | K | e362b626, 125c6334 | none | fixed | |
| ALL-K3-3 | 6 | should-fix | K | 4e3f75ee, 125c6334 | none | fixed | |
| ALL-K3-4 | 9 | should-fix | K | 2a22ac1d | none | fixed | |
| ALL-K3-5 | 12 | minor | K | 3f7a0332 | none | fixed | |
| ALL-K3-6 | 12 | minor | K | b7d75fbf, 7fc2b774 | none | fixed | |
| ALL-K3-7 | 11 | minor | K | 65a2f32d | none | fixed | |
| ALL-K3-8 | 6 | minor | G | 374f8094 | D-3310 | fixed | fixed with ALL-A-1 |
| ALL-K3-9 | 9 | minor | K | 384b80de | none | fixed | |
| ALL-K3-10 | 4 | minor | K | 7370eee8 | none | fixed | |
| ALL-K3-11 | 1 | minor | K | ed4ed5d8 and eleven more | none | fixed | |
| ALL-K3-12 | 9 | minor | K | 89a9d331, 5d3ac173 | none | fixed | |
| ALL-K3-13 | 9 | minor | K | 3c8dd5d0 | none | fixed | |
| ALL-K3-14 | 9 | minor | K | d31d2909 | none | fixed | |
| ALL-K3-15 | 9 | minor | K | 89a9d331 | none | fixed | |
| ALL-K3-16 | 9 | minor | K | 89a9d331 | none | fixed | |
| ALL-K3-17 | 9 | minor | K | 712dcb2d | none | fixed | |
| ALL-K3-18 | 9 | minor | K | ba143aa0 | none | fixed | |
| ALL-K3-19 | 9 | minor | K | 5849a6a5 | none | fixed | |
| ALL-K4-1 | 9 | should-fix | K | 25525bee | none | fixed | |
| ALL-K4-2 | 1 | minor | K | cbd25dbf | none | fixed | |
| ALL-K4-4 | 1 | minor | K | ed4ed5d8 | none | fixed | |
| ALL-K4-5 | 9 | minor | K | 04e5d1b3 | none | fixed | |
| ALL-K4-6 | 9 | minor | K | 7370eee8 | none | fixed | |
| ALL-K4-7 | 9 | minor | K | 04e5d1b3 | none | fixed | |
| ALL-K4-8 | 9 | minor | K | aeafde5c, 0ef59985 | none | fixed | |
| ALL-K4-9 | 9 | minor | K | e2d2045b, 63b24c80 | none | fixed | |
| ALL-K4-10 | 9 | minor | K | 63b24c80, 440dd5a2, a5aeeef1 | none | fixed | |
| ALL-K4-12 | 9 | minor | K | 19ba943e | none | fixed | |
| ALL-K4-13 | 9 | minor | K, P | 28706608, 11c842d8 | D-3522 | fixed | see T-1 |
| ALL-K4-14 | 1 | minor | K | b29fe470, cfab2d91, 81a8f0da, 616ca4b3 | none | fixed | |
| ALL-K4-15 | 9 | minor | K | b9995868 | none | fixed | |
| ALL-K5-1 | 1 | minor | K | b48cb6f5 | none | fixed | |
| ALL-K5-2 | 1 | minor | K | ed4ed5d8, 74d6d4e6 | none | fixed | |
| ALL-K5-3 | 1 | should-fix | K | 0ecbb35f, 122c6f6c, 2f68d536, 35307b64, 64812034 | none | fixed | |
| ALL-K5-4 | 1 | minor | K | bd5b52a8 | none | fixed | |
| ALL-K5-5 | 1 | minor | K | cbd25dbf | none | fixed | |
| ALL-K5-6 | 9 | minor | K | 9e6d4a7c | none | fixed | |
| ALL-K5-7 | 9 | minor | K | 9e6d4a7c | none | fixed | |
| ALL-K5-8 | 9 | minor | K | 9e6d4a7c | none | fixed | |
| ALL-K5-10 | 9 | minor | K | af5ed242 | none | fixed | |
| ALL-K5-11 | 9 | minor | K | 4a139978 | none | fixed | |
| ALL-K5-12 | 9 | minor | K | 7230860b | none | fixed | |
| ALL-K5-13 | 9 | minor | K | 35307b64 | none | fixed | |
| ALL-K5-14 | 10 | minor | K | 2f68d536 | none | fixed | |
| ALL-K5-15 | 9 | minor | K | 2f68d536 | none | fixed | |
| ALL-K5-16 | 9 | minor | K | 35307b64, 7370eee8 | none | fixed | |
| ALL-K5-17 | 9 | minor | K | 7343cf85 | none | fixed | |
| ALL-K5-18 | 9 | minor | K | ab97e1d7 | none | fixed | |
| ALL-K5-19 | 2 | minor | K | 64812034 | none | fixed | |
| ALL-K5-20 | 1 | minor | K | cbd25dbf | none | fixed | |
| ALL-K5-21 | 10 | minor | K | 0829bfbf, 2f68d536 | none | fixed | |
| ALL-K5-22 | 12 | minor | K | b9995868 | none | fixed | |
| ALL-K5-23 | 2 | minor | K | af5ed242 | none | fixed | |
| ALL-K5-24 | 1 | minor | K | feeb326a, fc0f35e8, 5d3ac173 | none | fixed | |
| ALL-K5-26 | 11 | minor | K | 0829bfbf | none | fixed | |
| ALL-K5-27 | 10 | minor | K | 0829bfbf, ef8b6b82 | none | fixed | |
| ALL-K5-28 | 9 | minor | K | 7343cf85 | none | fixed | |
| ALL-L-1 | 1 | should-fix | J, P | aeea7661, 31260f89, 6af7a585 | D-3531 | fixed | |
| ALL-L-2 | 1 | should-fix | J | c9fa3e91 | none | fixed | |
| ALL-L-3 | 8 | should-fix | M | 0b765c7a | D-3462 | fixed | |
| ALL-L-4 | 3 | minor | J | 23d24351 | none | fixed | |
| ALL-L-5 | 9 | minor | J | cb55c7f6 | none | fixed | |
| ALL-L-6 | 9 | minor | J | 0e048536 | none | fixed | |
| ALL-L-7 | 7 | minor | J | f42fd3e9 | none | fixed | |
| ALL-L-8 | 9 | minor | J | cb1f7f2d | none | fixed | |
| ALL-L-9 | 3 | minor | J | b1f92110 | none | fixed | |
| ALL-L-10 | 9 | minor | J | f8c108a3 | none | fixed | |
| ALL-L-11 | 9 | minor | J | b08c1764 | none | fixed | |
| ALL-L-12 | 9 | minor | J | e3680bb3, cb1f7f2d | none | fixed | |
| ALL-L2-1 | 8 | should-fix | J | 7730fc59 | none | fixed | |
| ALL-L2-2 | 8 | should-fix | E | 40e73302 | D-3278 | fixed | fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold |
| ALL-L2-3 | 9 | should-fix | J | 0946a9f1 | none | fixed | |
| ALL-L2-4 | 3 | minor | J | 23d24351 | none | fixed | |
| ALL-L2-5 | 10 | minor | J | fe538d6e | none | fixed | |
| ALL-L2-6 | 9 | minor | J | a1d41758 | none | fixed | |
| ALL-L2-7 | 9 | minor | J | fe538d6e | none | fixed | |
| ALL-L2-8 | 9 | minor | E | 40e73302 | D-3278 | fixed | fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold |
| ALL-L2-9 | 9 | minor | J | 1a72bb7f | none | fixed | |
| ALL-L2-11 | 9 | minor | J | d5b37f31 | none | fixed | |
| ALL-L2-12 | 11 | minor | E | 40e73302 | D-3278 | fixed | fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold |
| ALL-L2-13 | 9 | minor | E | 40e73302 | D-3278 | fixed | fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold |
| ALL-L2-14 | 7 | minor | J | 9305f158 | none | fixed | tidy |
| ALL-L2-15 | 12 | minor | J | 9305f158 | none | fixed | tidy |
| ALL-L2-16 | 12 | minor | E | 40e73302 | D-3278 | fixed | fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold |
| ALL-L2-17 | 9 | minor | J | ad01ae8e | none | fixed | |
| ALL-L3-1 | 9 | minor | J | 0d00e3b2 | none | fixed | |
| ALL-L3-2 | 9 | minor | J | 2d331038 | none | fixed | |
| ALL-L3-3 | 8 | minor | J | 9d2061ed | none | fixed | |
| ALL-L3-4 | 8 | minor | J | 8153b202 | none | fixed | |
| ALL-L3-5 | 9 | minor | J | 9305f158 | none | fixed | tidy |
| ALL-L3-6 | 9 | minor | J | d0fc7ecf | none | fixed | |
| ALL-L3-7 | 9 | minor | J | 9305f158 | none | fixed | tidy |
| ALL-L3-8 | 9 | minor | J | 1f0e3498 | D-3440 | fixed | |
| ALL-L3-9 | 9 | minor | J | a1d41758 | none | fixed | |
| ALL-L3-10 | 9 | minor | E | 40e73302 | D-3278 | fixed | fixed by lane E's ALL-P work (#329), which the frozen checkout did not hold |
| ALL-L3-12 | 1 | minor | J | be7c2112 | none | fixed | |
| ALL-L3-13 | 9 | minor | J, P | 6de39f6f, b8e4046b | D-3523 | fixed | |
| ALL-L3-14 | 9 | minor | J | 3a9701d3 | none | fixed | |
| ALL-L3-15 | 9 | minor | J | 209ca1f2 | none | fixed | |
| ALL-L3-16 | 10 | minor | J | 9305f158 | none | fixed | tidy |
| ALL-L3-17 | 12 | minor | J | 9305f158 | none | fixed | tidy |
| ALL-L3-18 | 9 | minor | J | 6bbcb57a | none | fixed | |
| ALL-L3-19 | 1 | minor | J | 3762a5d6 | none | fixed | |
| ALL-L3-20 | 9 | minor | J | 9305f158 | none | fixed | tidy |
| ALL-L4-1 | 9 | minor | J | b2de32b0 | D-3451 | fixed | |
| ALL-L4-2 | 9 | minor | J | b2de32b0 | D-3451 | fixed | |
| ALL-L4-3 | 9 | minor | J | d13395ad | none | fixed | |
| ALL-L4-4 | 8 | minor | N | e9e292bf, d6f857b4 | D-3500 | fixed | a real query a part behind the test |
| ALL-L4-5 | 9 | minor | J | d13395ad | none | fixed | |
| ALL-L4-6 | 9 | minor | J | b08c1764 | none | fixed | |
| ALL-L4-7 | 9 | minor | J | 3366b75f, cb1f7f2d | none | fixed | |
| ALL-L4-8 | 9 | minor | J | 3366b75f | none | fixed | |
| ALL-L4-9 | 9 | minor | J | 3366b75f, 8f50708b, cb1f7f2d | none | fixed | |
| ALL-L4-10 | 9 | minor | J | 92f182b5 | none | fixed | |
| ALL-L4-11 | 5 | minor | J | 8f50708b | D-3452 | fixed | |
| ALL-L4-13 | 1 | minor | J | 92f182b5 | none | fixed | |
| ALL-L4-14 | 3 | minor | J | fd607aae, b2d888b6 | none | fixed | |
| ALL-L5-1 | 9 | minor | J | cb1f7f2d | none | fixed | |
| ALL-L5-2 | 9 | minor | J | 62b1cd39 | none | fixed | |
| ALL-L5-3 | 9 | minor | J | b3b7b0a9 | none | fixed | |
| ALL-L5-4 | 9 | should-fix | J | 2530fdad, f801cd75 | D-3450 | fixed | |
| ALL-L5-5 | 9 | minor | J | 791e05e2 | D-3453 | fixed | |
| ALL-L5-6 | 9 | minor | J | 791e05e2 | D-3453 | fixed | |
| ALL-L5-7 | 9 | minor | J | 548c8e19 | none | fixed | |
| ALL-L5-8 | 1 | minor | J | 0ce24952 | none | fixed | |
| ALL-L5-9 | 9 | minor | J | 6cc4c831, 7257d4c5 | none | fixed | |
| ALL-L5-10 | 9 | minor | J | 1b30d79c | none | fixed | |
| ALL-L5-11 | 9 | minor | J | 1b30d79c | none | fixed | |
| ALL-M-1 | 10 | should-fix | I | 2b9da51b | D-3351 | fixed | |
| ALL-M-2 | 10 | should-fix | I | e08003a9 | none | fixed | |
| ALL-M-3 | 10 | should-fix | I | e08003a9 | none | fixed | |
| ALL-M-4 | 9 | minor | M | 42ea7061 | D-3460 | fixed | CLAUDE.md, approved by Zach 14 Dec |
| ALL-M-5 | 10 | minor | I | 899b45e4 | none | fixed | |
| ALL-M-6 | 5 | minor | I | abafc733 | none | fixed | |
| ALL-M-7 | 3 | minor | I | e08003a9, abafc733 | none | fixed | |
| ALL-M-8 | 8 | minor | I | a141e82a | none | fixed | |
| ALL-M-9 | 4 | minor | I | 1f51c2f6 | none | fixed | |
| ALL-M-10 | 12 | minor | M | 42ea7061 | D-3460 | fixed | CLAUDE.md, approved by Zach 14 Dec |
| ALL-M-11 | 12 | minor | M | 42ea7061 | D-3460 | fixed | CLAUDE.md, approved by Zach 14 Dec |
| ALL-M-12 | 8 | minor | M | 42ea7061 | D-3460 | fixed | CLAUDE.md, approved by Zach 14 Dec |
| ALL-M-13 | 12 | minor | I | 8ef24691 | none | fixed | |
| ALL-M-14 | 3 | minor | I | de7ba20a | none | fixed | |
| ALL-M-15 | 2 | minor | I | de7ba20a | none | fixed | |
| ALL-M-16 | 12 | minor | I | af34efd4 | none | fixed | |
| ALL-M2-1 | 3 | should-fix | I | e08003a9 | none | fixed | |
| ALL-M2-2 | 11 | minor | I | e08003a9 | none | fixed | |
| ALL-M2-3 | 10 | minor | I | e08003a9 | none | fixed | |
| ALL-M2-4 | 9 | minor | I | e08003a9 | none | fixed | |
| ALL-M2-5 | 8 | minor | I | a141e82a | none | fixed | |
| ALL-M2-6 | 12 | minor | I | af34efd4 | none | fixed | |
