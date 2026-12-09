# Release audit: 1.9.0

The whole codebase at the landed M19 stack, frozen at 51275e5b on 7 December 2026. As D-1091 sets, the audit read the whole tree, not the milestone's diff. It ran in two passes, each checked by fresh verifiers told to disprove every finding from the code at 51275e5b; where a verifier corrected a finding, the corrected form stands. Verified: 271 findings, 0 blockers, 72 should-fix and 199 minor, with 25 rejected and 29 folded into the finding they repeat. PERF-3, rejected by its verifier, was built on Zach's call (D-2297).

This is the first audit with scores (Zach, 8 December): each dimension out of 10 as found, and again after the fixes. The fixes ran in nine groups, and all nine have landed on `m19-module-a`, with the move to WordPress 7.2, up to 8aefa2b6. Each finding below gives the commit and decision that fixed it there, checked in the commit and the code, or says why it is not fixed. What was found while the fixes landed is under [Found while the fixes landed](#found-while-the-fixes-landed).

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
- [1.8.0's open items](#180s-open-items)
- [Owner calls](#owner-calls)
- [Process notes](#process-notes)
- [Open after the tag](#open-after-the-tag)
- [For Zach](#for-zach)

## How it was run

**The frozen checkout.** `csb-rel19` at 51275e5b, read only: no writes, no git command that writes, no `git stash`, no wp-env site (BRIEF.md, BRIEF-ALL.md). Where a rule cites core, the auditors read WordPress 7.1.5 and WooCommerce 11.3.1 under `~/.wp-env`.

**The first pass, by area.** Seven fresh auditors read their area, with the code and the rules and no milestone review, and the walkthrough was taken on lane 3 at the same commit (WALKTHROUGH.md, 101 screenshots). The dimension auditors read mostly 1.9.0's own code; the DRY and SOLID auditors read every file whole, continued where one ran short of room (COH-A, COH-B to COH-B5, COH-C, COH-D). Fresh verifiers checked them in VERIFIED-A to VERIFIED-E.

**The second pass, holistic.** The first pass left most of the older code read only for dimensions 1 and 2. So a second pass read every file in each area whole against dimensions 3 to 12, every rule under each (BRIEF-ALL.md); with the COH pass, every file was read whole against all twelve. Where an auditor ran out of room it stopped at a file boundary and a continuation read the rest: ALL-A2 to ALL-A4 after ALL-A, ALL-F2 after ALL-F, ALL-H2 to ALL-H5 after ALL-H, and ALL-H4 took `Settings/Terms.php` 135 to 283 from ALL-B. Each ALL file gives a score per dimension for its area. Fresh verifiers checked them in VERIFIED-F and VERIFIED-G, on 51275e5b.

Each finding's ID names the area that raised it:

| Prefix | Area |
| --- | --- |
| SEC | Security and privacy |
| UPD | Upgrades, rollback, uninstall and resilience |
| COH, COH-A to COH-D | DRY and SOLID, and anti-patterns: PHP (COH, A, B to B5), TypeScript (C), templates and stylesheets (D) |
| PERF | Performance |
| UX | UX and content, accessibility, internationalisation and SEO |
| JS, TEST | Cohesion in the TypeScript, and the tests |
| DOCS | The public documents against the code |
| Walkthrough D-1 to D-20 | The walkthrough's defects. Written "walkthrough D-n" here so they aren't read as decisions |
| NEW-1 | Raised by the verifier of the UX, JS-TEST, DOCS and walkthrough reports |
| ALL-A to ALL-H5 | The second pass: domain, services and install (A to A4), admin (B), shopper's PHP (C), the other PHP layers (D), adapters (E), TypeScript (F, F2), stylesheets (G), tools, CI and documents (H to H5) |

**The fixes.** Nine groups, each on a branch from `origin/m19-module-a`, each with its own block of decision numbers, under one brief (FIX-BRIEF.md). Every code fix came test first: a test or gate that failed on the old code, then the fix, then a deliberate-break run reverting the fix once; the commit message carries the red run and the break. Every killable mutant on the changed lines was killed (Infection's diff run, and StrykerJS on the changed TypeScript). No test was weakened, no floor or cap lowered, no timeout raised.

| Group | Findings | Decisions | State |
| --- | --- | --- | --- |
| S1, security and retention | SEC-1, SEC-3, SEC-6, SEC-7, UPD-1 to UPD-4, UPD-6 to UPD-8, UPD-10, NEW-1, COH-2, COH-3, COH-6, COH-8, COH-9, COH-12, COH-14, COH-B-5, COH-B-7, COH-B4-4 to COH-B4-6, COH-B4-8, COH-B4-9, COH-B4-17, COH-B5-8, walkthrough D-20 | D-2270 to D-2289 | Landed, e3d848c3 (32 commits) |
| S2, the GD floor and the display copy | PERF-1, PERF-3, PERF-4, PERF-5, PERF-7 to PERF-10, SEC-4, COH-4, COH-10, COH-11, COH-13, COH-A1, COH-B4-14, COH-B5-7, UX-9, UX-10 | D-2290 to D-2306 | Landed, 011da3fb |
| F, the shopper's front end | UX-2 to UX-8, UX-11 to UX-15, JS-2, JS-3, TEST-2, TEST-4, COH-D-2 to COH-D-4, COH-D-17, walkthrough D-1, D-4 to D-10, D-13, D-15, D-16, D-19 | D-2250 to D-2269 | Landed, merge 46214fcf |
| D, documents and gates | TEST-1, JS-4, JS-5, DOCS-1 to DOCS-13, SEC-5, UPD-11, PERF-6, UX-1, ALL-A2-5, ALL-H to ALL-H5 | D-2310 to D-2329, D-2430 to D-2448 | Landed, 063791aa (57 commits), then 90fd3a43, 5b8ae182 and f7cec042 |
| R1, the PHP's rules | COH-A2 to COH-A17, COH-B, COH-B2, COH-B3, COH-B4-1, COH-B4-3, COH-B4-10 to COH-B4-12, COH-B5-5, COH-B5-6, COH-B5-9 to COH-B5-13 | D-2330 to D-2348 | Landed, 3a567501 (69 commits) |
| V, styles and the admin's TypeScript | ALL-F-1, ALL-F2-1 to ALL-F2-5, ALL-G-1 to ALL-G-10 | D-2410 to D-2428 | Landed, 0de7d050 (25 commits) |
| R2, the TypeScript's and stylesheets' cohesion | COH-C-1 to COH-C-8, COH-D-1, COH-D-5 to COH-D-26; and the regression V brought | D-2350 to D-2369, D-2429 | Landed, f098a6dd; then `m19-rel-r2c` (D-2452 to D-2454) as merge 8aefa2b6 |
| P, the second pass's domain, services, adapters and privacy | ALL-A, ALL-A2 (but A2-5), ALL-A3, ALL-A4, ALL-D, ALL-E1, ALL-E3 to ALL-E5 | D-2370 to D-2389 | Landed, merge 888ee766 |
| Q, the second pass's admin and shopper's PHP | ALL-B, ALL-C, ALL-E2; then the WordPress 7.2 pin move on `m19-rel-wp72` | D-2390 to D-2409 | Landed, merge f72e09f0; the move to 7.2 as merge 88adedb8 and 4743d7b2 |

TEST-3 was fixed on `m19-gd-floor` (#271), which landed before the groups started (6435cd9b, e9a86d0f). D's last branch, `m19-rel-d5`, took the two parts no group had (COH-B-3's added places and JS-4's widened part) and landed as db7218e2. F's `m19-rel-f2` (D-2451) landed as merge b644070d.

Between 51275e5b and 8aefa2b6 the branch took 322 commits, merges aside, `m19-gd-floor`'s and the language files' among them. `docs/DECISIONS.md` holds 1,461 headings at 8aefa2b6, each once. The coordinator checked at each landing that no merge lost or doubled one (MORNING.md); twice the merge driver doubled an entry moved on one side (D-2426 to D-2428 on P's landing, D-2452 on R2c's), and the identical copies were removed. Merging 8aefa2b6 into this branch kept every heading of both parents, once. The release's CI run on 8aefa2b6 was in progress when this was written.

## Scores

The rubric (Zach, 8 December): **10** no finding; **9** minors only; **7 to 8** should-fixes, none systemic; **5 to 6** several should-fixes or a systemic gap; **3 to 4** a blocker; **0 to 2** several blockers. "As found" rolls up every verified finding in the dimension across both passes, each counted once, under the dimension its verifier or auditor gave it first. 1.8.0's audit gave verdicts, not scores.

| # | Dimension | 1.9.0 as found | 1.9.0 after fixes | 1.8.0 | Why, as found |
| --- | --- | --- | --- | --- | --- |
| 1 | DRY and SOLID | 5 | 9 | not scored | 13 should-fixes across the PHP, the TypeScript and the stylesheets; rules copied in short pieces under jscpd's 70 tokens, across layers (COH-B-3, COH-B2-1, COH-C-1, COH-D-1) |
| 2 | Anti-patterns | 7 | 10 | not scored | One should-fix, COH-4: a private core function chose the editor, and the save could fall to an uncapped GD. Hooks holding logic is minor here (COH-2); its test gap is counted under 9 (ALL-H4-1) |
| 3 | Security | 6 | 10 | not scored | Five should-fixes: the plain form's shared nonce (SEC-1), the bytes kept unbounded (SEC-4), SECURITY.md's 1.9.0 walk (DOCS-2, DOCS-3), the release's zip open to the SBOM tools (ALL-H-4). No blocker |
| 4 | Privacy and data handling | 6 | 9 | not scored | Four should-fixes and SEC-2 folded into UPD-1, and a systemic gap: a graphic's file and its record could part by several paths (SEC-3, COH-B5-7, UPD-4, walkthrough D-20, UPD-1) |
| 5 | Accessibility | 5 | 10 | not scored | 15 should-fixes, and a systemic one: the accent unguarded on dark themes (ALL-G-2), with D-162's defect back in My builds (ALL-G-5) |
| 6 | Internationalisation | 7 | 10 | not scored | Two should-fixes, none systemic: the editor mirrored in RTL (COH-D-3) and attribute names past `woocommerce_attribute_label` (ALL-E2) |
| 7 | SEO | 10 | 10 | not scored | No finding. The `cbuild_graphic` post type is not public or queryable (`GraphicHooks.php:63-84`) |
| 8 | Performance | 6 | 10 | not scored | Four should-fixes, and a gap: the benchmarks didn't hold what BENCHMARK.md claims (PERF-4, DOCS-5, ALL-A2-2, ALL-H3-5) |
| 9 | Testing | 6 | 7 | not scored | Four should-fixes, and a systemic one: AUDIT.md:308 said the browser suites fail on the plugin's own errors, and nothing made them (TEST-2) |
| 10 | Upgrades and compatibility | 6 | 9 | not scored | Five should-fixes: the retention never queued again after deactivation (UPD-1), the API surface blind to new codes (DOCS-1), an export that won't import (ALL-A2-1), the update harness blind to the upkeep group (ALL-H-1), no changelog check before a tag (ALL-H-5) |
| 11 | Resilience and error handling | 6 | 9 | not scored | Ten should-fixes, across the graphics, the domain, the adapters, the admin's script and the tools; ALL-H2-1 was raised as a blocker (a merge driver dropping decisions) and verified down |
| 12 | UX and content | 6 | 10 | not scored | Nine should-fixes, among them a sold-out swap offered as "For less" (ALL-A3-1), fit judged by slot order (ALL-A3-2) and the cart's refusal of a graphic only after Add to cart (UX-7) |

**The provisional roll-up, checked.** The coordinator's roll-up was 5, 6, 6, 7, 5, 7, 10, 7, 6, 6, 6, 6. Nine stand. Three are corrected:

- **2, Anti-patterns: 6 to 7.** VERIFIED-A reduced COH-2 (the privacy hook holding logic) to minor, which leaves one should-fix in the dimension, COH-4. One should-fix with nothing systemic is the 7 to 8 band. It is 7, not 8, because "hooks hold no logic" broke in three classes (`GraphicPrivacyHooks`, `CardHooks`, `InstallHooks`).
- **4, Privacy: 7 to 6.** Four should-fixes are this dimension's (SEC-3, COH-B5-7, DOCS-7, NEW-1), with SEC-2 folded into UPD-1, and they share one gap: no single owner kept a graphic's file and record together. The network's deletion (SEC-3), an editor's stray file (COH-B5-7), a failed delete that still dropped the record (UPD-4), deletion by any other path (walkthrough D-20) and a retention that deactivation stopped for good (UPD-1) are five ways to it. That is the 5 to 6 band.
- **8, Performance: 7 to 6.** Four should-fixes (PERF-1, PERF-4, DOCS-5, ALL-A2-2), and PERF-3 built on Zach's call besides. Three of the four, with ALL-H3-5, are one gap: the benchmarks and BENCHMARK.md held less than they said. That is the 5 to 6 band.

Dimension 11 stays at 6 though it has ten should-fixes: the rubric's band is 5 to 6, and 6 is the coordinator's call within it.

**After fixes.** Scored at 8aefa2b6 from what is still open: every finding not fixed counts against its dimension, deferred or not, and so does an issue filed for M20 that is a real defect. The draft pull request's CI run on 8aefa2b6 passed (run 48191325603, two browser projects). The full set runs once the pull request is marked ready, and gates the merge; a red result there would be a finding of its own.

| # | Dimension | After fixes | The evidence |
| --- | --- | --- | --- |
| 1 | DRY and SOLID | 9 | All 13 should-fixes fixed, COH-B-3's added places last (2e95003c, D-2449). One minor stays: COH-B5-5's raw thumbnail read, kept by Zach's call (D-2338) |
| 2 | Anti-patterns | 10 | No finding open: COH-4 fixed (7e2f5b7f, D-2291) and COH-D-12's stylesheet half landed (7a06438f, D-2361) |
| 3 | Security | 10 | No finding open: all five should-fixes and six minors fixed. The signed manifest is 1.8.0's open item, not a finding |
| 4 | Privacy and data handling | 9 | Every should-fix fixed and the systemic gap closed (b2ded4d1, 8e243eb2, e1a1ebd5). One minor deferred: ALL-A-5, an ordered graphic on a cancelled, failed or refunded order, recorded for M20's A3 (D-2448) |
| 5 | Accessibility | 10 | All 15 should-fixes fixed, and the white-on-white regression V's fix brought is fixed (ed0e1899, D-2429), with axe's `equalRatio` now failing a test. #286 is a test that fails in macOS WebKit alone and passes in CI's WebKit; it is not counted |
| 6 | Internationalisation | 10 | No finding open: COH-D-3 (34c61450) and ALL-E2 (d67b94d6, 35e108a5, D-2392) fixed, with every minor |
| 7 | SEO | 10 | No finding, as found |
| 8 | Performance | 10 | No finding open: the four should-fixes and the benchmark gap fixed (f6a0fb69, 0a4344df, bbc9284e, 9121d598). D-2451's slow deck step, found while landing, is fixed |
| 9 | Testing | 7 | Every finding fixed, D-2429's gap in the axe helper closed. Open for M20 and real: #280 and #284, tests that depend on what other tests left behind, against CLAUDE.md's rule; flakes #268, #272, #273, #276 to #279, #281 and #285; and #283, lanes that start on a database WordPress hasn't upgraded. Two should-fix-sized defects and many minors, none systemic |
| 10 | Upgrades and compatibility | 9 | All five should-fixes fixed, JS-4's widened part last (72d5023d, 939cd57d, db7218e2), and the newest leg on WordPress 7.2 (D-2399, D-2400). One minor: from 1.9.0 the builder no longer sets the public `--cbuild-accent` (D-2429), so a theme rule that reads it with no fallback gets nothing. The changelog lists it under Changed, with the fallback a theme reads (60f2630c) |
| 11 | Resilience and error handling | 9 | All ten should-fixes fixed. One minor open: ALL-F-1's rest, a login page answering 200 still reloads the import's screen onto it (D-2426), for M20 |
| 12 | UX and content | 10 | All nine should-fixes fixed. ALL-A4-1 and ALL-D-4 are closed by record, as their findings allowed (D-2380, D-2379); each stands unless Zach says otherwise, and either reopened would make this 9 |

## 1. DRY and SOLID

What holds: one fit engine; the domain returns codes; time from the Clock; deptrac 0 violations; jscpd at its baseline of 5 clones, each a file head (COH.md, JS-TEST.md).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| COH-3 | should-fix | The rate counter's HMAC, cut and tally written three times (`MinuteCount.php:50-52`, `PlacementRate.php:64-68`, `UploadRate.php:55-59`) | 2b2840cf (D-2286) |
| COH-B-3 | should-fix | Limits written as numbers in admin strings outside `CountsInWordsTest`. COH-B2-2, ALL-B-6 and ALL-D-3 folded in | e71d8d9a (D-2330), and the four places left 2e95003c (D-2449) |
| COH-B-7 | should-fix | The plain form dropped the rate limit's wait (`GraphicForm.php:111-113`); Remove counted on one path only | 0671944f, 30f6a0ca (D-2275) |
| COH-B2-1 | should-fix | The assembly fields described twice, and drifted. COH-B-1 folded in | d0b34e30, 8347b943 (D-2331) |
| COH-B2-16 | should-fix | `FittedHelp` dropped the plugin's fixed notes over 140 characters | fb9b85d8 (D-2332) |
| COH-B3-1 | should-fix | `BuildStart::is` and `PresetAnswers::begun` differ | 17dcb4a5 (D-2333) |
| COH-B4-1 | should-fix | The Store API's add and resize refuse differently | 855e9ded, 3a567501 (D-2334) |
| COH-B4-9 | should-fix | The memory test's scopes omit Cron; the result array copied | 048ff510 (D-2283) |
| COH-C-1 | should-fix | The store reads undescribed keys through casts. JS-3 folded in | F's part 13be7d07, d9f360ae, 455502ff (D-2261); R2's a6774dfe (D-2350) |
| COH-D-1 | should-fix | `three.php` keeps its own view and trick lists | 3b05e4de (D-2351) |
| COH-D-4 | should-fix | The editor's legend lists lose to Storefront's `ul` | 34c61450, d41bae4c |
| COH-D-7 | should-fix | `--cbuild-control` and `--cbuild-dim` bypassed | 1aa54b28 (D-2352) |
| COH-D-22 | should-fix | `admin-import.css:50` styles by ID | 52b4e490 (D-2353) |
| COH-6 | minor | `own_graphic` not read with `KitSettings` | 7039001b, recorded (D-2289) |
| COH-8 | minor | `GraphicWords` maps HTTP codes | 176fb967 (D-2287) |
| COH-9 | minor | `GraphicCartHooks` copies the line and form readers | d5a8ce92 (D-2288) |
| COH-10 | minor | Megabytes and megapixels formatted in five places | 8299fca8 (D-2293) |
| COH-11 | minor | Ranges and defaults paired twice | 28059fb2 (D-2294) |
| COH-12 | minor | The token pattern and paths written out | 176fb967 (D-2287) |
| COH-13 | minor | The deck's middle in PHP and TypeScript | 51117fee, ebe87efe (D-2295) |
| COH-A1 | minor | The graphic's file name built by hand | 7e2f5b7f (D-2296) |
| COH-A2, COH-A3 | minor | Enum cases and switch keys listed by hand | 4d2f90ff (D-2335) |
| COH-A5 to COH-A11 | minor | Copies in the domain and services: key length, look key, unit marks, rate digits, pack holders, decimals, swaps' candidates | 7d68aacb, 8f72480a, a1ad0706, 7fdbc96d, fe4f571e, 18a9d171, c182cf8e (D-2336) |
| COH-A12, COH-A13 | minor | The guided start's budget and its cover | 765e3665 (D-2336) |
| COH-A14 to COH-A17 | minor | Layer art, photo thresholds, usual bolts, the truck's target | 724170a1, 62434031, e2c72bd1, 5b1b43b7, 429934a2, 92cb88c5 (D-2336) |
| COH-B5-5 | minor | `PartPhoto` reads raw meta beside the filtered `get_image_id()` | Kept by Zach's call, recorded: 95dde2fe (D-2338) |
| COH-B5-6, COH-B5-10, COH-B5-12, COH-B5-13 | minor | The adapters' copies and a wrong docblock | 72af5c94, 8d00b2a6, 33cd75e6 (D-2338) |
| COH-B5-8 | minor | The session started three ways | d5a8ce92 (D-2288) |
| COH-B5-9 | minor | "Is a kit" decided three ways. COH-B4-16 folded into COH-B-9 | aa481a6d (D-2337) |
| COH-B-2, COH-B-4, COH-B-5, COH-B-6, COH-B-8, COH-B-9, COH-B-10, COH-B-11, COH-B-13 | minor | The admin's and adapters' copies | d0b34e30, fe68814f, d5a8ce92, 111b4c02, c1f2b885, eb8005f2, dc0048c3, aa481a6d, 440ba3a2, 6b643f52, 3d66f2fc, 68e5917c, a5edf9bf (D-2331, D-2337, D-2345 to D-2347, D-2339) |
| COH-B2-3 to COH-B2-12, COH-B2-14, COH-B2-15, COH-B2-17 | minor | The admin's copies | 6164e7c3, 656a6c4b, 78b98677, c593f5bc, 6289e0f4, 02bd4371, 6d8bbaac, f97a9e2d, 7705e8ae, 4c412cd4, 6be73cf8, 6e793e6c, 0cc229a1, c49f7856, ec9b1c12, 1f2f38e5 (D-2339, D-2341, D-2348) |
| COH-B3-2 to COH-B3-6, COH-B3-9, COH-B3-11, COH-B3-12 | minor | The shopper's pages' copies | e560b204, 3e572b34, d4351908, 4b2a3046, be22163d, e0ae93ba, 8879ae48, 3349f7f9 (D-2340, D-2344) |
| COH-B4-3 to COH-B4-6, COH-B4-8, COH-B4-10 to COH-B4-12, COH-B4-14, COH-B4-17 | minor | The other layers' copies | 04f31654, d5a8ce92, 176fb967, be82c6c7, 3e0166ea, e0ae93ba, 5736e43b, e1828879 (D-2284, D-2287, D-2288, D-2300, D-2340, D-2342, D-2343) |
| COH-C-2, COH-C-3, COH-C-4, COH-C-6, COH-C-7, COH-C-8 | minor | The TypeScript's copies: moves, smoothstep, a dead action, conditions, fillers, `write()` | 18ca6539, 0e70578c, af06c0f7, ea7a67df, 94bd6b2f, c5f18cc9 (D-2354, D-2356 to D-2360) |
| COH-D-2 | minor | The editor's field names hard-coded | 34c61450 (D-2255) |
| COH-D-9, COH-D-10, COH-D-13 to COH-D-16 | minor | Stylesheet and template copies; COH-B3-7 folded into COH-D-15 | 8269513e, 74847437, 6373cfc7, fb606354, f101047e (D-2362, D-2363, D-2366 to D-2369) |
| COH-D-17 | minor | A dead rule and an undefined class | 34c61450 (D-2255), 7a06438f (D-2361) |
| COH-D-18, COH-D-19, COH-D-21 | minor | A single copy of `%cbuild-hidden`, a stale comment, the calm wait twice | 7a06438f (D-2361) |

Rejected and merged in this area: see [Rejected and merged](#rejected-and-merged).

## 2. Anti-patterns

What holds: SQL only in repositories and the installer; CRUD for products and orders; no `@`, `extract()` or globals; no `catch` that swallows (COH.md).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| COH-4 | should-fix | `WpGdRoom.php:34` asked the private `_wp_image_editor_choose()` under the shop's list, while the save used WordPress's two: a third-party editor first and no Imagick meant no cap and a fatal GD save. PERF-2 and UPD-9's editor-list half folded in | 7e2f5b7f (D-2291) |
| COH-2 | minor | `GraphicPrivacyHooks` held the export's and eraser's logic (reduced by the verifier; the file's exclusion keeps D-2105's reason) | 7039001b (D-2289) |
| COH-14 | minor | The purge read each graphic's order one by one | 7039001b (D-2289) |
| COH-D-12 | minor | AUDIT.md's "only these" exceptions stale: the core-tables SQL and five `!important` rules. ALL-H5-1 folded in | f2c0ce2a (D-2442), and the stylesheet half 7a06438f (D-2361) |
| ALL-H4-7 | minor | PHPStan banned only two of the post meta calls | fd863f09 (D-2439) |

## 3. Security

What holds: every REST write checks its nonce (`GraphicAnswers.php:53`); the token held to 32 hex; placement worked out by the server; `private, no-store` on the graphics' answers; no new SQL, no new dependency; `data/sRGB-v4.icc` pinned by SHA-256 (SEC.md).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| SEC-1 | should-fix | The plain form's `cbuild_graphic` nonce was one value for every guest (`GraphicView.php:97`), with no origin check | 520a6408, 30f6a0ca (D-2270) |
| SEC-4 | should-fix | The bytes kept were never checked (`GraphicUploads.php:103-109`), and the count and add weren't atomic | 7e2f5b7f, 2f8b2809 (D-2298) |
| DOCS-2 | should-fix | SECURITY.md's A01 for v1.9.0 named one route of four, and v1.7.0's said no route. SEC-5 folded in | 90fd3a43, 22bb8119 (D-2317) |
| DOCS-3 | should-fix | SECURITY.md's A09 said no log line was added; four were. SEC-5 folded in | 90fd3a43 (D-2317) |
| ALL-H-4 | should-fix | `release-dry-run.sh` ran the SBOM tools after the zip was built and before it was hashed | 2632167d (D-2321) |
| SEC-6 | minor | A draft or private kit took uploads and placements | d6ee02cc (D-2282) |
| ALL-H-3 | minor (should-fix as raised) | Gates 9 and 10 blind inside a block `run:` script | 54ac8f54 (D-2432) |
| ALL-H-6 | minor | Gates 5, 7 and 18 didn't read `templates/` | 597746d5 (D-2433) |
| ALL-H2-4 | minor (blocker as raised; dev-only, never in the zip) | `phone-proxy.mjs` passed its secret header for every LAN client | 7d9a6e68 (D-2326) |
| ALL-H3-1 | minor (should-fix as raised) | SECURITY.md said logs hold IDs only. The code change is rejected (D-080, D-1111 keep the message); the wording is fixed | c94b9496 |
| ALL-H3-2 | minor | SECURITY.md:108 said the owner key hashes WooCommerce's token | c1799f7d |

## 4. Privacy and data handling

What holds: the graphics are private posts with their files in a private folder answering 403 (WALKTHROUGH.md); export and erasure cover them; ordered graphics are kept on erasure (D-2103).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| SEC-3 | should-fix | A network's deletion of a user deleted the `cbuild_graphic` posts where the plugin isn't loaded, leaving the files (core `ms.php:183-186`). COH-1 (a blocker as raised; the verifier found the files unserved and removed on uninstall) and UPD-5 folded in | b2ded4d1, 203d4173, 8f263ab6, 8c82ad2b (D-2272) |
| COH-B5-7 | should-fix | The graphic's save didn't delete the editor's stray file (`WpGraphicImages.php:116`, `:144-146`) | 7e2f5b7f (D-2299) |
| DOCS-7 | should-fix | PRIVACY.md didn't say a visitor's first upload starts WooCommerce's session and its cookie | 58e7dd62 (D-2314) |
| NEW-1 | should-fix | The policy text hard-coded 7 and 90 days (`PrivacyHooks.php:194`). COH-B4-2 folded in | 76ad901c (D-2278) |
| SEC-7 | minor | PRIVACY.md's row left out `post_author` and `post_parent`; a docblock named the wrong capability | 58e7dd62, 89c81c97 (D-2314) |
| UPD-11 | minor | PRIVACY.md had no row for the purge job | c4ef821b (D-2444) |
| DOCS-9 | minor | PRIVACY.md behind the code in five places. ALL-H3-3 folded in | 1d6a51c4, 8b4226e3, c1799f7d (D-2445) |
| Walkthrough D-20 | minor | A graphic's record deleted by another path left its file | b2ded4d1 (D-2272) |
| ALL-H3-4 | minor | PRIVACY.md:5 "loads nothing from another host" against :47 | c1799f7d |
| ALL-A-3 | minor | A saved build's UUID logged on a failed delete, with no PRIVACY.md row | 21a729fb: PRIVACY.md's log row names the refused delete |
| ALL-A-5 | minor, latent | An ordered graphic is kept until the order completes; a cancelled, failed or refunded order never does | Owner call, recorded for M20's A3: f7cec042 (D-2448) |
| ALL-A-6 | minor | Uninstall's docblocks omit the graphics | 6fdceb39 (D-2375) |
| ALL-D-2 | minor | The export names a file that is missing | d199d6ba (D-2381) |
| ALL-D-5 | minor | Stale docblocks: "the plugin's only personal data", "four tests" | 21a729fb |

## 5. Accessibility

What holds: target sizes; the rights line read with the file field; focus clear of the sticky stage (D-2239); focus after Remove (D-2226); buttons for drag and pinch; guides told apart by line style (UX.md).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| UX-1 | should-fix | A11Y.md had nothing for 1.9.0. DOCS-4 folded in | 4c15bd37 (D-2446) |
| UX-2 | should-fix | The editor's keys took Alt, Ctrl and Meta from the browser (`graphic-actions.ts:71-77`) | 588c6f17, 4a50239f (D-2252) |
| UX-5 | should-fix | The plain form came back with no fragment, focus or "Error:" in the title | 1bc4a586 (D-2257) |
| UX-6 | should-fix | Two sets of "Move up/down/left/right" on one page. Walkthrough D-17 folded in | 34c61450 (D-2256) |
| Walkthrough D-4 | should-fix | A turned graphic widened the page on a phone (WCAG 1.4.10) | 34c61450 (D-2251) |
| Walkthrough D-5 | should-fix | On a phone the art and its controls were never on screen together | 34c61450 (D-2251) |
| ALL-G-1 | should-fix | At 400 % zoom the sticky stage and bar left under 51 px for the panel (1.4.10, 2.4.11) | a99220c4, e80d9e6a (D-2410) |
| ALL-G-2 | should-fix | `--cbuild-accent` unguarded: about 1.3:1 on the demo's dark palette (1.4.3, 1.4.11) | 29a8c31a, 05a04d72 (D-2411, D-2427); the regression they brought ed0e1899 (D-2429) |
| ALL-G-3 | should-fix | The refusal and low-resolution words in `--cbuild-wrong`, 3.3 to 3.7:1 on dark | 0ae822af, 800732fd (D-2412, D-2428) |
| ALL-G-4 | should-fix | The guides vanished over dark art | 0ae822af (D-2413) |
| ALL-G-5 | should-fix | My builds' compare headers light on white on classic dark themes (D-162's defect) | 8c015b23 (D-2414) |
| ALL-F2-2 | should-fix | A fixed set's row moved to an end dropped focus to the body (2.4.3) | 85165cf7, 1bc23cb8 (D-2416) |
| COH-D-5 | should-fix | The pressed filter's forced-colours border outweighed | 97866752 (D-2355) |
| COH-D-6 | should-fix | The focus ring's 1 px inset and literal 6 px against `--cbuild-focus-ring` | 1aa54b28 (D-2352); its WebKit case f36f2899 (D-2453) |
| COH-D-8 | should-fix | `:root` scroll padding can't read `.cbuild` values (2.4.11 without the script) | 97866752 (D-2355) |
| UX-11 | minor | The picture's description ignored the shopper's graphic | b9532b1f (D-2265) |
| UX-12 | minor | The hint named only keys on a phone. Walkthrough D-5's hint folded in | fc988f4f (D-2266) |
| UX-15 | minor | No refused-upload case under axe | 1bc4a586, 2d8ea0f3 (D-2257) |
| ALL-F2-3 | minor | The kept-apart refusal tied to no field | 356d37d9 (D-2423) |
| ALL-G-6 | minor | The rating star vanished in forced colours | 79981a14 (D-2417) |
| ALL-G-7 | minor | The busy amount at 0.6 opacity, about 2.4:1 | e36e5555 (D-2418) |
| ALL-G-8 | minor | A focused heading boxed against `_frame.scss`'s word | 5786a916, e80d9e6a (D-2419) |
| ALL-H5-3 | minor | The 44 px sweep never opened the editor; its file field was 21 px | 8055bb37 |
| ALL-B-1 | minor (plausible) | Every no-script Rules switch labelled "Check this rule" | 0a8d9682 (D-2393) |
| ALL-B-4 | minor | No-script Part specs fields never said the refusal | 67bf90fd, 2f923ec8, ff088175, f098a6dd (D-2398, D-2363) |
| ALL-B-5 | minor | "Mixed pack" names a disclosure and a checkbox | b8367b4c (D-2395) |
| COH-D-23 | minor | `aria-invalid` styled on the Build tab alone | fb901c09 (D-2365) |

## 6. Internationalisation

What holds: 1,458 of 1,458 French strings translated, none fuzzy (UX.md); counts through `_n()`; dates through `ExportTime` (D-2231).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| COH-D-3 | should-fix | `_graphic.scss:61`, `:67` against D-203: the editor drew the art mirrored in RTL | 34c61450 (D-2251) |
| ALL-E2 | should-fix | `WooPartLooks.php:191` skipped `woocommerce_attribute_label`, which WPML and Polylang use | d67b94d6, 35e108a5 (D-2392) |
| UX-8 | minor | « graphique » and « image » for one thing. Walkthrough D-18 folded in | 34029740 (D-2263) |
| UX-9 | minor | Megapixels with no decimal | 8299fca8 (D-2293) |
| UX-10 | minor | `FaceSentence.php:43` wrote `PixelCap::MOST` into the string | 8299fca8 (D-2293) |
| ALL-F2-4 | minor | The move announcement through `String()` | 49a6463a (D-2424) |
| ALL-G-10 | minor | Physical properties in the width guide | e41cdfe3 (D-2421) |
| ALL-H-2 | minor (should-fix as raised) | Gates 14 and 15 skipped every `index.ts` | e7651e81 (D-2431) |
| ALL-H2-2 | minor (should-fix as raised) | The `.po` merge driver lost the header beside obsolete entries | 0da4f107 (D-2319) |
| ALL-H2-6 | minor | The strict check never compared the scripts' JSON | 0e8913e7 (D-2328) |
| ALL-B-3 | minor | `%d` for limits over 999 | 116fcb0a (D-2394) |
| COH-D-26 | minor | `admin-spec-tables.css:7`'s physical margin | 52b4e490 (D-2353) |

## 7. SEO

What holds: `SeoHooks`, `BuildLink`, `lighthouserc` and `lhci` unchanged since v1.8.0; `cbuild_graphic` not public, not queryable and kept out of search (`GraphicHooks.php:63-84`); `ShareTags` is `ShareHooks`' tags moved (UX.md). Every second-pass area that touched the dimension scored it 10 or n/a. No finding.

## 8. Performance

What holds: the builder's script 13,961 B of 15,360 B; the styles 8,974 B of 10,240 B; the editor's chunk 1,841 B of 5,120 B; three.js with AR 174,396 B of 204,800 B; Spec tables with the kit, 136,532 B of 174,080 B, for the admin (PERF.md, `node tools/budget.mjs` at 51275e5b).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| PERF-1 | should-fix | `WpGdRoom.php:45-49` assumed the image limit applies where `memory_limit` can't change: a pinned 128M host got a cap for 256M | f6a0fb69 (D-2290) |
| PERF-4 | should-fix | No benchmark or query cap with a placed graphic | 0a4344df (D-2302) |
| DOCS-5 | should-fix | BENCHMARK.md had no v1.9.0 and no line for the editor's chunk. PERF-6 folded in | bbc9284e, 4c15bd37 (D-2446) |
| ALL-A2-2 | should-fix (borderline) | The export read each row's layer file unprimed, about 4,000 queries at 2,000 parts; the benchmark's 20 images hid it | 9121d598 (D-2374) |
| PERF-3 | rejected by the verifier (D-2162), built on Zach's call | The placed graphic shown from the full-size print file everywhere | 7e2f5b7f, cde6a4f3 (D-2297) |
| PERF-5 | minor | GD's memory room worked out on every deck step | adc26d66, af66d235 (D-2292) |
| PERF-7, PERF-8 | minor | The upload benchmark's peak without `true`; no rotated P3 photo | a48d2331 (D-2303, D-2305) |
| PERF-9 | minor | `readfile()` with open buffers | c339e4f1 (D-2301) |
| PERF-10 | minor | No purge benchmark | 0a4344df (D-2304) |
| ALL-H3-5 | minor (should-fix as raised) | BENCHMARK.md promised one query a product per import write; the test asserts time only | 0fb94219 |
| ALL-H5-2 | minor | BENCHMARK.md's LCP rows and the 3D-first run | 2c14ee59 |
| ALL-A2-3 | minor | `slotsOf` per part each index batch | 50d5566c, through D-1774's one read of the slots |
| ALL-A2-7 | minor | The export promised streaming and built one string | b76680b3: the docblock says the sheet is one string, as the finding allowed |
| ALL-A4-2 | minor | The sold-out fold uncapped | 21f76f33, D-264's cap held again |
| ALL-E4 | minor | `warm()` read each parent unprimed | cf85ba58 |
| ALL-E5 | minor | `WooPartNames` primed posts, not meta | b76680b3: the docblock says a query a part, as the finding allowed |

## 9. Testing

What holds: `--with-uncovered` on (`tools/infection.sh:17`, `:20`; D-2140, D-2141); Vitest 93 files and 1,696 tests at 51275e5b, shuffled; the browser map names every builder module (JS-TEST.md).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| TEST-1 | should-fix | Gate 32 matched only `->markTest…`; every PHP skip is `self::` | 260d567a (D-2310) |
| TEST-2 | should-fix | AUDIT.md:308 said the browser suites fail on the plugin's own errors; nothing made them | b7bd02bf, 8be9435f (D-2260) |
| TEST-3 | should-fix | Module A's rate-limit tests counted on the real clock's minute | 6435cd9b, e9a86d0f (#271) |
| ALL-H4-1 | should-fix | `infection.json5:284-286` left out all of `Hooks/`, though `CardHooks` and `InstallHooks` hold logic | ba6683be (D-2324) |
| TEST-4 | minor | Two StrykerJS disables marked killable boundaries | dad7f75e (D-2262) |
| ALL-H2-5 | minor | The dead-code cache's selftest swallowed PHPStan's exit | a98db207 (D-2327) |
| ALL-H2-9 | minor | `PreviousMethodsRule` passed everything on a missing fixture | 09d1e3c0 (D-2430) |
| ALL-H4-2 | minor | An Infection ignore that matched nothing | cdc7d582 (D-2436) |
| ALL-H4-3 | minor | The integration base cleared one queue group | 72e0bd73 (D-2437) |
| ALL-H4-4 | minor | `builderReady()` read jQuery as "scripts run" | a699aaf9 |
| ALL-H4-5 | minor | `holdAnswers()` held nothing under plain permalinks | 2977a3be |
| ALL-H4-8 | minor | Duplicate shims, and shims unheld by a test | e7a86b82 (D-2440) |
| ALL-A-4 | minor | The column drop's throw untested | 27b43804 |
| ALL-C-3 | minor | `builder.php` declared only `$root` | 4b1542a8 (D-2397) |
| ALL-C-4 | minor | `FindingMessages`' shape lacked `short` | b97b1204 (D-2397) |

## 10. Upgrades and compatibility

What holds: the API snapshot only adds against v1.8.0; the seven previous schemas byte-equal to v1.8.0's; schema version 11, no migration in 1.9.0; nothing of PHP 8 syntax below the floor in what `uninstall.php` loads (UPD.md, DOCS.md).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| UPD-1 | should-fix | Deactivation cancelled the purge and nothing but an upload queued it again: a full site deadlocked. SEC-2 folded in | e1a1ebd5, 30f6a0ca (D-2274) |
| DOCS-1 | should-fix | `api-surface.php` didn't read the graphics' codes, privacy tools or check codes; `cbuild_graphic_said` missing from HOOKS.md | 114c31d8 (D-2316) |
| ALL-A2-1 | should-fix | The specs export wrote 1.8.0's leftover pack on a size, which the import then refuses | 1226ac43, 9afdcb88 (D-2373) |
| ALL-H-1 | should-fix | The update harness ran and counted only the main queue group | b48efa74, fb6ee0d0 (D-2322) |
| ALL-H-5 | should-fix | Nothing checked the changelog was assembled before a tag | fcf23fd0 (D-2320) |
| UPD-7 | minor | RollbackTest named 1.7.0 and sent no 1.9.0 switch | 8ab63a3a (D-2281) |
| UPD-8 | minor | A rollback then an uninstall left `cbuild_graphic` posts | a23fd938, f2996afd (D-2280) |
| JS-4 | minor | `check.php:72-73`'s note named 1.9.0. DOCS-12, COH-D-11 (widened), ALL-C-2 and COH-B2-13 folded in | 8b93d4a9 (D-2311); the widened part 72d5023d, 939cd57d, db7218e2 (D-2311) |
| JS-5 | minor | HOOKS.md's placement answer left out `styles` | 20b07905 (D-2312) |
| DOCS-8 | minor | `own_graphic` missing from HOOKS.md's and PRIVACY.md's lists | 2d7dd966 (D-2313) |
| DOCS-13 | minor | How often, who and how far `cbuild_graphic_limits` reaches. ALL-H5-4 folded in | 78e584e2, f862dc36 |
| ALL-A2-5 | minor | HOOKS.md left out four import codes | 4f22dadc (D-2441) |
| ALL-H2-8 | minor (should-fix as raised) | The canary ranked a release candidate above its release | 02db7db1 (D-2325) |
| ALL-H3-6 | minor | HOOKS.md: `cbuild_unavailable` once an hour a kit, not a failure class | 3210e874 |
| ALL-H3-7 | minor | HOOKS.md's motion table left out `cbuild-outline` | 244d90e0 (D-2434) |
| ALL-H3-8 | minor | The removals' fragment left out members 1.8.0 kept | 15072317 (D-2435) |
| ALL-H3-9 | minor | STANDARDS.md and SECURITY.md: gate numbers, four upkeep jobs, reduced motion, tablets | 2a06ed4d, c1799f7d |
| ALL-H4-6 | minor | `TemplateTypes` skipped a variable whose `@var` was dropped | 0a6699db (D-2438) |
| ALL-A-2, ALL-A2-6, ALL-A2-8, ALL-A3-4, ALL-A4-3 to ALL-A4-5 | minor | Docblocks and ports that say other than the code | 21a729fb |

## 11. Resilience and error handling

What holds: every `catch` in `src/` logs or sits at a boundary that logs; a failing migration shows in Site Health (`SiteHealth.php:222-223`, 1.8.0's UPD-2).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| UPD-2 | should-fix | Site Health counted failed jobs in one group; the purge logged nothing | c8902023 (D-2276) |
| UPD-4 | should-fix | `GraphicFolder.php:108-113` ignored `wp_delete_file()`'s result and the record went anyway | 8e243eb2 (D-2271) |
| UPD-6 | should-fix | A site-side failure refused as the shopper's unreadable image (422) | 63cc776b (D-2277) |
| JS-2 | should-fix | `graphic-actions.ts:20` kept a rejected chunk import for good | 588c6f17, 4a50239f (D-2252) |
| ALL-F2-1 | should-fix | A kept filter with no value threw, and the Catalogue check stayed blank | 483d9c31 (D-2415) |
| ALL-H2-1 | should-fix (blocker as raised) | `merge-decisions.php` dropped a side's entries where it changed text above them. No merge on `m19-module-a` lost one (coordinator, 8 Dec) | 99fff12c (D-2318) |
| ALL-H2-3 | should-fix | The variants' database containers shared names across lanes | fb429410, 5f914c4e (D-2323) |
| ALL-A3-3 | should-fix | A 0 in a grip sheet's size threw, stopping the reindex batch | 3e0ebb0d (D-2372) |
| ALL-C-1 | should-fix | The plain form ignored a deck that takes no graphic: the file kept and counted, nothing placed, nothing said | 1fcbc39e, ff088175 (D-2391) |
| ALL-E3 | should-fix | A variation set to Any offered, then refused at Add to cart | 1ec62b85, 5e523d23, da800926, 9afdcb88 (D-2377) |
| UPD-3 | minor (should-fix as raised) | Unreadable records never deleted and still counted | 6f9dd934 (D-2273) |
| UPD-10 | minor | Site Health's Info left out the graphics' settings | 8b5e89d4, f2996afd (D-2279) |
| ALL-F-1 | minor (should-fix as raised) | The import's progress reloaded onto an error page | 12e35d2a, 52d0f2a7 (D-2422, D-2426), in part: a login page answering 200 is still not caught |
| ALL-F2-5 | minor | An empty `catch` around `mountOne()` | 10ed2413 (D-2425) |
| ALL-G-9 | minor | Without `::details-content` the filters were unreachable | 20870410 (D-2420) |
| ALL-H2-7 | minor | The locks under `${TMPDIR}` | 27559ab5 (D-2329) |
| ALL-A-1 | minor (should-fix as raised; latent, fails toward keeping data) | Uninstall's loop had no progress check | 6fdceb39 (D-2375) |
| ALL-D-1 | minor | The export ignored a failed zip | d199d6ba (D-2381) |
| ALL-D-4 | minor | An order email's picture breaks after 30 days | Recorded, as the finding allowed: 2c8ff8f6 (D-2379) |
| ALL-E1 | minor (plausible) | A chart WordPress refuses to save threw and lost the rows | 2a91e2bb (D-2378) |

## 12. UX and content

What holds: every refusal in the walkthrough said what to do (WALKTHROUGH.md); P6 holds (`ArtDrawn.php`); #269's 3D-only view held through every step.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| UX-3 | should-fix | A refused placement or Remove said nothing and the drawn move stayed. JS-1 folded in | 8d2e6e73, 4a50239f (D-2253) |
| UX-4 | should-fix | No busy state on upload, and a second press sent again | 8d2e6e73 (D-2254) |
| UX-7 | should-fix | Nothing said a build with a graphic can't be ordered yet, until Add to cart. Walkthrough D-7 and D-12 folded in | 489a0195 (D-2258) |
| DOCS-6 | should-fix | The readme's 1.9.0 changelog had two lines | c04233bd |
| Walkthrough D-1 | should-fix | On a deck with no layer image, the 2D picture kept the stock photo | 36f3c6b6 (D-2250) |
| Walkthrough D-10 | should-fix | Integer settings dropped their unit, and the help lacked the range. D-11's range folded in | 5d5453ae, 309375a5 (D-2259) |
| ALL-A3-1 | should-fix | A sold-out part could pass as "For less" for a sold-out pick | a87f9780 (D-2370) |
| ALL-A3-2 | should-fix | Risers and bundled bearings judged by slot order | b8d2f3c4, 9afdcb88 (D-2371) |
| ALL-B-2 | should-fix | The refused settings notice named four things of many | fb88df7a (D-2390) |
| UX-13 | minor | "Try again tomorrow" when the site is full. Walkthrough D-14 folded in | 5f170c85 (D-2264) |
| UX-14 | minor | The Off refusal had no next step | 5f170c85 (D-2264) |
| DOCS-10, DOCS-11 | minor | The readme's uninstall list and SETTINGS.md's words | 0e8e9565 |
| Walkthrough D-6, D-16 | minor | A deck that takes no graphic dropped it unsaid; cards didn't say which take one | 2f1880a9, f79eea12 (D-2267) |
| Walkthrough D-8, D-9 | minor | My builds didn't mark a graphic; the "no longer keeps" line sat out of view | 702a2aec, f79eea12 (D-2268) |
| Walkthrough D-13, D-15 | minor | The upload form stated no limits; text bled beside the stage on Kadence | fc988f4f (D-2266) |
| Walkthrough D-19 | minor | Steps already filled read "to come" after going back | b2451b69 (D-2269) |
| ALL-H-7 | minor | Four stale texts. The root SECURITY.md:24 half is rejected | 81070130 |
| ALL-H4-9 | minor | The bug form named Site Health's section wrongly | ad23dd65 |
| ALL-H4-10 | minor | ROADMAP.md and SPEC.md on Module A | 5d93b2e9 |
| ALL-H5-5 | minor | AUDIT.md and SPEC.md's motion times against `motion.ts` | Owner call: 6414a15a (D-329) |
| ALL-A2-4 | minor | A chart name matched case-sensitively | 7cb5e43f (D-2376) |
| ALL-A4-1 | minor | Fill stops at four deck lengths; art wider than about 4:1 leaves the ends bare | Fill capped at the print file's widest and the limit recorded, as the finding allowed: bccce209 (D-2380) |
| ALL-B-7 | minor | "Four cards"; there are five | fb060f78 (D-2396) |

## Found while the fixes landed

Problems that came up while the groups landed, after the audit's freeze. None reached a release; the demo was not touched.

| Item | Found | Outcome |
| --- | --- | --- |
| D-2429, the primary button white on white | V's accent guard (D-2411, D-2427) read `currentcolor` on the button, whose own words are the base colour, so Next and Add to cart were white on white on Twenty Twenty-Five's light scheme and near black on near black on its dark one, 1:1. R2's visual run caught it; the other suites missed it because axe put the 1:1 in `incomplete` as `equalRatio`, and the helper failed on violations alone | Fixed in ed0e1899: the builder's own accent is `--cbuild-accent-own`, a theme's `--cbuild-accent` comes first, and the primary button works its accent out from its own words. `support/axe.ts` now fails on `equalRatio`. A first fix through the fills' rule broke Storefront (1.16:1) and was turned down. The new custom property is public and dated 1.9.0 in HOOKS.md; see dimension 10's score |
| D-2364, the 3D view falling to 2D | Zach's report from the demo: a loader that answers before it returns made the assembly read its texture too early, and the view stopped at the grip step | Fixed in 94b7abe5, with a stage test that answers at once and a browser journey through every step to the grip |
| D-2451, a slow deck step | CI's benchmark at 2,000 parts failed twice: the deck step took 203 ms against 200. D-2267's card marks (2f1880a9) asked the kit again for each of 24 cards, all from cache, so no query cap caught it | Fixed in ebdd68cb: the kit is asked once and the decks read in one batch. `GraphicMarksTest` counts the queries for 12 and 24 cards rather than timing them. The query cap of 46 stays |
| D-2452, the cart picture | The visual "cart" moment failed by 202 pixels after V: Add to cart's words 1 px higher. Bisected to D-2418's muted busy amount, a repaint of the sticky bar at a fractional place, not a layout change | The shot was remade (7f9954be), the cause recorded. Putting the opacity back would take the amount under 4.5:1 again |
| D-2453, the WebKit focus-ring case | CI's webkit-phone run: the chosen card's focus-ring case (COH-D-6) got no ring, because WebKit gives a radio no `:focus-visible` from `focus()` or Tab | Fixed in f36f2899: Chromium and Firefox reach the radio by the keyboard; WebKit applies the stylesheet's own rule, found through CSSOM, and reads the ring back. The stylesheet was not at fault |
| D-2454, the Product data box (#282) | CI's webkit-phone run: a click that landed while the page moved closed Product data, WordPress kept it closed for the user, and the rest of the shard's Build tab cases failed | Fixed in 678d45a8: each product-editor spec resets the saved closed boxes, and the Build tab helper opens Product data before it clicks. #282 stays open until the merge to `main` |
| D-2399 and D-2400, WordPress 7.2 | WordPress 7.2 came out on 8 December, and Plugin Check failed every head on "Tested up to 7.1 < 7.2". On 7.2 three integration tests failed: `wp_get_admin_notice()` now writes its attributes in another order | The newest leg runs 7.2 and readme.txt says so (fc1881d0, 4743d7b2), with every core function the spec relies on read again in 7.2's source (D-2399). The three tests read the attributes rather than matching 7.1's text (bf1573ff, D-2400); no plugin code changed |
| #283 | Lanes moved to 7.2 started on a database WordPress hadn't upgraded, so every admin page asked for a database update while D-548's start check passed; a restart on 7.2 ran out of memory | Open, for M20. CI builds fresh sites and is not affected |
| #284 | `GraphicPurgeBenchmarkTest:70` counted graphic files an integration run left in the tests site | Open, for M20. CI's benchmark job starts on a fresh site |
| #285 | The site-tools self-test's upload failure case failed once inside `composer gates` and passed alone | Open, for M20 |
| #286 | `build-tab.spec.ts:358` fails in macOS WebKit alone: focus doesn't come back to Choose after the media modal's Escape. It passes in CI's Linux WebKit, with or without R2c | Open, for M20: open the modal from the keyboard in the case, or record macOS WebKit out of scope for it |

## Rejected and merged

Rejected on the code by the verifiers, and not counted:

- **COH-5 and UPD-12**, the 1.9.0 removals not made aliases: D-2110 lets the notes move again.
- **COH-7**, `TakesGraphic` beside `PartSettings`: D-2111 names the one reader.
- **UPD-9's private-function half**: D-2238 records it. Its editor-list half is in COH-4.
- **PERF-3**: the verifier held D-2162 rules out a second copy. Zach chose the display copy on 8 December, and D-2297 supersedes that point of D-2162.
- **Walkthrough D-2** (D-2152: Fit inside the cut line's box, Reset is Fit unturned), **D-3** (D-2153: Fill crosses all four edges and says so) and **D-11** (D-571: DataForm clamps on commit; the missing range is D-10's).
- **COH-A4** (per-key back-compatibility, D-409, D-650, D-909), **COH-A18** (separate helpers; `rateFrom` leaves in 1.10.0), **COH-A19** (no one-sided change).
- **COH-B5-1** (D-1823, D-1774), **COH-B5-2** (D-1824), **COH-B5-3** (D-289), **COH-B5-4** (D-2141), **COH-B5-11** (per-class test defaults).
- **COH-C-5** (the layer key is the published contract, D-195, D-2162), **COH-D-20**, **COH-D-24** and **COH-D-25**.
- **COH-B-12** (D-1631), **COH-B3-10** (D-278, public), **COH-B3-13**, **COH-B4-7** (`Sender` holds it), **COH-B4-13** (two whole strings are required), **COH-B4-15** (public class names).
- **ALL-E6**: D-2012, logged once per hour-long keep.
- In part: ALL-H3-1's code change (D-080, D-1111 keep the message), ALL-G-10's rail half (centring is direction-neutral), ALL-H-7's root SECURITY.md:24 half.

Re-graded by the verifiers: COH-1 (blocker to should-fix, as SEC-3), ALL-H2-1 (blocker to should-fix), ALL-H2-4 (blocker to minor, dev-only); UPD-3, COH-2, COH-A1, ALL-A-1, ALL-F-1, ALL-H-2, ALL-H-3, ALL-H2-2, ALL-H2-8, ALL-H3-1 and ALL-H3-5 (should-fix to minor).

Folded into the finding kept: UPD-5 and COH-1 into SEC-3; SEC-2 into UPD-1; PERF-2 into COH-4; SEC-5 into DOCS-2 and DOCS-3; PERF-6 into DOCS-5; JS-1 into UX-3; DOCS-4 into UX-1; walkthrough D-17 into UX-6; walkthrough D-7 and D-12 into UX-7; walkthrough D-18 into UX-8; DOCS-12 into JS-4; walkthrough D-14 into UX-13; JS-3 into COH-C-1; COH-D-11 into JS-4; COH-B-1 into COH-B2-1; COH-B2-2 into COH-B-3; COH-B2-13 into JS-4; COH-B3-7 into COH-D-15; COH-B3-8 into COH-D-2; COH-B4-2 into NEW-1; COH-B4-16 into COH-B-9; ALL-H3-3 into DOCS-9; ALL-H5-1 into COH-D-12; ALL-H5-4 into DOCS-13; ALL-B-6 and ALL-D-3 into COH-B-3; ALL-C-2 into JS-4. In part: UPD-9's editor-list half into COH-4; walkthrough D-5's hint into UX-12; D-11's range into walkthrough D-10. VERIFIED-A kept SEC-5 and PERF-6 apart; VERIFIED-B folded them, and they are counted once here.

## Counts

| Outcome | Should-fix | Minor | Total |
| --- | --- | --- | --- |
| Fixed on `m19-module-a` (8aefa2b6), or recorded as the finding allowed (ALL-A4-1, ALL-D-4) | 72 | 196 | 268 |
| Fixed in part, the rest open for M20 (ALL-F-1) | 0 | 1 | 1 |
| Recorded by Zach's call, code unchanged (COH-B5-5; ALL-A-5 for M20) | 0 | 2 | 2 |
| **Verified findings** | **72** | **199** | **271** |
| Rejected (whole) | | | 25 |
| Folded into another | | | 29 |
| Built on Zach's call over its rejection (PERF-3) | | | 1 |

Blockers verified: 0. Raised as blockers and re-graded: COH-1, ALL-H2-1, ALL-H2-4.

## 1.8.0's open items

| Item | 1.9.0 | Evidence |
| --- | --- | --- |
| TEST-1: every class sorted and `--with-uncovered` on | Closed | `tools/infection.sh:17`, `:20`; D-2140, D-2141; held in JS-TEST.md, UPD.md and DOCS.md |
| The 1.9.0 removals | Held to 1.10.0 | D-2110 re-dates each; COH-5 and UPD-12 rejected on it; ALL-H3-8 adds the members 1.8.0 kept (D-2435) |
| The signed manifest | Open | `docs/SECURITY.md:246`, "still unsigned (D-1831)". Zach |
| The screen reader passes | Open, now 1.9.0's too | `docs/A11Y.md:338`: 1.0.0's, 1.7.0's, 1.8.0's and 1.9.0's owed. Zach |

## Owner calls

Answered by Zach on 8 December, each recorded:

| Call | Answer | Where |
| --- | --- | --- |
| ALL-H5-5: AUDIT.md:320, :324 and SPEC.md:501 gave "150 to 250 ms" and "nothing moves under reduced motion", against `motion.ts` since M11 | The documents follow the code | 6414a15a (D-329) |
| ALL-A-5: an ordered graphic is kept until the order completes, and a cancelled, failed or refunded order never does | For M20's A3, such an order's graphic is deleted on the unordered clock, counted from its status change | f7cec042 (D-2448) |
| COH-B5-5: `PartPhoto` reads the raw thumbnail meta, not the filtered `get_image_id()`, which would load each product and break `PartPhotoTest`'s budget of 4 queries for 5 parts (D-2060) | Keep the raw read; the docblock says a filter on the image ID is not honoured there | 95dde2fe (D-2338) |
| #275: the update's upload self-test can fail under load | A separate wait for the failed page's picture, apart from `CBUILD_UPLOAD_TIMEOUT`, is fine | 8761fe23 (D-2447) |

Given earlier and passed to every fix group (FIX-BRIEF.md):

- **The WebP display copy (PERF-3)** is approved: D-2297, superseding D-2162's point.
- **Print files stay sRGB** (D-2237); CMYK only with the printer's ICC profile, and A3's profileless CMYK goes in M20.
- **Ordered graphics are kept on erasure** (D-2103).

Recorded for Zach to see, from P, landed: ALL-A4-1, Fill stops at four deck lengths because the cap bounds the print file (D-2380), and ALL-D-4, an order email's picture shows only its alt text after 30 days while the order page redraws it (D-2379). Each stands unless he says otherwise.

## Process notes

**`git stash`.** Every brief forbids it in any form, in bold. Agents reached for it anyway:

- the review-fixes agent: `git stash list` twice and a bare `git stash`, blocked;
- group D: three times, each blocked or read-only;
- group R2: `git stash list` and a second command, both blocked by the classifier;
- group Q: `git stash list`, blocked;
- group S2: one `git stash list`, and once a bare `git stash`, which ran. S2 popped it at once and the tree was restored, by its account. It is the only one that wasn't blocked. S2 was told plainly not to again.

Nothing changed in any tree from the blocked or read-only ones. The coordinator also slipped once: an `ln -sf` put a stray `vendor/vendor` link in two old checkouts (`csb-u`, `csb-v`), removed minutes later, with no tracked file changed (MORNING.md).

**Stale lane sites.** Twice a group's sites, left up after it landed, blocked the next group on the lane. F left lane 3's sites up in `csb-r`, and R1's start failed on "port is already allocated"; the coordinator stopped them through `csb-r`'s lane script. S1's containers in `csb-g` held lane 1, and R2 freed it with a bare `docker stop`, not `lane.sh`.

**The lock move (D-2329).** ALL-H2-7 found the lane and `/verify` locks under `${TMPDIR}`, which differs between shells, so two runs could miss each other. D's fix puts them in `/tmp` whatever `TMPDIR` says. D landed it only when no lane run was in flight, and R2 and F merged it before their next run. A side effect: after the move, F's stale sites held no lock in `/tmp`, so `lane.sh` didn't flag them.

**Flaky tests, each with an issue the same day:**

- #272, `FitEngineBenchmarkTest` on time under load (81 ms against 40);
- #273, the 3D "a part changed swaps that part's group alone" under parallel load;
- #276, AR's Quick Look banner (`ar.spec.ts:407`, chromium-phone);
- #277, reduced motion's fade (`builder.spec.ts:5750`);
- #278, the motion timing on a slowed CPU (`builder.spec.ts:6029`);
- #279, the shelf's width search (`shelf.spec.ts:116`);
- #280, `GraphicEditorTest` run alone (a fixture-order bug, not a flake: the fixture's deck has no size);
- #281, the phone self-test's proxy on a fixed port when two checkouts run it at once;
- #282, a mis-landed click that closed Product data for the rest of a shard, fixed (D-2454);
- #284, the purge benchmark counting files an integration run left;
- #285, the site-tools self-test's upload failure case once inside `composer gates`;
- #286, a media modal case that fails in macOS WebKit alone.

Issue #275 was fixed on Zach's word (D-2447). Issues #271 and #282 are fixed (6435cd9b, e9a86d0f; 678d45a8) and stay open until the merge to `main`. #268, a pick painted in 104 ms once on a slowed CPU, was to be fixed before the tag when a lane freed; no commit has taken it.

**WordPress 7.2 was released mid-landing** (8 December). Plugin Check then failed every head on "Tested up to 7.1 < 7.2". By D-145 the newest leg moved to 7.2 on `m19-rel-wp72` after Q landed (fc1881d0, merge 88adedb8, D-2399), the oldest leg staying 7.0 with WooCommerce 11.2.0 and WooCommerce 11.3.1 staying the newest; CLAUDE.md's pin line followed (4743d7b2). 7.2 broke three integration tests on the order of an admin notice's attributes, fixed in the tests (bf1573ff, D-2400). Lanes moved to 7.2 came up on a database WordPress hadn't upgraded (#283), which cost one focused run 59 invalid failures before the sites were upgraded by hand. CI at 0de7d050 was red on Plugin Check for this, and on webkit-phone from an apt mirror (infrastructure); CI at 3a567501 was all green.

**The decisions' merge driver doubled moved entries.** On P's landing it kept two identical copies of D-2426 to D-2428, which P's side had moved, and on R2c's one of D-2452. The coordinator removed the identical copies each time. No entry was lost. Worth an M20 pipeline item beside D-2318's fix.

**A commit message overstated a fix.** 12e35d2a said ALL-F-1's login page was caught; it isn't. V recorded what the fix covers in D-2426, and the code and test were right.

## Open after the tag

| Item | Status | Owner | When |
| --- | --- | --- | --- |
| The screen reader passes | 1.7.0's, 1.8.0's and 1.9.0's owed, with 1.0.0's (`docs/A11Y.md:336-338`) | Zach | Open |
| The signed manifest | Waits for Zach's key (D-1831) | Zach | Open |
| ALL-F-1's rest | A login page answering 200 still reloads the import's screen onto it (D-2426) | M20 | 1.10.0 |
| ALL-A-5 | The unordered clock from an order's end state, recorded (D-2448) | M20, A3 | 1.10.0 |
| #274 | REST routes pile up on WordPress's one shared REST server across the integration suite, about 1.5 GB at peak | M20 | 1.10.0 |
| COH-B5-5 | `PartPhoto` reads the raw thumbnail meta, kept by Zach's call (D-2338) | Zach | Closed by his call unless he reopens it |
| #268, #271 to #273, #276 to #286 | Open flakes, two order-dependent tests (#280, #284), the lanes' start on a new WordPress (#283) and the macOS WebKit case (#286); #271 and #282 are fixed and close on the merge to `main` | M20 | 1.10.0 |
| `--cbuild-accent` no longer set by the builder | From 1.9.0 a theme rule that reads it with no fallback gets nothing (D-2429). HOOKS.md says so, and the changelog lists it under Changed with the fallback (60f2630c) | Done | Before the tag |
| The 1.10.0 removals | D-1838's list as D-2110 and D-2435 move it | M20 | 1.10.0 |
| A3 and the M20 items | A3 (proof, rights, approval and the print file) on the defaults, without the profileless CMYK; the shop defaults for the kit switches and the uploads' free-space check, both approved 7 December; the pipeline items in M20's plan | M20 | 1.10.0 |

## For Zach

1. **Scores after fixes**: 9, 10, 10, 9, 10, 10, 10, 10, 7, 9, 9, 10, under [Scores](#scores). Testing is the low one, on the open flakes and the two order-dependent tests filed for M20.
2. **All 271 findings are settled but three**: ALL-F-1's rest (a login page answering 200) for M20, ALL-A-5 for M20's A3 (D-2448), and COH-B5-5 kept by your call (D-2338). The two parts no group had taken landed on `m19-rel-d5` (2e95003c, 72d5023d, 939cd57d).
3. **`--cbuild-accent`**: D-2429 stops the builder setting it and adds `--cbuild-accent-own`, both public. A theme that reads `--cbuild-accent` with no fallback loses its colour. Keep it, and move the changelog line under Changed?
4. **Two records to confirm**: ALL-A4-1 (D-2380) and ALL-D-4 (D-2379).
5. **#268**, the paint-timing flake, was to be fixed before the tag and hasn't been.
6. **The release's CI run.** The draft run on 8aefa2b6 passed (48191325603). The full set runs when the pull request is marked ready, before the merge.
7. **The screen reader passes** and the signed manifest, as before.
