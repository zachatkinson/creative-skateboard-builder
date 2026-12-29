# Release audit: 1.14.0

The release audit of milestone 24, tiered as D-3687 sets: DRY and SOLID (with the cohesion read) and testing read the whole codebase; the seven dimensions due by the rotation read it whole too; security read whole because 1.14.0 adds a permission check and changes the upload path; internationalisation and upgrades read the diff since `v1.13.0`. Zach's rule held throughout: every verified finding fixed, minors included, unless a decision records why fixing it costs more than it saves.

**The first pass** read `m24-ux2` at 91865b5bd on 23 December 2026 (the diff audit, the spec review and the whole reads) and at 925c254a3 on 28 December (the rotation's whole reads). Fresh verifiers told to disprove each finding checked every one; where a verifier corrected a finding, the corrected form stands. After verification: 0 blockers, 96 should-fixes and 449 minors, with 16 refuted. The walkthrough at 78740b7ee found six more, listed apart.

**The re-read**, on 29 December, read the fix waves' diff (91865b5bd..c2ac5f5ba) with four fresh auditors, then verifiers: 1 blocker, 7 should-fixes and 17 minors, none refuted. Lane B fixed its share in `m24-b11` (landed in e132814d6); lane A's share, the blocker among it, in `m24-a10` (landed in c839c2531). Killing the mutants StrykerJS had left in the graphic editor (`m24-b12`, landed in 104058f60) found one more should-fix, D-4202, fixed with its test.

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
- [The re-read](#the-re-read)
- [Counts](#counts)
- [Earlier audits' open items](#earlier-audits-open-items)
- [Open after the tag](#open-after-the-tag)
- [For Zach](#for-zach)

## How it was run

The working papers are in `work/m24/audit/` (the briefs, each area's report and its `-verified` file, `WAVES.md` and `rr-findings.md`) and `work/m24/` (the walkthrough list and the lanes' handbacks), outside what git tracks. Every read was read only on `m24-ux2` as it stood, with no `git stash`.

**Which dimensions read whole.** The rotation reads each of the ten other dimensions whole at least every third release (`docs/AUDIT.md`, the release audit). `ROTATION-BRIEF.md` found seven last read whole at 1.11.0. D-3687's status line has performance read whole at 1.12.0, but milestone 22's review lists performance on the diff there, so this audit counts its last whole read as 1.11.0.

| # | Dimension | At 1.14.0 | Last whole read before | Next whole read due |
| --- | --- | --- | --- | --- |
| 1 | DRY and SOLID | Whole | Every release | 1.15.0 |
| 2 | Anti-patterns | Whole, rotation | 1.11.0 | 1.17.0 |
| 3 | Security | Whole: a permission check (the Overview's hide form) and the upload path (#409) changed | 1.11.0 | 1.17.0, or any release changing a route, a permission check or an upload |
| 4 | Privacy | Whole, rotation | 1.11.0 | 1.17.0 |
| 5 | Accessibility | Whole, rotation | 1.11.0 | 1.17.0 |
| 6 | Internationalisation | The diff | 1.12.0 | 1.15.0 |
| 7 | SEO | Whole, rotation | 1.11.0 | 1.17.0 |
| 8 | Performance | Whole, rotation | 1.11.0 | 1.17.0 |
| 9 | Testing | Whole | Every release | 1.15.0 |
| 10 | Upgrades and compatibility | The diff | 1.12.0 | 1.15.0 |
| 11 | Resilience | Whole, rotation | 1.11.0 | 1.17.0 |
| 12 | UX and content | Whole, rotation | 1.11.0 | 1.17.0 |

Every dimension reads whole before 2.0.0. Security's whole read was the diff auditor's, who listed every route and `admin_post` handler (`diff-audit.md`); no separate security report is in the papers. `docs/SECURITY.md` walks A01 to A10 for v1.14.0 (3faee95c3), and gate 50 holds the walk's claims to the diff.

**The reads.**

| Prefix | Read | At | Dimensions |
| --- | --- | --- | --- |
| A-, S- | The milestone's diff (auditor) and the spec review (spec-reviewer), verified together | 91865b5bd | All twelve on the diff |
| DOM- | `src/Domain`, 260 files | 91865b5bd | DRY and SOLID |
| FRT- | `src/Front`, `templates/`, `assets/src/builder`, the styles | 91865b5bd | DRY and SOLID |
| ADM- | `src/Admin` and the server's edges, the admin's TypeScript | 91865b5bd | DRY and SOLID |
| SRV- | `src/Service`, `Adapter`, `Cart`, `Order`, `Words`, `Support` and the rest of the server | 91865b5bd | DRY and SOLID |
| TDOM- | `tests/Unit/Domain` | 91865b5bd | Testing |
| TUNIT- | The rest of `tests/Unit` | 91865b5bd | Testing |
| TPHP- | The PHP test plumbing, `infection.json5` | 91865b5bd | Testing |
| TINT- | `tests/Integration`, `tests/Support`, `tests/Benchmark` | 91865b5bd | Testing |
| TJS- | `tests/js`, `tests/e2e` | 91865b5bd | Testing |
| ROT-S-, ROT-A-, ROT-F-, ROT-D- | The server, the admin, the front end, the domain | 925c254a3 | The seven due by the rotation |
| RR- | The fix waves' diff, by area (domain, storefront PHP, TypeScript and tests, server and tools) | c2ac5f5ba | All twelve on the fixes |

**The fixes** (`WAVES.md`). Two lanes by file owner, each fix test first; a should-fix's commit carries its red run and its deliberate break, and says what its test covers and what it doesn't.

| Wave | Lane | Findings | Decisions | Landed |
| --- | --- | --- | --- | --- |
| A1 | A, `m24-a6` | DOM, TDOM, FRT and TJS should-fixes | D-4116 to D-4121 | 08ab5661e |
| B1 | B, `m24-b6` | A-1 to A-6, DOM-6, ADM, SRV, TPHP, TUNIT and TINT should-fixes | D-4140 to D-4164 | 2e02815fd |
| The lead | Docs | S-1 to S-3, S-5 to S-8, A-4, A-7 | D-4165, D-4168 | ae2beb229, 3faee95c3, 0a156a542 |
| B2a | B, `m24-b7` | TUNIT, TPHP and ADM minors | D-4170 to D-4178 | 87175cc7e |
| A2a | A, `m24-a8` | The rotation's ROT-D and ROT-F should-fixes | D-4127 to D-4139 | 9b31fc984 |
| B2b, B3 | B, `m24-b8` | ROT-S, ROT-A, A-8 to A-13, A-16, SRV and TINT minors; SRV-6, 10, 13, 70, TINT-7 | D-4179 to D-4197 | 2dbfa74e5 |
| B4 | B, `m24-b9` | Lighthouse's slow-runner rerun | D-4198 | b1434c864 |
| A2b | A, `m24-a9` | Every minor in the domain, front, test-domain, test-js and rotation reads | D-4210 to D-4212, D-4216, D-4219 to D-4222, D-4225, D-4226, D-4228 | 2b735fb47 |
| B5 | B, `m24-b10` | The handed-over SRV, ROT-S, ADM, TUNIT minors and TINT-1's check | D-4199, D-4200 | fe53eee57 |
| B6 | B, `m24-b11` | RR-S-1 to S-6, RR-D-2 to D-6 | D-4201 | e132814d6 |
| A3 | A, `m24-a10` | RR-J-1, RR-D-1, RR-J-2, RR-F-1 to F-5, RR-J-3 to J-8 | D-4213 to D-4215, D-4217, D-4218, D-4223, D-4224, D-4227 | c839c2531 |
| B7 | B, `m24-b12` | StrykerJS's `moves.ts` mutants, and the defect killing them found | D-4202 | 104058f60 |

**CI.** The full run 52522982572 on c2ac5f5ba (`job=all`) was green on its second attempt, 74 of 74 jobs, after its first attempt's Redis leg stopped at its runner check. Lane B's last wave was green in run 52531371830 at c44b2ec45. Lane A's last wave was green in run 52551801314 at 781ff46de on its third attempt, after a slow-runner benchmark and an infrastructure composer download were run again; lane A's handback was green at 781ff46de against it. Its run before, 52542657845 at 241131f75, was red on three browser tests on every project: the chart's status copied the builder's words while the chart was closed, so the specs found two status regions. 781ff46de fixed it (D-4227 amends D-4214), with its break recorded there. Earlier reds met on the way: run 52485008609, five browser specs wrong since wave A2b (fixed); run 52435527889, Lighthouse on a slow runner (D-4198); runs 52388922536 and 52425991160, the update step and the Redis benchmarks (D-4166, D-4197).

## Scores

The rubric (Zach, 8 December): **10** no finding; **9** minors only; **7 to 8** should-fixes, none systemic; **5 to 6** several should-fixes or a systemic gap; **3 to 4** a blocker; **0 to 2** several blockers. "As found" rolls up the first pass's verified findings, each under the dimension its verifier or its rule gives it: the whole reads filed every finding as DRY or testing, and the three whose rule is a translation rule (TUNIT-4, ADM-301, SRV-74) and the two whose rule is the update's (DOM-8, DOM-9) are counted there. The area reports' own scores are in each row's reason. "After" is the lead's, from the fixed reports, the re-read and the code at the release's head (c55b27853, every wave landed), not a fresh audit's. The earlier columns are from `docs/AUDIT-1.11.0.md`; 1.12.0 scored 99 as found and 116 after, and 1.13.0's review scored most dimensions only after its fixes.

| # | Dimension | 1.14.0 as found | 1.14.0 after | 1.11.0 as found | 1.11.0 after | Why, as found (should-fix, minor) |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | DRY and SOLID | 6 | 9 | 5 | 8.5 | 52, 249. The four code areas scored themselves 7.5 each, but every layer holds should-fixes and one pattern runs through them: a rule written in two homes, two of which already disagree in what staff or shoppers see (ADM-203's `:443`, DOM-2's risers wording). With A-6, A-10 and A-16 from the diff |
| 2 | Anti-patterns | 9 | 9.5 | 9 | 9.5 | 0, 5. Minors only: page globals read in place (ROT-F-203, ROT-A-102), a mapping in a hook (ROT-S-19), styles (ROT-F-506). Areas 9.5, 9.5, 9.5 and 10 |
| 3 | Security | 8 | 9.5 | 8 | 9 | 1, 1. A-1: the Overview ran Site Health's tests for shop managers, whom WordPress does not let see them. A-2, downgraded: the Home task on REST requests |
| 4 | Privacy and data handling | 8 | 9.5 | 9 | 8.5 | 2, 3. ROT-S-1: the eraser read the session past a site's own handler; A-3: an option with no PRIVACY.md row. Areas 9, 9.5, 10 and 9.5 |
| 5 | Accessibility | 6 | 9 | 9 | 8 | 10, 5. Several should-fixes across three areas: controls named by too little or by words they don't show (ROT-A-201, ROT-A-601, ROT-F-101), the import's progress and the editor's refusals unannounced (ROT-A-602, ROT-F-703), the error summary without focus (ROT-F-402), fields under 3:1 (ROT-F-704). Areas 8, 8, 9.5, and 10 for the domain where it does not apply |
| 6 | Internationalisation | 7 | 9.5 | 6 | 9 | 3, 1. TUNIT-4 (the English singular, D-2920), ADM-301 (a length's unit in the msgid), SRV-74 (two sentences in one msgid); A-12 (a figure set apart from its `_n()` line). Read on the diff |
| 7 | SEO | 10 | 10 | 9 | 9.5 | 0, 0. No finding; the front reader marked parts of its scope 9.5 with nothing filed |
| 8 | Performance | 7 | 8.5 | 6 | 8.5 | 5, 11. ROT-D-1 and ROT-D-2 (the fit engine judging twice), ROT-S-2 (a query a line in the Assembly column), ROT-F-602 (upgraded: an image kept for a part already replaced), A-5 (the Overview's benchmark claimed and missing). Areas 9, 9.5, 9 and 8 |
| 9 | Testing | 6 | 9 | 5 | 9 | 11, 141. Should-fixes in all five test areas, and one pattern through the minors: checks that pass with nothing measured (TJS-3, TJS-4, TJS-7, TJS-19, TPHP's three, TINT's two). Behind two should-fixes, real faults: a one-cent rounding at large amounts (TDOM-A1) and a placement not idempotent (TDOM-C1). Areas 8.5, 8.5, 8, 8 and 8 |
| 10 | Upgrades and compatibility | 7.5 | 9.5 | 6 | 8.5 | 3, 0. A-4 (the new order meta missing from HOOKS.md), DOM-8 and DOM-9 (the update checks pushing removals back every release). Read on the diff |
| 11 | Resilience and error handling | 6 | 9 | 8 | 9.5 | 6, 18. Several should-fixes across three areas: a refused write counted as done (ROT-S-4), the abilities' failures shown raw (ROT-A-301), a stuck update's reason in no log (ROT-A-501), requests with no limit (ROT-F-502, ROT-F-702), a refused save's landing (ROT-F-201). ROT-F-501, filed under both, is counted with accessibility. Areas 8.5, 8.5, 8 and 9 |
| 12 | UX and content | 7 | 9 | 6 | 9 | 3, 16, and the walkthrough's three should-fixes (W1 to W3). ROT-F-401 (the proof's swipe trapped the review), and the documents still the plan's (A-7, S-3); the minors are wording and the plan's stale lines (S-5 to S-8). Areas 9.5, 9, 8.5 and 10 |
| | **Total** | **87.5** | **111** | **86** | **106.5** | |

**Against 1.11.0.** As found, 1.5 points higher. DRY, testing, internationalisation, performance and upgrades start higher; accessibility and resilience lower, as the rotation read the admin's and the front end's controls and failures whole for the first time since 1.11.0, and found should-fixes there that the diff reads of 1.12.0 and 1.13.0 could not see. After the fixes, 4.5 points higher.

**What keeps the after scores from 10:**

- **DRY and SOLID, 9:** the copies kept by decision where a layer may not reach the one home (D-4200) or where moving costs more than it saves (D-4170 to D-4178, D-4212, D-4219 to D-4222); StepShelf's search words still fold a slug where a brand has no name, a different rule (`m24-a10`'s handback).
- **Security, 9.5:** the whole read was the diff auditor's, not a reader of its own.
- **Privacy, 9.5:** the who-for meta 1.13.0's orders hold is exported but no longer written; the exporter stays until those orders go.
- **Accessibility, 9:** the re-read found a blocker in code the first pass never saw (#420's modal, RR-J-1). It is fixed and landed, read in the accessibility tree on three engines, but its first fix copied the builder's words into a second status region, which only CI's full run caught; and the manual screen-reader pass waits (D-4168).
- **Performance, 8.5:** the builder's styles have 11 B left; Twenty Twenty-Five's LCP is 2,453 ms against the 2,500 ms gate on CI's runner.
- **Testing, 9:** the mutants StrykerJS left in `graphic/moves.ts` are killed (6184f3f12) and `settle.ts`'s docblock is right (781ff46de), but killing them found a defect the editor's tests had passed over (D-4202), so the editor's race tests held less than their score said.
- **Upgrades, 9.5:** read on the diff, not whole (due at 1.15.0). `npm run upgrade:all -- --release` is green: seven releases from 1.0.0 to 1.13.0 update to 1.14.0 with their data.
- **Resilience, 9:** the re-read's RR-J-2, a drag lost to a second finger, and D-4202, an earlier answer drawn over a drag, show the editor's gesture paths were held by tests of one thing at a time.
- **UX and content, 9:** the owner's notes #419 to #421 landed after the walkthrough and were not walked by hand, and the walk ran on Chromium alone.

## 1. DRY and SOLID

**What holds:** every class but `GraphicRoom` had one job at the read, no size breach, no plugin clone, and every 1.13.0 fix in scope still in place. The verified should-fixes, each fixed with a test that names the copy it replaced:

| ID | Finding | Fix |
| --- | --- | --- |
| DOM-1 | A kit with no settings stored listed no differences | 8fb028047 (D-4118), `OwnDifferencesTest` |
| DOM-2, DOM-3, FRT-401, FRT-402, SRV-4 | The review's and the cart's risers rules, wrong in the fresh kit's order | 7e7df355e (D-4117, D-4192), `KitLineFitsTest`, `ReviewWarningTest` |
| DOM-4 | The deck alone's least rest read `inStock`, not `available()` | d25415d7d |
| DOM-6, SRV-1 | The to-approve meta and its `'1'` written in several homes | cf759e211 (D-4142) |
| DOM-7 | GD's memory and its drawing judged upright apart | e91cf3d37 |
| DOM-9 | `RouteTerms` still forwarding to `BuildTerms` | bddd4a968 (D-4120) |
| DOM-10, ADM-504 | The export's decimals applied past `MinorUnits` | 230bfe4d5, be41f34f6 (D-4151) |
| DOM-11, ADM-204 | The Build tab's rules listed apart from `RuleId::fit()` | f4700c87a, 0b2dcebbf, aa3b7d471 (D-4149) |
| DOM-13 to DOM-16 | A cache's hour, the settings' keys, the documents' version and an empty layout each written again | 16802e400, b053762bb, 991942fec, a21ebdba7 |
| FRT-101 | The graphic form's answer read past `PostedField` | c30df8a22 |
| FRT-301 to FRT-303 | The editor's anchor, the uploads' path and the guide's keys written twice | 15e5cea39, c4687b57e, 743718034 |
| FRT-501 | The import's counts in two sets of words | a759d4195 |
| FRT-502 | `templates/builder/step.php` at 312 lines holding six pieces | da6a1f11a |
| FRT-701 | The 3D nut sat a riser low with no trucks | d2f9d3321 |
| FRT-801 to FRT-808 | Dead style rules and the stage's height written twice | 206906a45, 5ad692a1e (D-4121) |
| ADM-101, SRV-7 | The Orders list's address in two homes | 5666f474f (D-4140) |
| ADM-102 | `SettingsPage` drew the kits card | 229e792c1 (D-4156) |
| ADM-103 | The Overview's addresses written twice | 6f39f009c (D-4141) |
| ADM-203 | A written `:443` made the Catalogue check call the shop's host foreign | 2e7b357ae, 2eba541b (D-4148), `ImageHostTest` |
| ADM-401, ADM-402 | Button and switch names quoted by hand in eight msgids | 62cb271d8 (D-4150) |
| ADM-505 | A graphic's export showed the order's ID | 6b73932c0 (D-4152) |
| ADM-601 | A table whose draw threw left nothing | 388e7cb95 (D-4155), `admin-form-table.test.ts` |
| SRV-2, SRV-3 | The decks filter and the kits set up each in two homes | 25cbfd6c3, 8c61b8833 (D-4162, D-4163) |
| SRV-5 | A cart's link to a build written by hand | 4b531e34d, then RR-F-2 (70ae3079b) |
| SRV-8 | The layer column's page reads optional where they are required | f35d4d008, 6d0e25b9d (D-4160) |
| SRV-9 | Chart names counted in bytes, not characters | dbc5f5481 |
| SRV-11 | The parts' post types in five homes | d9a01e946 (D-4158) |
| SRV-73, SRV-74 | `FindingWords`' own fractions; the takeover's combined msgid | 5ad0ffcb7 |
| SRV-84 | The kit's document keys listed twice | c622d56ec (D-4159) |
| SRV-85 | A posted list read five ways | 12a3626ce, 5faa41fff (D-4161) |
| SRV-86 | A `function_exists('WC')` guard for the unit tests | 38afd19fe |
| A-6 | `Links` held three jobs | cf759e211, adb65eda1 (D-4142, D-4143) |

The 247 minors are in the four verified reports; each is fixed (waves A2b, B2a, B2b, B3, B5) or kept with its decision (D-4170 to D-4178, D-4196, D-4199, D-4200, D-4210, D-4212, D-4219 to D-4222). The re-read found four rules the fixes had given a second home (RR-D-2, RR-D-3, RR-F-1, RR-F-2): see [The re-read](#the-re-read).

## 2. Anti-patterns

**What holds:** no logic in a hook beyond what the minors name, no global read where a hook passes the value, gate 34's reason beside each `!important`.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ROT-F-202, ROT-F-203 | minor | The start button's addresses in a hook; WordPress's page globals read where a hook passes them | 6426ea0af; 4a31ba88c (D-4216) |
| ROT-F-506 | minor | A style rule restated | 5adb65500 |
| ROT-A-102 | minor | The posts-list filter read `$typenow` | b76436210 |
| ROT-S-19 | minor | A post-type check written in hooks | 41e2cfa63, 2851b87b8 |
| RR-F-4, RR-F-5 | minor | The takeover's rule and a refused save's way back in hooks classes (re-read) | 8368a478f, 06876840d (D-4218), `m24-a10` |

## 3. Security

**What holds:** no route or admin handler added; the Overview drawn only for `StaffCapability::held()`; the setup list's hide form, the one permission check 1.14.0 adds, read whole by the diff auditor with no finding; SQL kept in repositories and prepared; the walk of A01 to A10 for v1.14.0 written from the diff (3faee95c3).

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| A-1 | should-fix | `OverviewScreen.php:123`, :151 ran Site Health's tests for `manage_woocommerce` | d3913ee5d (D-4144), `OverviewScreenTest::test_the_site_health_section_is_for_who_may_view_site_health_alone`; break: the rows for everyone |
| A-2 | minor (downgraded) | The Home task and list filters built on every REST request | cf759e211 (D-4143), `OverviewScreenTest::test_on_a_rest_request_only_the_tasks_route_gains_the_task_and_no_list_filter_is_added` |

## 4. Privacy and data handling

**What holds:** the new order meta is listed, exported and erased with its order; gate 51 holds every log line to PRIVACY.md.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ROT-S-1 | should-fix | The eraser built `WC_Session_Handler` whatever handler the site put in place | 37237816a (D-4179), `PrivacyTest::test_the_eraser_reads_the_copy_kept_by_a_session_handler_the_site_put_in_place` |
| A-3 | should-fix | `cbuild_setup_hidden` had no PRIVACY.md row | 70129b172 (D-4145), `OptionsPrivacyDocsTest` |
| ROT-S-20, ROT-A-204, ROT-D-7 | minor | PRIVACY.md's 300 s line, the Overview showing orders, a stale line and docblock | 0c5921b4a, 1d7d0eec2, a2c7b0e72 |
| TINT-1 | should-fix (testing) | The board-for export never read past one page | a37a1e327 (D-4153) |

## 5. Accessibility

**What holds:** axe in every browser project; the 44 px sweep; the reflow tests at 320 px and 200 % text.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ROT-A-201 | should-fix | Each chart row's Edit named "Edit" alone | e59cd9136, 393c979f9, 5eb6e5380 |
| ROT-A-601 | should-fix | A short column heading named by words that don't hold what it shows (WCAG 2.5.3) | b4c88d0d4 (D-4184), `admin-form-list-view.test.ts` |
| ROT-A-602 | should-fix | The import's progress changed every 5 s unannounced (WCAG 4.1.3) | ba13d7200, ee5d92b27 |
| ROT-S-3 | should-fix | Choose risers not named by its build | 68808dc37, 5aeec351d |
| ROT-F-101 | should-fix | The lists' Add artwork button named past the words it shows | 0e28b8225 (D-4135), `ArtRequiredWordsTest` |
| ROT-F-402, ROT-F-501 | should-fix | The error summary given no focus on a page drawn with it; Back and Forward asked the route for a fragment | fafdb6bed (D-4132, D-4133) |
| ROT-F-701, ROT-F-703, ROT-F-704 | should-fix | The editor's side over the deck, its refusals not said again, the review's fields under 3:1 | b43b76aad, 9ef65dfa6 (D-4131, D-4136, D-4138) |
| ROT-F-505, ROT-F-706, ROT-A-203, ROT-A-401, A-13 | minor | Focus left after View in 3D, the editor's forced colours, two "List them" links, the tickets page's landmarks, a heading inside `<summary>` | 5c9b1f2c0, 5adb65500, b76436210, f4c08a264, af6c845fd |

The re-read's blocker, RR-J-1, is in [The re-read](#the-re-read). The manual screen-reader pass for 1.14.0 is owed (`docs/A11Y.md`'s results row, D-4168).

## 6. Internationalisation

**What holds:** gate 55, the translators gate and `composer i18n:check` green; fr-ca's 667 browser tests passed on run 52522982572.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| TUNIT-4 | should-fix | The setup count's English singular against D-2920 | d0e4031ff, 2eaf071c5 (D-4147) |
| ADM-301 | should-fix | The layer caption's lengths with the price's separator and "mm" in the msgid | a499a729b, 8dcca8662 (D-4157) |
| SRV-74 | should-fix | The takeover's two sentences in one msgid | 5ad0ffcb7, 367b08b6d |
| A-12 | minor | A tile's figure apart from its `_n()` line | b76436210 (D-4186) |

## 7. SEO

**What holds:** no finding in any area or in the diff. Lighthouse's SEO on the indexed builder pages 0.92 (Kadence, Kadence 3D, Twenty Twenty-Five); the build link's review 0.61, noindex by design (D-147). A-14, a missing `rel="nofollow"` on the cart's Choose risers link, was refuted: the cart is noindex, nofollow.

## 8. Performance

**What holds:** every budget within its line at c2ac5f5ba (`docs/BENCHMARK.md`, v1.14.0); the plugin's own reads a query or three under Redis.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ROT-D-1 | should-fix | `Swapper` checked every swap with the whole build | ade826760 (D-4127), `SwapperTest` (126 against 1,206 rule runs) |
| ROT-D-2 | should-fix | `Shelf` judged each card twice and its target every card | a72ab143f (D-4128, amends D-434), `ShelfTest`, `FullShelfBenchmarkTest` |
| ROT-S-2 | should-fix | The Assembly column read a product a line | 6be8ae521 (D-4180), `WorkshopTest` (26 queries against 10) |
| ROT-F-602 | should-fix (upgraded) | An image arriving for a 3D part already replaced was put on it | 8cc08b467 (D-4134), `three-open.test.ts` |
| A-5 | should-fix | The Overview's benchmark claimed and missing | e68897d35 (D-4146), `OverviewBenchmarkTest` |
| ROT-D-3, ROT-S-5, 10, 11, 13, ROT-A-101, 403, ROT-F-601, 604, 605, 708 | minor | Repeated reads and kept images | Waves A2b and B2b; ROT-S-11 a note (D-4187) |

## 9. Testing

**What holds:** every 1.14.0 fix's test checked by the readers carried a red run; the domain at 100 % of lines and branches; Infection at 100 % on the changed lines and the domain; StrykerJS at 100 % on `graphic/moves.ts` and `gestures.ts`, 199 killed, once the mutants run 52522982572 left were killed.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| TDOM-A1 | should-fix | Half a minor unit rounded down at large amounts, behind a lucky example | dbcb97058, `MinorUnitsTest` ("100 is identical to 101") |
| TDOM-C1 | should-fix | A kept placement past the cap not kept again as it is | c9f289bcc, `CoveringTest` |
| TINT-1 | should-fix | The privacy export's paging never tested past a page | a37a1e327 (D-4153) |
| TJS-1 | should-fix | The navigator's ordering held by no test | 4bd9e15c2 |
| TJS-2 | should-fix | A hidden 3 s caught wait | 8c7a9b011, 0be2977bf |
| TJS-4 | should-fix | A restored context read from another's | 491c17d91 |
| TJS-5, TJS-6 | should-fix | 3D tests read before the event their bug fired on | ed5317517 |
| TPHP-1 | should-fix | The Overview's tiles outside Infection, tested only empty | af43bf708 (D-4154), 197789015 |
| TUNIT-1, TUNIT-2 | should-fix | A test claiming a note it never draws; a shared folder unguarded under paratest | 62cb271d8; 8fa41c7e4, d5f529283 (D-4164) |

The 141 minors are fixed in waves A2b (TDOM, TJS), B2a (TUNIT, TPHP), B2b (TINT) and B5 (TUNIT-31), with TJS-30's set-up kept in part by D-4226 and TINT-7 by D-4196. The re-read's RR-S-1 is below.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| StrykerJS | note | CI's run 52522982572 left 2 survived and 1 uncovered mutant in `assets/src/builder/graphic/moves.ts` (99.61 %, floor 98 %); a local run found a fourth, `clearTimeout( sending )` at 145:2 | 6184f3f12 (`m24-b12`, tests only), each test red with its mutant applied; `moves.ts` 100 %, 103 killed |

## 10. Upgrades and compatibility

**What holds:** 1.13.0 updates to 1.14.0 through the upload screen, and its container fits 1.14.0's files (CI's update job); the members 1.13.0's code reaches stay (D-1351, `PreviousReachesTest`). `npm run upgrade:all -- --release` ran green on lane 1 on 29 December at fb4e79f66: 1.0.0, 1.2.0, 1.7.0, 1.8.0, 1.10.0, 1.12.0 and 1.13.0 update to 1.14.0 with their data, orders, kits, presets, saved builds and placed graphics read back alike.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| A-4 | should-fix | `_cbuild_graphic_to_approve` missing from HOOKS.md | ae2beb229, `OrderMetaDocsTest` |
| DOM-8 | should-fix | The services list named classes the update checks pushed back every release | 683257e1d, 6223e1bcd (D-4119, D-4166) |
| DOM-9 | should-fix | `RouteTerms` forwarding to `BuildTerms` | bddd4a968 (D-4120) |

## 11. Resilience and error handling

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| ROT-S-4 | should-fix | A write the spec index refused counted as done | aaac7e5e0 (D-4181), `SpecIndexRepositoryTest` |
| ROT-A-301 | should-fix | The abilities' unexpected failure shown with its message to anyone signed in | 01fc31625 (D-4183), `BuildAbilitiesTest` |
| ROT-A-501 | should-fix | A stuck update's reason sent to a log that never held it | cb8abf33c, 8b53a0d4c (D-4182) |
| ROT-F-502, ROT-F-702 | should-fix | The cart's add and the editor's requests had no time limit | c37534e23 (D-4130) |
| ROT-F-501 | should-fix | A fragment's Back or Forward asked the route | fafdb6bed (D-4133) |
| ROT-F-201 | should-fix | A refused save landed on My builds without the build | 817347bf3 (D-4139), `SaveBuildTest` |
| D-4202 | should-fix (found killing mutants) | An earlier placement's answer arriving mid-drag drew over the drag: the graphic snapped back, and a lift with no move after lost the drag | 08345d385 (D-4202, `m24-b12`, landed in 104058f60): `touched()` counted from `drag()`; "keeps a drag drawn when the placement before it is answered mid-drag, and sends where it was dragged" red on the old code (`expected '1,1,215900,0' to be '10000,-3175,215900,0'`) and again with `touched()` removed; StrykerJS on `moves.ts` and `gestures.ts` 100 %, 199 killed |
| ROT-S-6 to ROT-S-15, ROT-A-504, ROT-A-603, ROT-D-4 to ROT-D-6, ROT-F-603, ROT-F-705, ROT-F-707 | minor | Edge reads, retries and logs | Waves A2b and B2b (D-4129, D-4188 to D-4191, D-4211, D-4228) |

## 12. UX and content

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| W1 to W3 | should-fix | The walkthrough's turned width, the missing Home task, the stage at 200 % text | D-4106, D-4111, D-4108 |
| ROT-F-401 | should-fix | A swipe on the proof's deck did not scroll the review | b43b76aad (D-4137), `proof.spec.ts` |
| A-7, S-3 | should-fix | SECURITY, BENCHMARK and A11Y's 1.14.0 entries still the plan; SETTINGS.md's old kits list | 3faee95c3, 0a156a542; ae2beb229, `KitSettingsDocsTest` |
| ROT-S-9, ROT-S-16 to ROT-S-18, ROT-A-202, 302, 402, 502, 503, ROT-F-204, 301, 503 | minor | Wording, empty states and a refusal with no way on | Waves B2b, B5 and A2b; ROT-A-202 kept by D-4170 |

## The walkthrough

Taken on 23 December at 78740b7ee (`docs/reviews/M24/README.md`): three should-fixes (W1 the turned graphic's width, W2 the Home task never shown, W3 the stage at 320 px and 200 % text) and three minors (W4 the Products view unnamed, W5 the kits card's look, W6 a thin riser's label), each fixed with a test that failed first (D-4106 to D-4108, D-4111 to D-4113). Not walked: WebKit, Firefox, a phone's touch drag, and the owner's notes #419 to #421, which landed after it.

## The re-read

At c2ac5f5ba, once every first-pass wave had landed (`rr-findings.md`). Verified, none refuted.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| RR-J-1 | blocker | The sizing chart's `showModal()` made the builder's only live region inert, so "Help me pick a width" said nothing to a screen reader (WCAG 4.1.3) | A status inside the dialog while it is a modal (c5c344ed9, 241131f75, 781ff46de; D-4214, D-4227); `builder-width-help.spec.ts` reads the accessibility tree; break red 6 of 6 on three engines. Run 52542657845 red while the closed chart's status copied the builder's words, fixed in 781ff46de. `m24-a10`, landed in c839c2531 |
| RR-D-1 | should-fix | All widths ranked every step's sizes against their own width | The deck's alone (e17228f96, D-4213); `ShelfTest`. `m24-a10` |
| RR-D-2 | should-fix | `NameLength` used `mb_strlen()` in the domain, against `TextLength` | 7159ce5cd, `NameLengthTest`. `m24-b11` |
| RR-D-3 | should-fix | Two callers decided "takes one unit" past `TakesSets` | c59683ea6, `SlotsTest`. `m24-b11` |
| RR-F-1 | should-fix | The unnamed-brand rule in five homes | `Front\BrandLabel` (8dfdd421a, D-4217); `OneHomeTest`. `m24-a10` |
| RR-F-2 | should-fix | A build's address written by hand in the cart | `BuildLink::address()` (70ae3079b); `CartCopiesTest`. `m24-a10` |
| RR-J-2 | should-fix | A drag lost when a second finger lands and lifts without moving | Judged from the first pointer down at the last lift (a934944fe, D-4215); `graphic-editor-move.test.ts`. `m24-a10` |
| RR-S-1 | should-fix | Gate 47's new patterns had no fixtures | e2530eae4; four rejecting fixtures and a clean one. `m24-b11` |
| RR-D-4 to D-6, RR-S-2 to S-6 | minor | A code's wording, a third digits check, Infection's citations, a cap that measured nothing, ports' docblocks | `m24-b11` (d5c848b02, 4ecff519e, 5482b1338, 1fdf6ced2, 5a606a336; D-4201) |
| RR-F-3 to F-5, RR-J-3 to J-8 | minor | A filter with no chip, logic in hooks, focus after a chart pick, a reduced-motion reset, two unmeasured fields, a view not forgotten, a loose focus-trap test | `m24-a10` (8dfdd421a, 8368a478f, 29a1c63db, a20c69c0e; D-4218, D-4223, D-4224); `tests/e2e/support/settle.ts`'s docblock brought up to date in 781ff46de |

## Counts

| Read | Should-fix | Minor | Refuted |
| --- | --- | --- | --- |
| Diff audit and spec review | 7 distinct | 12 | 2, with S-1 resolved by D-4165 |
| DOM (domain) | 14 | 16 | 0 |
| FRT (front) | 16 | 89 | 4 |
| ADM (admin) | 11 | 65 | 6 |
| SRV (server) | 14 | 77 | 3 |
| TDOM | 2 | 25 | 0 |
| TUNIT | 3 | 43 | 0 |
| TPHP | 1 | 9 | 0 |
| TINT | 1 | 38 | 1 |
| TJS | 5 | 26 | 0 |
| ROT-S | 4 | 15 | 0, 1 a note |
| ROT-A | 5 | 13 | 0 |
| ROT-F | 11 | 16 | 0 |
| ROT-D | 2 | 5 | 0 |
| **First pass** | **96** | **449** | **16** |
| The walkthrough | 3 | 3 | |
| The re-read | 7, and 1 blocker | 17 | 0 |
| Killing StrykerJS's mutants | 1 (D-4202) | 0 | |

By the scores' dimensions, the first pass's should-fix and minor: DRY and SOLID 52 and 249; anti-patterns 0 and 5; security 1 and 1; privacy 2 and 3; accessibility 10 and 5; internationalisation 3 and 1; SEO 0 and 0; performance 5 and 11; testing 11 and 141; upgrades 3 and 0; resilience 6 and 18; UX and content 3 and 16. That is 96 and 450, the 450 counting ROT-S-11's note with resilience. A finding filed under two dimensions is counted once, under the first the scores name; the diff's documents (A-7, S-3, S-5 to S-8) are counted with UX and content.

## Earlier audits' open items

There is no `AUDIT-1.12.0.md` or `AUDIT-1.13.0.md`: those releases recorded their audits in `docs/reviews/M22.md` and `docs/reviews/M23.md`. 1.10.0's open items were settled in 1.11.0's table but for the two it carried forward. 1.11.0's "Open after the tag", one by one:

| Item | At 1.14.0 |
| --- | --- |
| Lane W (N2-1 to N2-8) | Fixed in 1.11.0. Closed |
| The benchmarks under Redis, no CI leg | CI's "The benchmarks at 2,000 parts (newest, with Redis)" job, green in run 52522982572 (`docs/BENCHMARK.md`, v1.14.0). Closed |
| The release's manual accessibility passes (A11Y.md step 24) | Still owed; waits on Zach's sign-off of the final UX, then a tester he arranges (D-4168). Open |
| #340, #318, #93 | Closed in milestone 22 (19 and 20 December). Closed |
| #334's timing under heavy local load | Closed 15 December. Closed |
| WooCommerce 11.4.0's deprecation in the canary | Fixed in 1.12.0 (D-3683). Closed. The canary was red again on 28 December (run 52241221308): its failed step is "The dev toolchain has no high or critical advisory", Dependabot's alerts 22 (high), 21 and 18 (moderate) on `domutils` in main's `package-lock.json`, patched in 4.1.0. `m24-ux2` holds `domutils` at 4.1 by an npm override (D-4064), and `npm audit` there finds none, so the canary goes green once 1.14.0 merges; #95 closes on the next green canary |
| Creative Checkout's issues (#344, #352) | Both closed 15 December; Creative Checkout 1.8.2 reads the builder's meta (`docs/reviews/M22.md`). Closed |
| Not walked in M21: a refunding gateway, the light schemes, WebKit and Firefox, the 3D view and the print file against a dragged placement, Hebrew, a real phone | M24's walk covered the light and dark schemes and a dragged placement's words in Chromium. A refunding gateway, WebKit and Firefox by hand, Hebrew and a real phone are still not walked; the browser suites cover WebKit, Firefox and right to left. Open in part |
| The signed manifest; the screen reader passes | The signed manifest is not touched in M24's papers: as before. The screen reader passes as above. Open |

## Open after the tag

| Item | Status | Owner | When |
| --- | --- | --- | --- |
| #95, the canary red on `domutils` | Fixed by D-4064 in 1.14.0 | Lead | Closes on the first green canary after the merge |
| The manual screen-reader pass (D-4168) | Owed | Zach, then a tester he arranges | After the final UX |
| Not walked by hand: #419 to #421, WebKit, Firefox, a phone's touch drag, a refunding gateway | Open | Lead | Milestone 25's walkthrough |
| Internationalisation and upgrades read whole | Due by the rotation | Lead | 1.15.0 |
| The signed manifest | As before | Zach | Open |

## For Zach

- As found, the first pass scored 1.14.0 at 87.5 of 120, against 86 for 1.11.0. No blocker in the first pass; 96 should-fixes, most of them a rule written in two homes and the accessibility and resilience of the admin's and the front end's controls, which the rotation read whole for the first time since 1.11.0.
- Every verified finding is fixed or kept by a decision with its reason. The re-read of the fixes found one blocker, in the sizing chart #420 added after the first pass: a screen reader heard nothing the builder said while the chart was open. Its fix landed in c839c2531. Killing the last StrykerJS mutants found one more should-fix, an answer drawn over a drag in the graphic editor, fixed (D-4202).
- After fixes: 111 of 120, the lead's score, not a fresh reviewer's.
- The manual screen-reader pass waits on your sign-off of the final UX (D-4168).
