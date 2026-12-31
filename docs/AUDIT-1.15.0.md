# Release audit: 1.15.0

The release audit of milestone 25, tiered as D-3687 sets. DRY and SOLID (with the cohesion read) and testing read the whole codebase, as every release. Internationalisation and upgrades read it whole, due by the rotation since 1.12.0. Security read the diff whole with every route and `admin_post` handler, as 1.15.0 changes a route's input (`_board`) and its cache header. The other seven dimensions read the diff since `v1.14.0`. Zach's rule held throughout: every verified finding fixed, minors included, unless a decision records why fixing it costs more than it saves.

**The pass** read `m25-ux3` at 79d508002 on 30 December 2026: the diff audit, the spec review and five whole reads. Two fresh verifiers told to disprove each finding checked every one; where a verifier corrected a finding, the corrected form stands. After verification and merging the findings two reads filed alike: 0 blockers, 15 should-fixes and 27 minors, with 3 refuted. The walkthrough before it, at 386bcaf21, found three more, listed apart.

## Contents

- [How it was run](#how-it-was-run)
- [Scores](#scores)
- [Findings](#findings)
- [The walkthrough](#the-walkthrough)
- [Counts](#counts)
- [Earlier audits' open items](#earlier-audits-open-items)
- [Open after the tag](#open-after-the-tag)
- [For Zach](#for-zach)

## How it was run

The readers' reports came back as their hand-backs; no auditor writes files. The walkthrough's list is in `work/m25/WALKTHROUGH.md`, outside what git tracks, and its shots in `docs/reviews/M25/`. Every read was read only on `m25-ux3` as it stood, with no `git stash`.

**Which dimensions read whole.**

| # | Dimension | At 1.15.0 | Last whole read before | Next whole read due |
| --- | --- | --- | --- | --- |
| 1 | DRY and SOLID | Whole | Every release | 1.16.0 |
| 2 | Anti-patterns | The diff | 1.14.0 | 1.17.0 |
| 3 | Security | The diff whole, with every route and handler: the state route's `_board` input and cache header changed | 1.14.0 | 1.17.0, or any release changing a route, a permission check or an upload |
| 4 | Privacy | The diff | 1.14.0 | 1.17.0 |
| 5 | Accessibility | The diff | 1.14.0 | 1.17.0 |
| 6 | Internationalisation | Whole, rotation | 1.12.0 | 1.18.0 |
| 7 | SEO | The diff | 1.14.0 | 1.17.0 |
| 8 | Performance | The diff | 1.14.0 | 1.17.0 |
| 9 | Testing | Whole | Every release | 1.16.0 |
| 10 | Upgrades and compatibility | Whole, rotation | 1.12.0 | 1.18.0 |
| 11 | Resilience | The diff | 1.14.0 | 1.17.0 |
| 12 | UX and content | The diff | 1.14.0 | 1.17.0 |

**The reads.**

| Prefix | Read | Dimensions |
| --- | --- | --- |
| A-, S- | The milestone's diff (auditor, 146 files, 64 commits) and the spec review (spec-reviewer) | All twelve on the diff |
| X- | The diff since v1.14.0 whole, every REST route and the four `admin_post_` handlers | Security |
| P- | `src/` | DRY and SOLID, cohesion |
| F- | `assets/src`, the builder's and the admin's TypeScript and styles | DRY and SOLID, cohesion |
| T- | `tests/`, the PHP and the JavaScript suites, Infection's and StrykerJS's configs | Testing |
| U- | The whole codebase | Internationalisation, upgrades |

**One limit of the PHP read.** The `src/` reader could not read all 1,398 classes line by line in one pass. It read every class the diff touched whole, and the rest by their measures (size, duplication, dead code, the deptrac layers, all green) and by sampling each layer. The next release's DRY read is split by area (domain, front, admin, server), as 1.14.0's was.

**The fixes.** Two lanes by file owner, each fix test first; a should-fix's commit carries its red run and its deliberate break, and says what its test covers and what it doesn't.

| Lane | Findings | Decisions | Landed |
| --- | --- | --- | --- |
| The lead | X-1, X-2, U-1, U-4, S-1 to S-5, CI's two reds | D-4253 to D-4255 | 67ca35082, 9919679aa, 57fa8f37b, bb17769f3, 683ad86e2, d81e08d36 |
| 2, `m25-audit-php` | P-1 to P-7, X-3, U-2, U-3, U-5, U-6, A-6, A-7, A-9, T-3 | D-4256 to D-4260 | 23b3579a8 |
| 3, `m25-audit-front` | A-1, F-1 to F-8, T-1, T-2, T-4 to T-6 | D-4263 to D-4269 | 097f32a47 |

**CI.** The full run 52837836624 on 9873d9160 (`job=all`), every fix landed, was green on its third attempt, 74 of 74 jobs, after the benchmark leg stopped twice at its runner check (3.3 and 2.6 times the calibration) and CI ran it again (D-3866). The run before it, 52799504375 on 2f21d5dcb, was red on three race tests of the graphic editor in every engine and on the update leg's lost WP-CLI connection; both are fixed in the lead's row (bb17769f3, D-4255).

## Scores

The rubric (Zach, 8 December): **10** no finding; **9** minors only; **7 to 8** should-fixes, none systemic; **5 to 6** several should-fixes or a systemic gap; **3 to 4** a blocker; **0 to 2** several blockers. "As found" is the lowest any read gave the dimension. "After" is the lead's, from the fixed code at 9873d9160 and its green run, not a fresh reviewer's.

| # | Dimension | 1.15.0 as found | 1.15.0 after | 1.14.0 as found | 1.14.0 after | Why, as found |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | DRY and SOLID | 7.5 | 9.5 | 6 | 9 | P-1 (the width question written twice) and P-2 (a shelf's cards in three homes); minors P-3 to P-7, F-2 to F-8. `src/` 7.5, `assets/src` 8, the diff 7.5. Size, duplication and dead code green |
| 2 | Anti-patterns | 10 | 10 | 9 | 9.5 | No finding on the diff |
| 3 | Security | 7.5 | 9.5 | 8 | 9.5 | X-1: a signed-in shopper's chart view, holding their remembered width, kept by the browser for 60 s; X-2: the walk still the plan's |
| 4 | Privacy and data handling | 7.5 | 9.5 | 8 | 9.5 | X-1 again, and U-6: the suggested policy text still said the builder asks who a board is for; A-9 minor |
| 5 | Accessibility | 10 | 9.5 | 6 | 9 | No finding on the diff; the walkthrough's W2 (a phone's first screen in French) was fixed before the audit |
| 6 | Internationalisation | 8 | 9.5 | 7 | 9.5 | U-1: the right-to-left run red on a drag the editor's framing raced; U-2, U-3 minors. Read whole |
| 7 | SEO | 10 | 10 | 10 | 10 | No finding |
| 8 | Performance | 9 | 9 | 7 | 8.5 | A-5: the release's benchmarks not yet written |
| 9 | Testing | 8 | 9.5 | 6 | 9 | T-1: a race test that never held the route it raced; T-2: a helper's claim stronger than axe; T-3 to T-6 minors. Read whole |
| 10 | Upgrades and compatibility | 8 | 10 | 7.5 | 9.5 | U-4: the release's update run from each supported release not yet taken; U-5 minor. Read whole |
| 11 | Resilience and error handling | 7 | 9.5 | 6 | 9 | A-1: a lone `%` in the address stopped every later move's history; X-3: a `_board` product off the shelf left the shopper with no width to pick |
| 12 | UX and content | 9 | 9.5 | 7 | 9 | Minors only after A-8 was refuted |
| | **Total** | **101.5** | **115** | **87.5** | **111** | |

**Against 1.14.0.** As found, 14 points higher: no dimension started below 7, and the should-fixes were each one place, not a pattern through a layer. After the fixes, 4 points higher.

**What keeps the after scores from 10:**

- **DRY and SOLID, 9.5:** the PHP read sampled the classes the diff did not touch (above).
- **Security and privacy, 9.5:** X-1 came from a decision built on a false premise, that the chart's view holds nothing of a person (D-4231); D-4254 limits the cache to visitors, but no gate asks of a cached answer whether a signed-in view differs.
- **Accessibility, 9.5:** the manual screen-reader pass still waits on Zach's sign-off of the final UX (D-4168).
- **Internationalisation, 9.5:** U-1's race showed only in the right-to-left run and could not be forced locally; its fix waits for the editor's answer to be drawn before a test drags.
- **Performance, 9:** the builder's script line was raised twice in the milestone, to 15,620 B for #426 (D-4233) and to 15,640 B for F-8 (D-4269), and has 0 B left; the styles have 6 B.
- **Testing, 9.5:** T-2's helper could not be made to fail on a control fully under the bar without breaking two sound specs; the claim was corrected instead (D-4266).
- **Resilience, 9.5:** A-1 and X-3 were each a way in the browser or a link could reach that no test walked; both now have their case.
- **UX and content, 9.5:** the walkthrough ran on Chromium; WebKit, Firefox and a phone's touch were walked only by the specs.

## Findings

Every finding below was verified. Should-fixes first.

| ID | Severity | Finding | Fix |
| --- | --- | --- | --- |
| X-1 (A-2) | should-fix | The state route's answer for the open chart was `private, max-age=60` for a signed-in shopper too, whose view holds the width remembered from their saved builds | Kept for a visitor alone (9919679aa, D-4254); `ChartAheadTest::test_a_signed_in_shoppers_answer_for_the_chart_is_not_kept` |
| X-2 | should-fix | `docs/SECURITY.md`'s ten v1.15.0 lines were still "Planned" | Written from the diff, gate 50 green (683ad86e2) |
| X-3 (A-4) | should-fix | A `cbuild[_board]` product not on the kit's shelf emptied the width question and cleared any width picked | A product with no deck on the shelf is no product (e1e3ec760, D-4256); `AloneBoardTest`, `ArtworkStartTest` |
| P-1 (A-3, U-7) | should-fix | `AloneBoard` wrote the width buttons' words and stock rule again beside `WidthQuestion` | `Front\BuilderView\WidthButton`, one home (af4274492, D-4260) |
| P-2 | should-fix | A shelf's cards, in stock then sold out, in three homes | `NamedParts::looks()` used by `AloneBoard` and `NewWidth` (af4274492) |
| U-6 | should-fix | The suggested privacy text said the builder asks who a board is for, gone since 1.14.0 | In the past tense, in English and French (2fbbb5320, 000dcdf9a, D-4257); `PolicyWordsTest` |
| A-1 | should-fix | `decodeURI()` on an address with a lone `%` threw, so no later move changed the address or the history | Compared without a decode that throws (96a02d8e0, D-4263); `sizing-entry.test.ts` |
| F-1 | should-fix | The board's moves eased by a curve of their own, not `--cbuild-ease`, which a theme may set | `play()` reads the property (96a02d8e0, D-4264); `motion-moments.test.ts` |
| T-1 | should-fix | width-first's "soon" pass held no route, so on a fast site it never ran its race | The route held until the second Escape (615b2166b, D-4265) |
| T-2 | should-fix | `covers.ts` said axe fails a control the bar covers wholly; axe passes it as obscured | The claim corrected, a support case added (702f8389b, D-4266) |
| U-1 | should-fix | The right-to-left run timed out on a drag that began while the editor's answer was still coming | The upload waits for the answer drawn (67ca35082, bb17769f3, D-4253) |
| U-4 | should-fix | The update from each supported release not yet run for the tag | `npm run upgrade:all -- --release`: 1.0.0, 1.2.0, 1.7.0, 1.8.0, 1.10.0, 1.13.0 and 1.14.0 each update to 1.15.0 with their data |
| A-5 | should-fix | `docs/BENCHMARK.md`'s v1.15.0 section empty | Written from run 52837836624 |
| S-1, S-3 | should-fix | M25's plan lists and `A11Y.md`'s 1.15.0 section still the plan's | d81e08d36 |
| P-3 to P-7, A-6, A-7, U-2, U-3, T-3 | minor | A clamp in two homes, two shared msgids, error codes as literals, the store's config in `ChartAhead`, two "only these fields", two classes named `ChartAnswer`, a state built three times, a list joined by hand, raw numbers in Site Health, a test table twice | cb997e1d2, 13fc92542, 6ac6e30dc (D-4258, D-4259) |
| F-2 to F-8 | minor | A dead time, an abort written three times, `go()` at its ceiling, two predicates repeated, a dialog's look twice, two muted greys, the editor's selector in four files | 96a02d8e0, 97f1d0c48, 843b304b0, 9e75cca7c (D-4267, D-4269: the script line to 15,640 B, Zach's call) |
| T-4 to T-6 | minor | A loop with no count, a seeded walk that an always-centre fill passed, Vitest not requiring an assertion | 702f8389b, 426aed812 (D-4268) |
| U-5, A-9, S-2, S-4, S-5 | minor | The deprecations for 1.16.0 unlisted, the chart's history mark and cache missing from PRIVACY.md, the readme, a decision's test name, #435's changelog line | 6063dffc3, 683ad86e2 |
| A-8, U-8, F-9 | refuted | The Build tab's switch name (D-4241 keeps it), and a third front finding the verifier disproved | None |

## The walkthrough

Taken on `m25-ux3` at 386bcaf21 (`docs/reviews/M25/README.md`): W1, Add artwork to this board with no width chosen lost its deck (should-fix, D-4247); W2, the phone's first screen still two lines in French (D-4250); W3, chips from two groups touching (minor, D-4251). Each was fixed with its test before the audit.

## Counts

| Read | Should-fix | Minor | Refuted |
| --- | --- | --- | --- |
| Diff audit and spec review | 6 distinct | 9 | 1 |
| Security (X) | 2, X-3 shared with the diff | 1 | 0 |
| `src/` (P) | 2 | 5 | 0 |
| `assets/src` (F) | 1 | 7 | 1 |
| Testing (T) | 2 | 4 | 0 |
| Internationalisation and upgrades (U) | 4, U-7 shared with P-1 | 4 | 1 |
| **The pass, distinct** | **15** | **27** | **3** |
| The walkthrough | 1 | 2 | |

## Earlier audits' open items

1.14.0's "Open after the tag", one by one:

| Item | At 1.15.0 |
| --- | --- |
| #95, the canary red on `domutils` | The weekly canary's last run, 28 December on fc03bb17a, came before 1.14.0's fix merged, and failed on the same step; the only open alert now is a moderate one (`minimatch`, #439). Open until the next green canary |
| The manual screen-reader pass (D-4168) | Still owed; waits on Zach's sign-off of the final UX. Open |
| Not walked by hand: #419 to #421, WebKit, Firefox, a phone's touch drag, a refunding gateway | M25's walkthrough walked what #419 to #421 became (#424, #427, #425, #426) in Chromium at desktop and phone widths. WebKit, Firefox, a phone's touch and a refunding gateway are walked by the specs only. Open |
| Internationalisation and upgrades read whole | Read whole at 1.15.0. Closed |
| The signed manifest | As before. Open |

## Open after the tag

| Item | Status | Owner | When |
| --- | --- | --- | --- |
| The manual screen-reader pass (D-4168) | Owed | Zach, then a tester he arranges | After the final UX |
| Not walked by hand: WebKit, Firefox, a phone's touch drag, a refunding gateway | Open | Lead | The next milestone's walkthrough |
| The builder's script at its line, 0 B left | Open | Lead | The next change to the script finds savings or asks |
| The DRY read of `src/` split by area | Due | Lead | 1.16.0 |
| Dependabot's #439, `minimatch` (dev only, moderate) | Open | Lead | Merged on green after the tag |
| #95, the canary | Open | Lead | Closes on the first green canary |
| The signed manifest | As before | Zach | Open |

## For Zach

- As found, the audit scored 1.15.0 at 101.5 of 120, against 87.5 for 1.14.0. No blocker; 15 should-fixes, each in one place. The one that mattered most was X-1: a signed-in shopper's chart view could be kept by their browser for a minute, with the width remembered from their saved builds.
- Every verified finding is fixed, minors included. F-8 took your raise of the builder's script line to 15,640 B (D-4269).
- After fixes: 115 of 120, the lead's score, not a fresh reviewer's.
- The manual screen-reader pass still waits on your sign-off of the final UX (D-4168).
