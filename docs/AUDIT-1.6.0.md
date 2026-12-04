# Release audit: 1.6.0

The whole codebase at 61760c08, the landed M16 stack, 2 December 2026. As D-1091 asks, the audit read the whole tree, not the milestone's diff. It ran in 14 scopes, split by dimension and by area. Each auditor had a fresh context, the code and the rules, and no milestone review. Each scope's findings then went to a second fresh agent told to disprove them from the code. Where the two disagreed, the verifier's verdict and severity stand. A finding the verifier confirmed is listed at its severity. One it could not settle is marked "plausible". One it refuted is in the appendix with the reason, so it isn't raised again. Findings keep their scope's number (S1-1 to S14-14), so milestone 17 can cite them.

There are no blockers, so nothing was fixed before the tag. D-1091 sets the bar: only security, data loss or a broken update holds the tag. Every should-fix and minor below is milestone 17's (1.7.0), which builds nothing else. The owner of every open finding is milestone 17, and its date is 2026-12-02. Three release documents the audit found owed were written before the tag (S7-2, S9-9, S12-6).

Each dimension's verdict is the code's as it stands at 61760c08, by AUDIT.md's rules: **Fail** where a should-fix stands. D-1091 is Zach's written deferral of each to milestone 17, so no Fail holds the tag.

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
- [Findings](#findings)
- [For Zach](#for-zach)
- [Open items carried from 1.0.0](#open-items-carried-from-100)
- [Coverage](#coverage)
- [Appendix: refuted findings](#appendix-refuted-findings)

## How it was run

| Scope | Dimensions | Area |
| --- | --- | --- |
| 1 | DRY and SOLID | `src/Domain` |
| 2 | DRY and SOLID | `src/Service`, `src/Repository`, `src/Install`, `src/Port`, `src/Support`, `Container.php`, `Plugin.php` |
| 3 | DRY and SOLID | `src/Admin`, `src/Front`, `src/Rest`, `src/Cli`, `src/Abilities`, `src/Health`, `src/Updates`, `src/Privacy`, `src/Hooks` |
| 4 | DRY and SOLID | `src/Cart`, `src/Order`, `src/Adapter` |
| 5 | DRY and SOLID | `assets/src/builder`, `assets/src/types` |
| 6 | DRY and SOLID | `assets/src/admin`, `assets/src/cart`, `templates/`, the stylesheets |
| 7 | Anti-patterns, Security | Every request entry |
| 8 | Security | Every output and storage path, and the updater |
| 9 | Privacy, Accessibility | Everything stored, sent, logged and exported; every screen's keyboard, focus, names and announcements |
| 10 | Internationalisation, SEO | Every string, plural, unit, number, date and money path; RTL; the POT and fr_CA; the builder page's robots and canonical |
| 11 | UX and content | Every shopper- and owner-facing message against P1 to P12, W1 to W9 and the copy rules |
| 12 | Performance, Resilience | Queries, caches, asset loading, the 3D and AR chunks; every failure path |
| 13 | Testing, Upgrades and compatibility | Mocks and shims, rules with no test, the public API, schema and meta against every release a shop can update from |
| 14 | Open items | Every open item of `AUDIT-0.9.0.md` and `AUDIT-1.0.0.md` |

The measures each scope ran first, quoted from its report:

| Measure | Result |
| --- | --- |
| `composer gates` | "Gates: clean." "Gates self-test: 95 snippets, each rejected by its gate (and the clean one passed)." "Release plan self-test: 13 cases." "ShellCheck 0.11.0: 75 scripts clean." "Changelog fragments: 34 read." |
| `composer lint` | Exit 0. 44 `phpcs:ignore` lines name an escaping or prepared-SQL sniff, and each was opened and checked against the code it covers |
| `composer analyse` | Level 10 on the domain, "129/129 … [OK] No errors", with no `@phpstan-ignore`; level 9 on `src/`, "422/422 … [OK] No errors" |
| `composer arch` | "Violations 0, Skipped violations 0, Uncovered 0, Allowed 4513, Warnings 0, Errors 0" |
| `composer test:coverage` | "OK (2655 tests, 17227 assertions)"; "100.00% (2159/2159) in src/Domain"; "Branches in src/Domain: 2149 of 2149." |
| `composer api:check` | "API surface: 327 items match the snapshot, docs/HOOKS.md and CHANGELOG.md." Since v1.5.0: 7 items added, 0 removed |
| Gate 27, the size gate | Exit 0, only through `tools/size-allowed.txt` (D-1062) |
| `node tools/duplication.mjs` | "Duplication: 19 clones, 0.33 % of 79469 lines (weak mode), as the baseline." |
| `npm run budget` | Every line ok: `view.js` 11,329 B of 15,360 B; styles 8,519 B and 8,514 B of 10,240 B; `three.js` 146,282 B gzipped of 204,800 B; with `ar.js` 158,692 B; `qr.js` 3,750 B; the admin's heaviest page 134,332 B of 174,080 B |
| ESLint, Stylelint, Vitest | Exit 0, exit 0; 449 tests in the builder's suites and 488 in the admin's and cart's, all passing |
| `msgfmt --check --statistics` on fr_CA | "1280 translated messages." `msgcmp` against the POT: nothing missing |
| `npm audit --omit=dev`, `composer audit` | "found 0 vulnerabilities"; "No security vulnerability advisories found." The full `npm audit`, dev tree included: "9 vulnerabilities (2 moderate, 7 high)" (S14-13) |
| `composer test:benchmark` | "OK (1 test, 108 assertions)" |
| Not run by the auditors | `composer test:coverage:all`, `composer infection`, `npm run mutate:js`, `npm run upgrade:all`, the integration suites, Playwright and Lighthouse: each needs wp-env or hours, and the auditors started no site. The integration benchmarks and Lighthouse were run for the tag and are in BENCHMARK.md's v1.6.0 section |

## 1. DRY and SOLID

| Rule | Evidence |
| --- | --- |
| One fit engine in `src/Domain`, which every caller asks | Held, with one recorded exception. `FitEngine.php:85-145` decides fit, and `Asking`, `BuildValidator`, `ChangePlanner`, `ClosestPart`, `Recommender`, `SizePicker`, `Swapper`, `ReadyBuilds` and `SavedCheck` call it. `RiserClearance.php:78`, `:107` make Block findings of their own (D-245), while its docblock says it decides nothing about fit (S1-7). `SavedCheck` tests stock against the slot's units, not the engine's R7 quantity, so it calls sold out a part the cart sells (S1-1) |
| The browser never decides fit or price | Held. The store is locked (`view.ts:2822`). `cart.ts:42-57` sends IDs and the assembly choice. `cart/lines.ts` shows the server's role and name. At a press the store copies display rules the server's answer then overwrites (S5-2, D-356) |
| One price path | Held for every price shown. What a part costs a build is worked out again, undiscounted, in `Swapper::cost` and `ReadyBuilds::cost`; `BuildSwaps` re-prices each swap before it is offered (S1-2). `motion.ts:426-447` formats the count's in-between frames (D-257, S5-13) |
| One template per piece | Held in the main. `bar.php:20-33` clones `picture.php`'s board, which no width shows (S6-3). `step.php` writes the card head twice (S6-4) |
| The admin's React drawn from one PHP field description (D-830) | Broken. Each Build tab card and the Settings tab are described twice, by hand (S3-1, S6-6). The Spec tables list draws its own DataViews (S6-1, D-641) |
| Each rule, constant and message has one home (D-1085) | Broken. Stock (S1-1), R4's figures (S1-3), the sized-by table (S1-4, S3-2), rounding (S1-5), the assembly choices (S2-5, S2-6), the positive-ID pattern in six places (S2-14), the named-size format (S3-3), "a thing to fix" (S3-4), the spec-writer sentences (S3-6), the change sentences (S3-11), the slot label on an order (S4-1), coupon exclusion (S4-2), the bar's covered lines (S5-4) |
| A class or module with one job | Broken. `Shelf` (S1-6), `KitEditor` (S2-1), `IndexJobs` (S2-16), `BuildCart` (S2-23), hook classes with logic (S3-9), `ShowHooks` (S4-4), `WooKits` (S4-5), `view.ts` with 22 module-level variables (S5-1) |
| Gate 27: a class 600 lines or less, a method 60 or less | Green only through `tools/size-allowed.txt` (D-1062): `BuilderView` 2,787 lines, `StateAnswer` 1,214, `KitEditor` 1,153, `PartSpecsPanel` 1,142, `Words` 814, `Field` 770, `WooKits` 780, `Container` 757, `SettingsPage` 702, `SpecTablesScreen` 696, `CheckScreen` 688 (S3-8, S14-1, O11). Gate 27 reads PHP alone: `view.ts` is 2,823 lines and `stage()` one 710-line closure (S5-1) |
| jscpd against its baseline (D-1033) | Held: "19 clones, 0.33 % … as the baseline". The gate does not read `templates/`, which hold 6 clones in 3,121 lines, 1.57 % (S6-9) |
| Dependencies through interfaces; no static state | Held in the domain (no `static $`). `FitEngine::standard()` is built at 9 service call sites (S2-22); `PageTitle::$asking` is static (S3-32); the price context is a static on the cards adapter (S4-7) |

**Verdict: Fail.** 45 should-fixes in the six DRY and SOLID scopes, among them the stock rule that disagrees with the cart (S1-1) and the coupon exclusion copied from WooCommerce (S4-2).

## 2. Anti-patterns

| Rule | Evidence |
| --- | --- |
| No logic in hook callbacks | Broken. `SavedBuildHooks.php:425-507` holds Undo's rules and its 15-minute window (S3-9, S7-6). `PriceHooks::barred()` copies WooCommerce's coupon exclusion (S4-2). `OrderHooks::kit()` gathers the snapshot inside a callback (S4-17) |
| No SQL on WordPress's or WooCommerce's tables; products and orders through CRUD | Held: gates 1, 1b, 1c and 22 are clean. `ProductMetaRepository.php:98` joins `wp_postmeta` to `wp_posts` beyond D-202's priming, and AUDIT.md:98 names no exception (S14-6) |
| No unbounded query, no query in a loop | Broken in places. The import's preview plans every row with a lookup and two kit reads each (S2-4); `holdsTo()` asks one term query per slug (S12-4); one SKU lookup per row (S4-16); `CheckScreen::mayEdit()` reads up to 100 products unprimed (S14-5); `WooKits::forget()` one post per ID (S12-12). The Spec tables list's query per chart is D-800's recorded choice (S12-5) |
| No large autoloaded options, no transients used as storage | Held. The rate limit's transient rows are D-112's; the Build tab's refused draft is D-108's |
| No `admin-ajax`, no jQuery on the front end, no inline data scripts | Broken once. `StartButton.php:56`, `:214` add the plugin's own jQuery on a variable kit's product page, and no decision records the exception (S7-5, S3-10). No `wp_ajax_` hook anywhere |
| No WooCommerce internals | Held: a grep for `Automattic\WooCommerce\Internal` in `src` is empty |
| No `date()`, `time()` or `NOW()` | Held: gate 3 is clean. Gates 1 to 3 do not read `templates/` (S8-4) |
| No remote request but the updater | Held: gate 5 is clean. The QR code is drawn in the browser |
| No `catch ( Throwable )` that swallows | Held. `BuilderPage.php:226` logs hourly. The state route catches only `InvalidMoney` (S12-9) |
| No `!important`, no IDs, no leaking styles | Broken against AUDIT.md:98's "None of these, anywhere": `BuildTab.php:110`, `:116`, `SavedBuildHooks.php:81` and `PageHooks.php:57`, each overriding WooCommerce with its reason in a comment (S3-23, S14-6, O15) |

**Verdict: Fail** (S3-9, S4-2).

## 3. Security

| Rule | Evidence |
| --- | --- |
| A capability and a nonce on every change, tested allowed, without the capability and without the nonce | Held for every state-changing entry (scope 7's E5 to E13). Tests: `SettingsPageTest::test_who_cannot_manage_woocommerce_saves_nothing`, `::test_without_the_forms_nonce_nothing_is_saved`, `SpecTablesScreenTest:399`, `ImportScreenTest:750`, `CheckScreenTest:535`, `BuildTabTest:364`, `:1389`, `PartSpecsPanelTest:579`, `LayerImageFieldTest:346`, `PartRankTest:252`, `WorkshopTest:336`, `SavedBuildsPageTest:203` |
| The state route is public and read-only | Held. `StateRoute.php:169` (GET only), `:172` (`__return_true`), `:185-267` (patterns, `maxProperties`, `additionalProperties: false`, limits), `:314-325` (429 with `Retry-After`), `:466-471` (`no-store`). The tally's race is D-112's (S7-3, refuted) |
| Nothing from the browser is trusted | Held for the cart: `BuildCart::consider` (`:91-127`), `CartHooks::priced` (`:247-255`), `PriceHooks::price` (`:84-100`). Broken for saving a build: `SavedBuilds::save()` never asks whether the kit is public, so a signed-in customer can save, list and compare a build of a draft, private or password-protected kit (S7-1) |
| Saved builds are their owner's alone | Held. Every statement in `SavedBuildRepository` is scoped by `user_id` and UUID; the insert is `INSERT IGNORE` on the UUID's key; Undo checks the user (`SavedBuildHooks.php:396`) |
| Sanitised in, escaped late | Held. All 32 templates were read whole; every dynamic value goes through `esc_*`, `wp_kses` with a named list, or a directive the HTML API escapes. JSON in scripts carries `JSON_HEX_TAG` and `JSON_HEX_AMP` (`Mount.php:44`, `Table.php:498`, `spec-tables.php:46`) |
| SQL prepared, `%i` for identifiers, LIKE escaped | Held: every statement in `src/Repository` and `src/Install`. The gates that would catch a slip do not read `templates/`, and `tickets.php:46` already calls the banned `wp_sprintf()` (S8-4) |
| Generated files named by hash, only for validated builds, from a capped queue | Held. `Composition.php:101-114`; `ComposedPictures.php:485-490`; temporary name, then rename (`WpPictureFiles.php:111-121`). S7-1 lets a hidden kit's build be queued |
| Image libraries never guess the type and are never handed a huge image | The type is read from the file's bytes and Imagick is given its coder (`WpLayerFile.php:155`, `:172`); no SVG anywhere. Layer images are decoded with no pixel cap, but only a file staff chose reaches them (S8-1) |
| CSV limits, dry run, formulas neutralised | Held. `SpecImport::read` (`:151-169`), `RequestUploads.php:48-57`, `Csv::FORMULA` |
| The updater: HTTPS, no redirect, the zip's SHA-256 | Held. `HttpManifestSource.php:77-91`, `Manifest.php:61-102`, `Updater.php:208-236`, `UpdaterTest`. A zip an earlier `upgrader_pre_download` filter returns is not hashed (S8-2). The manifest is not signed (S8-3, for Zach) |
| Supply chain | Held for what ships: `npm audit --omit=dev` and `composer audit` are clean; `lean-qr` 2.7.4 is pinned exactly, with its licence. The dev tree has 9 advisories, so the weekly canary's `npm audit --audit-level=high` should be red (S14-13) |
| SECURITY.md walked before the tag | Closed before the tag (S7-2): the v1.6.0 line under A01 to A10, written on 2 December. The walks from v1.1.0 cite lines that have drifted (S14-3, O17) |

**Verdict: Fail** (S7-1).

## 4. Privacy and data handling

| Rule | Evidence |
| --- | --- |
| PRIVACY.md lists everything stored | Held against `Support\Options` and every write in `src/`, with four lines out of date: `:131` "an hour at most" for a waiting import (S9-4), `:134` without `unsized` (S9-5), `:111` without the 15-minute drop (S14-12), and `:86`'s 48 hours, which is 7 days for a signed-in customer in WooCommerce 11.3.1 (S9-1) |
| Personal data is saved builds alone; logs hold no names, emails or addresses | Held in the code: all 16 log calls were read, and their contexts hold IDs, codes, UUIDs and exception messages. The automatic test AUDIT.md:148 names does not exist (S9-3, S13-2) |
| An exporter and an eraser; policy text; a deleted account's builds deleted | Broken in part. The exporter leaves out each build's saved prices and currency (S9-2). The eraser leaves the Undo copy in the session and reports nothing retained, and Undo can put an erased build back within 15 minutes (S9-1, O18). A deleted account's session row goes with it |
| Share links hold no customer | Held. `shareable()` (`view.ts:1620-1628`) is the server's link; the QR code is `qr( state.ar.link )` |
| No cookie of its own; nothing sent to anyone | Held. No `localStorage`, `sessionStorage`, `indexedDB` or `document.cookie` in `assets/src`; `builder.spec.ts:2342`; `cbuild:ar` sends kit, mode and outcome alone |
| Off by default | Held. WebXR never asks for `camera-access` (`ar.spec.ts:503`) |

**Verdict: Fail** (S9-1, S9-2, S9-3).

## 5. Accessibility

| Rule | Evidence |
| --- | --- |
| Native radios in a fieldset; focus to each step's heading; one polite status region from the start; an error summary that takes focus | Held. `step.php:130`, `:154`; `builder.php:21`; `view.ts:450-563`; `errors.php:11` |
| Distinct names on every control | Held in the builder ("Choose %s", "Change %s", "Start from %s"). Broken on the admin's fixed sets, where every row's arrows are "Move up" and "Move down" (S9-7). Minor: two no-JS buttons named "Apply" (S11-13), and a name holding `$&` mangled by `String.replace` (S6-7) |
| The phone bar never covers the focused control (2.4.11) | Held (`view.ts:2154-2205`). One admin path focuses without scrolling (S9-13, plausible) |
| Targets of 24 px or more | Held (`--cbuild-target: 2.75rem`; the AR overlay's 44 px). axe's `target-size` is quarantined on a variation's Part specs under issue #22, closed on 14 November (S9-6) |
| Every drag has a button | Held: 3D Turn and Zoom, WebXR's turns, the admin's moves |
| Focus returns after a change | Held for the QR dialog, AR and 3D failures and WebXR's end. WebXR's start moves no focus into its overlay (S9-8; whether its first line is read is plausible). A kit's Build tab opens two media modals on one press (S6-2) |
| Each announcement made once, never missing | A second Copy link or camera refusal says nothing (S9-11) |
| Reduced motion | Held (`motion.ts:79`; `stage.ts:517`, `:845`) |
| Every admin screen complete by keyboard and passing axe | Held: 102 axe call sites, one exclusion (core's links on the Plugins row) |
| A scripted screen-reader pass before every release, by someone who didn't write the code | Owed for 1.0.0 to 1.6.0; only 1.0.0 was waived in writing (D-291) (S9-10, S14-10, O2, for Zach). A11Y.md's 1.6.0 section, step 19 and results row: closed before the tag (S9-9) |

**Verdict: Fail** (S6-2, S9-6, S9-7, S9-8, S9-10).

## 6. Internationalisation

| Rule | Evidence |
| --- | --- |
| Every string through the text domain | Held: PHPCS's I18n sniffs, a tokenizer scan of every template, and the block editor's `__()` |
| `_n()` for counts | Held, but for "Show %s more" (`BuilderView.php:1280`, `:1308`, S14-4, which AUDIT-1.0.0 called fixed) and three counts in one sentence in `SpecsCommand` (S3-25) |
| Numbered placeholders with translator comments | Broken: 35 POT entries carry no `#. translators:` line, and one comment lands on "Add a slot" (S10-3) |
| No sentence built from pieces | Held with notes: `ShowHooks.php:276`, `:278`, `:345` concatenate (S4-15); `__( 'a part' )` fills a sentence's slot (S11-10); whole sentences joined with a space (S3-18) |
| The domain returns codes | Held: gate 11 is clean |
| Numbers, units, prices | Held: 90 `number_format_i18n` call sites, the unit patterns, `wc_price()`. The admin shows "po" after an inch field and the parser refuses "8,25 po" (S10-9). Names sort byte by byte, so "Élan" follows "Zero" (S1-15) |
| Dates through `wp_date()` | Held. The export's UTC form is D-222's (S10-10, refuted). The no-JS Spec tables list prints `read_on` raw (S6-24) |
| The state route answers in the page's language | Broken once: the 429 refusal is worded before `switch_to_locale()` (`StateRoute.php:318-329`, S10-4) |
| Orders store keys; labels drawn when shown | Broken: `OrderHooks.php:348-349` stores translated keys and values, so a bilingual shop's order screen misreads them (S10-5) |
| Logical CSS and RTL | Held. The gutter maps the inline start to `--wp--style--root--padding-left` in either direction (S10-11) |
| fr_CA complete and correct | Held: 1,280 translated, 0 missing, 0 stale, no real placeholder mismatch. `composer i18n:check` was green at this commit: "i18n: 1280 strings, the POT current, 1 translation(s) complete". Typography and header notes: S10-6, S10-7, S10-8 |

**Verdict: Fail** (S10-3, S10-4, S10-5).

## 7. SEO

| Rule | Evidence |
| --- | --- |
| The clean page indexable, its own canonical | Held. `SeoHooks.php:65-118` acts only with `cbuild` in the address; `BuilderSeoTest::test_the_clean_builder_page_is_indexable_with_its_own_canonical`; `builder.spec.ts:657-672` |
| One H1 | Held (`builder.php:35-37`) |
| The intro and the first step's options in the HTML, with names, prices and links to each part's page | Broken. The deck step asks the width first and lists no decks, and an in-stock card's page link is hidden (`BuilderView.php:1959-1961`, `step.php:130`, `:182`). D-241 never records this departure from SPEC.md:656 (S10-1, for Zach) |
| States reached by GET forms; links into states `nofollow` | Held. Every builder form is `method="get"`; every state link carries `rel="nofollow"` |
| State pages `noindex, follow`, canonical to the clean page | Held for core and Yoast. Rank Math removes every `wp_robots` filter and prints its own (`class-head.php:81-84`, `:228-232`), so every `?cbuild[…]` address is indexable there; SEOPress and AIOSEO are unchecked; D-200's claim is unbacked (S10-2) |
| No robots.txt Disallow | Held |
| The kit out of the catalogue, search, feeds and sitemaps, with no product markup | Held. `KitProduct.php:69-97`, `KitVisibility.php:72-106`, `KitHooks.php:46-51`, `KitHiddenTest` |
| Lighthouse SEO | Held: CI's Lighthouse job passed on 75b367d0 with 0.9 or more (BENCHMARK.md, v1.6.0) |

**Verdict: Fail** (S10-1, S10-2).

## 8. Performance

| Rule | Evidence |
| --- | --- |
| The state route's p95 under 80 ms, 500 candidates, cold and warm | Held without a persistent cache: lane 3 at 75b367d0, quiet, the step 72.1 ms cold (44 queries) and 60.3 ms warm, a move with the 3D view on 76.5 ms cold (BENCHMARK.md, v1.6.0). With Redis it has not been timed since 1.0.0 (O21) |
| A seven-part build added under 300 ms | Held when last measured (v1.4.0: 42.0 ms, 58 queries) |
| A fixed number of queries per page and route | Broken: one term query per slug on a slot narrowed by an attribute (S12-4); the import's preview (S2-4); the Spec tables list's query per chart, by D-800 (S12-5) |
| Script, style and chunk budgets | Held (`npm run budget`, above) |
| LCP 2.5 s, CLS under 0.1, TBT under 200 ms | Held: CI's Lighthouse job passed on 75b367d0 |
| The composed picture made off the request | Held: `ComposedPictures::ask()` only queues, capped at 50 and 10 from pages |
| Nothing on pages without a builder | Held for files. The Start button reads and validates every kit on every product page (S12-7) |
| The 3D and AR chunks within budget and loaded on press | Held: `import()` in `rise()` (`view.ts:2015`); AR's from the 3D chunk |
| Caches invalidated by the right hooks | Held. A brand or attribute term edit drops every row in every price context (S12-3); price contexts are never purged (S12-10) |
| What boots | Held per scope (D-067); the migration machinery and the CLI's graphs are built eagerly (S12-8) |
| BENCHMARK.md updated each milestone | Closed before the tag (S12-6): the v1.6.0 section and v1.5.0's quiet rerun, written on 2 December |

**Verdict: Fail** (S2-4, S12-4).

## 9. Testing

| Rule | Evidence |
| --- | --- |
| The domain's floors | Held: "100.00% (2159/2159) in src/Domain", "Branches in src/Domain: 2149 of 2149" |
| 95 % of `src/`, Infection, StrykerJS | Not run by the auditors. The floors are held in config (`minMsi` 100 and 98; Stryker `break: 98`, whose comment still says 95 %, S13-10). Infection leaves out all of `Admin/BuildTab`, about 1,400 lines of pure classes among them (S13-3) |
| The invariant over seeded builds | Held (`InvariantTest.php:33`, `:83`). `SavedCheck`, `Swapper` and `RiserClearance` are outside it, and `SavedCheckTest.php:74-81` pins the wrong stock rule (S1-1, S1-7) |
| Contract tests against the JSON Schema | Held for the route. The store reads 12 shapes the schema doesn't describe, through casts (S5-3) |
| Only ports mocked; no shim in the domain; shims match WordPress | One `createMock` in the tree, of a port. Three shims differ from WordPress (S13-13) |
| No flaky retry | Held: `retries: 0` |
| Every test asserts something | Broken once: `WooPartCardsTest.php:290` `assertTrue( true )` (S13-7). Vitest passes with no tests (S13-8) |
| Log lines hold no email or IP address, checked automatically | No test (S9-3, S13-2) |
| No shop's name in the code | No gate, and `PageTitle.php:67`'s translators' comment puts "Skatehouse" in the POT (S13-9) |
| The gates cover what they claim | Gates 14 and 15 skip `three/index.ts` and `three/ar/index.ts` (S5-5); gates 1 to 3 skip `templates/` (S8-4); jscpd skips `templates/` (S6-9); a quarantine outlived its issue (S9-6) |

**Verdict: Fail** (S9-3, S9-6, S13-3, S5-5, S6-9).

## 10. Upgrades and compatibility

| Rule | Evidence |
| --- | --- |
| Every public item in HOOKS.md with `@since`, matching the snapshot | Held for 327 items. The 14 Catalogue check codes HOOKS.md lists are outside the snapshot (S13-6) |
| From 1.0, removing something public needs a deprecation first | Not enforced: `api:check` compares with the committed snapshot alone (S13-4). Nothing was removed from 1.5.0 to 61760c08 |
| REST answers only gain fields | Held: `review.banner`, `review.shares`, `three.ar` and `three.veiled` added |
| Settings and meta keys never renamed | Held: the `options` and `meta_keys` groups equal 1.5.0's |
| Rollback one minor | Held: `RollbackTest` against 1.5.0's schemas; every fixture equals 1.5.0's |
| The update from every earlier tag | Held by decision: the support floor is unset, so `npm run upgrade:all` runs 1.5.0 alone (D-549), and no migration changed. The update runs' order holds no build (S14-8, O7) |
| Migrations small, ordered, idempotent, locked, batched | Held (`MigrationRunner`, `MigrationRepository`, the race test). The renditions migration ignores its cursor (S14-2, O6). No test asks the shop while a migration runs (S13-12) |
| Uninstall below the floors | Broken: `Uninstaller.php:149` types a closure `mixed`, which throws on PHP 7.4 for any user with block editor preferences (S13-1). CI's `php -l` list misses two files `uninstall.php` loads (S13-5) |
| Floors, headers, compatibility declared | Held: `WC tested up to: 11.3`, pins 11.3.1. AUDIT.md:271 still says 11.3.0 (S13-11) |

**Verdict: Fail** (S13-1, S13-4, S14-2).

## 11. Resilience and error handling

| Rule | Evidence |
| --- | --- |
| The render is a boundary that logs and says "This builder isn't available right now" | Held for a throw (`BuilderPage.php:226-247`). A published kit whose settings don't read renders nothing, after the theme's title and form were removed (S12-1) |
| Without WooCommerce or below the floors: nothing hooked, a notice | Held (`creative-skateboard-builder.php:40-70`) |
| Typed exceptions become `WP_Error` with codes | Partly: the route catches only `InvalidMoney` (S12-9) |
| The route fails, is slow or is overtaken | Held: the form submits (`navigate.ts:299-302`), pending after 300 ms, a stale answer dropped, a slow one given up at 10 s |
| Data drift re-checked on every use | Held (`WooKits::picked()`, `BuildState::found()`). Reopening a saved build misreports stock (S1-1) |
| Jobs idempotent, retried, failures logged | Held for the index and migrations. A picture that fails to draw is logged and the job ends complete (S12-2); a preset tile queues pictures on a host with no image library (S2-3) |
| Failures in Site Health and the Catalogue check | Broken for pictures (S12-2). Site Health, the Catalogue check and WP-CLI count "things to fix" three ways (S3-4). A wheel photo's refusal reaches nobody (S1-11) |
| A failed chunk, no WebGL 2, a lost context | Held (`view.ts:2013-2057`, `stage.ts:662`). A throw in WebXR's set-up leaves the session running (S5-11) |
| A full disk or failed write serves no half file | Held: temporary file, then rename |
| Concurrent saves | Held: saved builds count and insert in one statement; migrations take an atomic lock |

**Verdict: Fail** (S12-1, S12-2, S2-3).

## 12. UX and content

| Rule | Evidence |
| --- | --- |
| The copy rules | Held: gate 8 is clean; in 1,280 strings, 0 em dashes, 0 exclamation marks, 0 banned words, sentence case throughout |
| P1 to P12, W1 to W9 | Held, with notes: the ready-build naming (S11-4), a step with nothing to offer (S11-12), two "Apply" buttons (S11-13) |
| An error names the problem and the fix | Broken in places. A held build at checkout says "remove it … then build it again" beside Edit build (S11-7); a preset refusal names "rule R3", which the tab never shows (S11-3); a CSV set size of 0 is "not a value this column takes" (S3-6). Minors: S11-2, S11-8, S11-9, S11-16 |
| What the copy says is what the code does | Broken. The Build tab says a preset's tile "says so" when the preset is hidden (S11-1); the note under Never assembled reads "Never leaves out assembly" (S11-5); a currency failure reads "The shop no longer sells this kit." (S3-12) |
| One name for one thing | Broken (minor): S11-4, S11-14, S11-20 |
| Empty states say what to do next | Mostly held. My builds' empty state has no link to a builder (S11-21) |
| Destructive actions confirmed or undoable | Held: chart delete, saved build delete with Undo, slot removal, the import's dry run |
| The hallway test | Owed (O4) |

**Verdict: Fail** (S3-6, S3-12, S11-1, S11-3, S11-5, S11-7).

## Findings

Counts after verification, by finding number: **0 blockers, 73 should-fix, 141 minor, 18 refuted**, of 232 raised. Three should-fixes were closed before the tag, so 70 are open. Three pairs are one defect seen from two scopes (S9-3 and S13-2, S9-10 and S14-10, S9-1 with S14-11), so the open findings come to 68 distinct should-fixes and 140 distinct minors. Plausible, not settled: S3-13, S3-16, S9-13 and the announcement half of S9-8.

### Blockers

None. The verifiers weighed four against AUDIT.md's blocker list and kept each a should-fix: S4-2 (a copied rule that decides money, but only with a third-party exclusion or a nested category), S7-1 (unreleased merchandising, not personal data), S10-1 (a requirement unmet, but the fix is Zach's choice) and S13-1 (no data lost, and it needs a host moved below PHP 8.0).

### Should-fix

Ranked: first what a shopper or an owner can hit, then the tests and gates, then duplication and size. Owner: milestone 17 (1.7.0), every row.

| # | Dim. | Finding (file:line) | Why it matters | Smallest fix | Test or gate | Owner | Date |
| --- | --- | --- | --- | --- | --- | --- | --- |
| S1-1 | 1, 9, 11 | `Saved/SavedCheck.php:70`, `:79-80` test stock against the slot's units; the engine's rule is the R7 quantity (`Option.php:58-60`, `BuildValidator.php:68-72`). `ReadyBuilds.php:98` hard-codes `covers( 1 )`. `SavedCheckTest.php:74-81` pins the wrong rule | A reopened saved build with one pair of trucks, or fewer than eight bearings, left calls the part sold out and replaces or empties it, though the cart would sell it | Take availability from the engine's option in `SavedCheck::of` and its pool; correct the test; have `ReadyBuilds` ask `FitEngine::quantity` | An `InvariantTest` case: a pick `SavedCheck` marks `sold_out` is one `BuildValidator` refuses | M17 | 2026-12-02 |
| S9-1 | 4 | `Front/SavedBuildHooks.php:425-446` keeps a deleted build in the session; `restore()` (`:394-417`) checks only the UUID, user and age; `PrivacyHooks.php:173-182` `erase()` leaves it and reports `items_retained => false` (with S14-11, O18) | An erasure within 15 minutes of a Delete reports nothing retained, or nothing found, while Undo can still put the build back. PRIVACY.md:86's 48 hours is 7 days for a signed-in customer in WooCommerce 11.3.1, and D-231's "one page view" is wrong too | Keep the Undo copy in a per-user transient that `erase()`, `deleted()` and uninstall delete, or have `restore()` refuse after an erasure; correct PRIVACY.md:86, :111 and D-231 | `PrivacyTest`: delete, erase, send Undo; nothing comes back | M17 | 2026-12-02 |
| S7-1 | 3 | `Service/SavedBuilds.php:114-120` `save()` goes to `BuildState::of()` with no `isPublic` check; `SavedBuildHooks.php:548` reads `cbuild_kit` with `absint` alone | A signed-in customer can save a build of a draft, private or password-protected kit and see its slot labels, fee and fit in My builds and the compare. The notices also tell which IDs are kits. Every other entry treats such a kit as absent (D-112) | Refuse a kit that isn't public before `counted()`, with the generic `NOT_READY`; keep listing builds of a kit made private later | `SavedBuildsPageTest`: a draft, a private and a password kit each save nothing | M17 | 2026-12-02 |
| S13-1 | 10 | `Install/Uninstaller.php:149` `static fn( mixed $scope )`, loaded by `uninstall.php` below the floors | On PHP 7.4, deleting the plugin dies after the tables go and before the jobs, the uploads folder and the cache group, for any site where a user opened the block editor; on a network the other sites are never reached. Since v1.5.0 | Drop the type | `zip-lifecycle.sh` seeds a core preferences scope before the 7.4 uninstall | M17 | 2026-12-02 |
| S12-1 | 11 | `Front/BuilderPage.php:162-165` returns `''` when `shown()` is null for a published kit, outside the catch that prints the failure sentence; `PageHooks::kitLayout()` (`:172-207`) has already removed the theme's title and form | A kit whose document fails its schema after a rollback or a hand edit shows a page with no h1, no builder and no sentence (SPEC.md:770) | Treat a null `shown()` for a public kit as a failure: print `cbuild-failed`, the managers' reason, and the h1 | `BuilderPageTest`: a public kit with a refused slots document shows the sentence and one h1 | M17 | 2026-12-02 |
| S10-2 | 7 | `Front/SeoHooks.php:52-54` answers `wp_robots`, `get_canonical_url` and `wpseo_robots_array` only; Rank Math removes every `wp_robots` filter and prints its own robots (`class-head.php:81-84`, `:228-232`) | On a shop with Rank Math every `?cbuild[…]` address is indexable: the crawl trap the spec exists to stop. D-200's claim is unbacked; SEOPress and AIOSEO are unchecked | Answer `rank_math/frontend/robots` and `rank_math/frontend/canonical`, check SEOPress and AIOSEO in their source, record the file and line, correct D-200 | An integration case per plugin's robots pipeline | M17 | 2026-12-02 |
| S4-2 | 1, 2 | `Cart/PriceHooks.php:164-169` copies `WC_Coupon::is_valid_for_product()`'s exclusion lines; `$left` (`:131-132`) uses `get_category_ids()` without ancestors; `BuildCart::couponTakes()` returns true for a part whenever its kit takes the coupon | A part another plugin excludes at a priority below 10, or one under an excluded parent category, keeps the discount in a build. `BuildCartTest.php:500-501` pin both | Ask WooCommerce: clone the coupon, clear its inclusion lists, call `is_valid_for_product( $part )`; drop `barred()` and `$left` | A `CartPriceTest` case with a priority-5 exclusion | M17 | 2026-12-02 |
| S6-2 | 5, 12 | `assets/src/admin/media.ts:101` `layers()` registers a document listener in both bundles; `PartSpecsHooks.php:58-63` and `BuildTab.php:220-227` both load on a kit | One press on a preset's Choose opens two stacked media modals; closing one leaves the other, and focus returns twice (proved in `tmp-v6/s6-2.mts`) | Bind once, with a guard on `window`, or move `media.ts` into the shared admin chunk | `build-tab.spec.ts`: one visible `.media-modal` after the press | M17 | 2026-12-02 |
| S11-1 | 12 | `Admin/BuildTab/Save.php:198-199` says a preset holding a part its slot no longer offers "is kept as it is, and its tile says so"; `State::shownPresets()` hides it (D-315, #104). `BuildTabTest.php:653` asserts the old sentence | The owner leaves the preset, believing shoppers see it with a note; it is gone from the start screen | Say it is kept, hidden until the part is offered again, and listed by the Catalogue check | The Build tab save test asserts the notice and `shown: false` together | M17 | 2026-12-02 |
| S4-1 | 1, 6 | `Order/OrderHooks.php:288-296` names a part's line from the snapshot's label; `WorkshopView::labels()` (`:187-195`) uses the kit's current label in the language in force | A French email's description reads "Plateau" while the same email's line reads "Deck"; a slot renamed after the order splits the same way | One public `label( OrderedBuild, slot )` both ask | Extend `test_an_email_written_in_french_names_the_build_in_french_in_every_form` to the line name | M17 | 2026-12-02 |
| S11-7 | 12 | `Cart/Refusals.php:79-82` tells the shopper to remove a held build and build it again, beside Edit build (`ShowHooks.php:294-306`); the reasons name the slot only (`Words::problem()`) | One part sells out after carting, and the shopper is told to throw the whole build away (SPEC.md:776: "told which part changed") | "Use Edit build to change it, or remove it to check out", with the part named through `Words::named()` | An integration case with carted wheels going out of stock | M17 | 2026-12-02 |
| S11-5 | 12 | `Admin/BuildTab/Assembly.php:62`: "Always adds the fee to every build. Never leaves out assembly, its fee, the lead time and the returns notice." | Read alone, the second sentence says the opposite of what Never assembled does, on a setting that changes what is sold | Name both options: "Always assembled adds …", "Never assembled leaves out …" | A unit test that the note names both labels | M17 | 2026-12-02 |
| S11-3 | 12 | `Admin/Sentences.php:294`, `:296` say "rule R3" (`BuildTab/Refusals.php:102`); the tab names rules by `Rules::name()`. D-609's reason ("shared with the Catalogue check") is false: one caller | The owner reads "Rule R3 does not let them go together" and no label on the tab says R3 | Pass `Rules::name( $values['rule'] )` | A unit test: no `R[1-6]` in the sentence | M17 | 2026-12-02 |
| S3-6 | 1, 12 | Spec-writer refusals are worded three times (`PartSpecsPanel::problem` `:1114-1141`, `Sentences::rowProblem` `:186-208`, `SpecTablesScreen::figure` `:683-695`); only the panel handles `NotPositive` and `TooMany` | A CSV set size of 0 is refused as "not a value this column takes" | One `Sentences::specProblem()` | Every code on every surface | M17 | 2026-12-02 |
| S3-2 | 1 | `Front/StateAnswer.php:87-93` `SIZES` copies `SlotSize::SPECS` without bearings and grip; `sized()` `:893` repeats `Shelf::named()` | A bearings step with two bores shows a chip group headed `bearing_bore` with chips `8mm` and `10mm` | Use `SlotSize::spec()` and `Shelf::named()` | A state answer for a two-bore bearings step | M17 | 2026-12-02 |
| S3-12 | 11, 12 | `Front/CompareView.php:283-287` turns `InvalidMoney` into a null state, said as "The shop no longer sells this kit." (`:315-316`); `prime()` is cloned in `MyBuildsView` | A currency failure tells a shopper the kit is gone | Its own sentence for a price that can't be worked out; one `prime()` | A unit case with a `Money` double that throws | M17 | 2026-12-02 |
| S3-4 | 1, 11 | "A thing to fix" is decided in `Service/Health.php:136-158`, `CheckScreen.php:336-337` and `CheckCommand.php:75-95`, three ways | A failed reindex counts on the Catalogue check and not in Site Health, against the comment at `CheckScreen.php:333-334`; WP-CLI exits 1 on a `NOT_OFFERED` | One `Health::toFix()` | The three counts equal in one test | M17 | 2026-12-02 |
| S3-5 | 1, 10 | `Rest/StateRoute.php:360-370` refuses an unknown slot with 400; `Abilities/BuildAbility.php:110-118` passes it on and answers `slot_unknown`, though `:28-30` say they can't disagree. `CheckBuildAbility.php:65` copies `Problem`'s cases | The route and the abilities answer the same picks differently | One service method and one picks schema | A contract test: the same inputs to the route and the abilities | M17 | 2026-12-02 |
| S5-6 | 11 | `assets/src/builder/view.ts:1620-1628` `shareable()` cuts the link to `origin + pathname`; on plain permalinks the builder's address is `?page_id=N` (`BuildLink::address()`) | With Link to this build off, AR's Share, Quick Look's page and the desktop QR code send the phone to the shop's front page | The server sends the builder page's own address in the review | A `three-ar-store.test.ts` case with `?page_id=42` | M17 | 2026-12-02 |
| S9-2 | 4 | `Privacy/PrivacyHooks.php:111-155`: the exporter leaves out each build's saved prices and currency (kept since 1.0.0, D-278); the policy text and PRIVACY.md:87 omit them | An access request returns less than the account's record holds | Add "Prices when saved", in the saved currency through `wc_price()`; update the policy text and PRIVACY.md | `PrivacyTest` asserts the prices item | M17 | 2026-12-02 |
| S9-7 | 5 | `assets/src/admin/form/list.ts:253-271`: a fixed set's moves are labelled `words.moveUp` and `words.moveDown`; `nameButtons` and `nameMenus` don't rename them | A screen reader's button list on Picture layers or "Which source wins" gives "Move up" six times (AUDIT.md:157) | Label the action from the row, or extend `nameButtons` to icon buttons | `build-tab.spec.ts` and `settings.spec.ts` find "Move up Wheels" by exact name | M17 | 2026-12-02 |
| S9-8 | 5 | `view.ts:1852-1884`: WebXR's start moves no focus into the overlay; `said( 'floor' )` (`webxr.ts:396`) is set while the overlay is still `display: none`. Focus half confirmed; announcement half plausible | Focus sits on a control that isn't drawn (2.4.3); the first line may not be read (4.1.3) | Focus the overlay's tip or Exit on `opened()`; set `said` a frame after the overlay shows | `ar.spec.ts`: after the press, Exit or the tip is focused; the device pass settles the rest | M17 | 2026-12-02 |
| S10-4 | 6 | `Rest/StateRoute.php:318-329` words the 429 refusal before `switch_to_locale()`, against its own comment at `:328` | A French page on an English-default site shows its only English sentence on a search past the limit | Switch the locale before the limit check | `StateRouteTest`: `locale=fr_CA` past the limit answers in French | M17 | 2026-12-02 |
| S10-5 | 6 | `Order/OrderHooks.php:348-349` stores the kit line's meta under translated keys and values; `named()` (`:254-260`) matches English or the current language only | On a bilingual shop a French order shows "Montage: Oui" on the English order screen and in admin emails (SPEC.md:645) | Stable hidden keys, drawn as `display_key` and `display_value`; keep `named()` for stored orders | An order placed under fr_CA, rendered under en_US | M17 | 2026-12-02 |
| S10-3 | 6 | 35 POT entries with placeholders have no `#. translators:` line (comments sit before a ternary branch); Slots.php:79's comment lands on "Add a slot" | Every language but fr_CA starts without the context AUDIT.md:171 asks for | Put each comment directly before its `__()` call; split the Slots.php ternary | A POT gate: every placeholder msgid carries a translators line | M17 | 2026-12-02 |
| S12-2 | 11 | `Service/ComposedPictures.php:260-290` logs a draw or move failure hourly and ends the job complete; `health()` (`:444-458`) asks only for a library and `wp_is_writable()` | With the uploads volume full, every cart, email and share card falls back to the deck's photo while Site Health says pictures can be composed | Keep the last draw failure in a small option; report it until a draw succeeds | `ComposedPictures::health()` after a failed draw; `SiteHealthTest` | M17 | 2026-12-02 |
| S12-4 | 8 | `Adapter/WooKits.php:667-679` `holdsTo()` calls `get_term_by( 'slug' )` per narrowed variation, from `chosen()` on every `offered()`; the count test adds simple decks only | A slot narrowed by an attribute over variations asks one query per slug, against "a fixed number per route". The cold 3D move has 3.5 ms left (BENCHMARK.md, v1.6.0) | Resolve the narrowing term IDs to slugs once per call | Extend `test_the_route_asks_the_same_number_of_queries_however_many_parts_a_step_has` with variations | M17 | 2026-12-02 |
| S2-3 | 11 | `Service/ComposedPictures.php:356-362` `tile()` calls `ask()` without the library check and the per-request dedupe `wanted()` has (`:327`, D-212) | On a host with neither GD nor Imagick, every answer with preset tiles queues compose jobs that fail and are logged | Route `tile()` through `wanted()` | `ComposedPicturesTest`: no library, `tile()` queues nothing | M17 | 2026-12-02 |
| S2-4 | 8 | `Service/SpecImport.php` `plan()` runs per row, up to 5,000, on the preview (`ImportScreen.php:242`) and `SpecsCommand.php:152`; a changed `layer_image` runs a meta LIKE `WP_Query`, then `size()` and `cutOut()`, each reading every kit | A sheet that sets new layer images on 2,000 parts times out in one admin request; the benchmark covers unchanged images only | Resolve every named file in one query; work out `slotsOf()` once per part | A benchmark case where every row sets a new layer image | M17 | 2026-12-02 |
| S4-5 | 1 | `Adapter/WooKits.php:612-640` `slotsOf()` has no cap, where `found()` caps at `MAX_PARTS` (`:575`, D-101); the class has four jobs | In a slot whose categories hold over 2,000 products, a product past the cap gets the Start button, renditions and the slot list, though no step offers it | One membership rule both call, cap included; split later (D-1062) | An integration case with a 2,001-product category | M17 | 2026-12-02 |
| S6-3 | 8, 1 | `templates/builder/bar.php:18-36` and `BuilderView.php:281` build the bar's board on every render and answer; `style.scss:151` hides it at every width; DECISIONS.md:4201 says it is gone | Each answer carries a second set of layer URLs and srcsets for markup nobody sees | Remove the markup, the `bar.board` key and the rule | The dead-class sweep, extended to classes only ever hidden | M17 | 2026-12-02 |
| S14-2 | 10 | `RenditionsMigration::run()` ignores its cursor and `IndexJobs.php:116-123` schedules a job per offered part in one request; `UnsizedRenditionsMigration.php:56-59` reuses it (O6) | On a shop with thousands of drawn parts the update's request can time out mid-loop and retry whole; never measured | Batch by a saved cursor (AUDIT.md:263) | Stop after batch N and run again; a 2,000-part benchmark row | M17 | 2026-12-02 |
| S10-1 | 7 | `Front/BuilderView.php:1959-1961`, `templates/builder/step.php:130`, `:182`: the clean page's deck step asks the width and lists no decks; SPEC.md:656 and AUDIT.md:184 ask for names, prices and links in the HTML. D-241 doesn't record it | The page passes no internal links to the decks and is thin for its query. On a strict reading of AUDIT.md:41 this is "a requirement unmet" | Zach's call: list the decks under the width question, or record the departure | A no-js e2e on the clean page: card names and a visible product link | M17 | 2026-12-02 |
| S9-3 | 4, 9 | AUDIT.md:148 lists "a test that log lines written during the suites contain no email address or IP address" as automatic; none exists. Same as S13-2 | A log context that quotes an email passes every gate; PRIVACY.md's "never a user" rows rest on reading alone | A collecting log handler in the integration bootstrap, asserted in `tear_down()` | That test, broken on purpose with `shopper+1@example.com` | M17 | 2026-12-02 |
| S13-2 | 9 | The same as S9-3; `MigrationRunner.php:217` logs `$e->getMessage()` as it is | As S9-3 | As S9-3 | As S9-3 | M17 | 2026-12-02 |
| S9-6 | 5, 9 | `tests/e2e/part-specs.spec.ts:276-280`, `:326`, `:348` quarantine axe's `target-size` under issue #22, closed on 14 November | A quarantine with no open issue never ends; a 20 px button in the variation's Picture card would pass | Remove `QUARANTINED`; reopen #22 if the flake returns | A gate that fails an `exempt` citing a closed issue | M17 | 2026-12-02 |
| S13-3 | 9 | `infection.json5:24` leaves out all of `Admin/BuildTab` (D-1061); `Rules`, `Guides`, `Switches`, `Picture`, `Layout` and `Fields` are pure and named by no unit test | About 1,400 lines, AR's switch among them, sit outside the 98 % floor | Narrow the exclusion to `Save`, `Refusals` and `Cards`; add unit tests | `composer infection` at 98 % with the six in | M17 | 2026-12-02 |
| S13-4 | 10 | `tools/api-surface.php:503-519` compares with the committed snapshot alone; nothing reads the last tag's snapshot or asks for a deprecation (AUDIT.md:246, :250) | A minor release can remove a hook, class, event or key in one green commit: a blocker by AUDIT.md:41 that no gate guards | In `--check`, read the last tag's snapshot and fail on a removed item with no `_deprecated` call | A self-test fixture with a removed hook | M17 | 2026-12-02 |
| S5-5 | 9 | `tools/gates.sh:131` `! -name 'index.ts'` skips `three/index.ts` and `three/ar/index.ts`, both on the shopper's page; `three/index.ts:120`, `:161` already match gate 14 | Markup or an English string in the 3D or AR entry passes gates 14 and 15 | Exclude the editor's file by path; make the two canvases `OffscreenCanvas` or allow them with a marker | A self-test fixture in `three/index.ts` | M17 | 2026-12-02 |
| S6-9 | 9, 1 | `tools/duplication.mjs:23-24` scans `src` and `assets/src` only; `templates/` hold 6 clones, 1.57 % | S6-3, S6-4 and S6-5 grew unseen | Add `templates` and re-baseline: Zach's call, as the baseline moves | The gate itself | M17 | 2026-12-02 |
| S9-10 | 5 | `docs/A11Y.md`: the screen-reader pass "before every release, by someone who did not write the code" (AUDIT.md:165) is owed for 1.0.0 to 1.6.0; D-291 waived 1.0.0 only. Same as S14-10, O2 | VoiceOver, NVDA and TalkBack behaviour axe can't see has never been checked by a person | A tester and a date from Zach, or a written deferral per release | The results row, read at the release audit | M17 | 2026-12-02 |
| S14-10 | 5 | The same as S9-10 | As S9-10 | As S9-10 | As S9-10 | M17 | 2026-12-02 |
| S1-3 | 1 | R4's sum is written in `BoltLengthRule.php:81-82`, `RiserClearance.php:105` and `SizePicker.php:121-126` | If R4 changes, the size picker keeps a length R4 warns on and the hidden riser's message quotes an old figure | `BoltLengthRule::shortest()` and `::usual()`, called from all three | A unit test tying the three figures | M17 | 2026-12-02 |
| S1-4 | 1 | `Guide/ReadyBuilds.php:50-55` `SIZES` repeats `Fit/SlotSize.php:23-31` | If grip is sized by length in one, a ready build mixes grip sizes or drops the tier | Derive it from `SizePicker::decides()` and `SlotSize::spec()` | Removing the constant | M17 | 2026-12-02 |
| S1-5 | 1 | `Composition.php:140-142` and `Renditions.php:114-116` write `Rounding::halfUp` again, against `Rounding.php:16-17`; `fitted()` near-copied; `LayerImage::DENSITY` and `Renditions::HALVES` separate | A density change leaves the renditions upscaling or the field refusing | `Rounding::up()`, one `fitted()`, the top density from `LayerImage::DENSITY` | `LayerImage::needs()` equals the last rendition size | M17 | 2026-12-02 |
| S1-6 | 1 | `Look/Shelf.php:103-220` `of()` is 118 lines and eight jobs; `Scene::of` (66) and `WheelFace::read` (63) pass only by D-1062's list | A change to ordering or search edits the method that pages and splits stock | Extract `ShelfFacets` and `ShelfOrder`; take each line off the list once under 60 | Gate 27 | M17 | 2026-12-02 |
| S2-1 | 1 | `Service/KitEditor.php` is 1,153 lines (`draft` 121, `settings` 79, `slots` 74) with five jobs | Every kit save goes through one class; translators can't be tested apart | One translator per document; presets and notes in services of their own | Gate 27 with the line off the list | M17 | 2026-12-02 |
| S2-5 | 1 | `KitEditor.php:932` hard-codes `shopper`, `always`, `never`, a copy of `AssemblyChoice` | A fourth choice is refused by the form with no error | `AssemblyChoice::tryFrom()` | Feed the form every case | M17 | 2026-12-02 |
| S2-6 | 1 | The assembly choice and fee are read in `KitEditor.php:799-808` and `SettingsEditor.php:160-166`, `:213-218` | The shop default and a kit's override can drift in how they read an amount | One reader in Service | A data provider through both editors | M17 | 2026-12-02 |
| S2-7 | 1 | `Repository/MigrationRepository.php:255-262` copies `Adapter/FreshOption.php:35-40`; the same SELECT three times | Under an object cache a fix to one copy leaves the other serving a stale state | One cache drop in Support; one private `read()` | `test:integration:object-cache` with an outside write | M17 | 2026-12-02 |
| S2-14 | 1 | The positive-ID pattern in six places, two anchors: `KitEditor.php:946`, `:1146`, `BuildCart.php:408`, `CheckScreen.php:287`, `CreativeSearchRanking.php:64`, `BuildLink.php:450` | `"12\n"` passes one copy and fails another | One `Cast::id()` with `\z` | A unit test with `"12\n"` | M17 | 2026-12-02 |
| S2-16 | 1 | `Service/IndexJobs.php:241-249` and `:346-354` repeat index, `forget`, `warm`; the class has three jobs | A step added to one copy leaves the cache stale after a reindex | One private helper that keeps the renditions difference | The duplication gate | M17 | 2026-12-02 |
| S2-23 | 1 | `Service/BuildCart.php` adds builds and prices the cart (float maths at `:241-243`); `flag()` differs from `Cast::bool` | Two jobs, and a cast that disagrees with the shared one | A `CartPricing` class; `Cast::bool` | Gate 27's second look | M17 | 2026-12-02 |
| S3-1 | 1 | Each Build tab card and the Settings tab are described twice (`Assembly.php:46-94` and `:105-138`; `SettingsPage.php:188-310` and `:414-490`), with a third set of labels in `Refusals::labels()`; 10 and 6000 written at `SettingsPage.php:292`, `:445`, `:694` beside `BuildTerms::RATE_MIN`/`RATE_MAX` (D-830) | A limit changed in one copy blocks or truncates a value the server takes. Every limit matches today | One field description per card; the constants in place of the literals | Per card, both forms with equal IDs, labels, help and limits | M17 | 2026-12-02 |
| S3-3 | 1 | The named-size format is parsed in four places and written in two (`StepShelf.php:205-215` equals `GuidedStart.php:120-129`; `BuildLink.php:155`; `StateRoute.php:80`; `StateAnswer.php:893`) | A format change misses a reader | `Shelf::read()` in the domain | A domain round trip | M17 | 2026-12-02 |
| S3-8 | 1 | Classes green only through the list: `BuilderView` 2,787, `StateAnswer` 1,214, `PartSpecsPanel` 1,142, `Words` 814, `Field` 770, `SettingsPage` 702, `SpecTablesScreen` 696, `CheckScreen` 688 (D-1062) | Every builder change lands in one 2,787-line class | Split along their seams and lower each line; or Zach defers in writing | Gate 27 | M17 | 2026-12-02 |
| S3-9 | 2 | Hook classes hold logic: `SavedBuildHooks.php:453-483` (Undo's window; an unparsed date returns null without a drop), `InstallHooks.php:68-73`, `:93-97`, `BuilderHooks::load` `:163-182`, `PrivacyHooks::export` `:111-162` | Rules testable only through WooCommerce's session | Service methods behind a session port (with S7-6) | Undo's rules unit-tested with a Clock double | M17 | 2026-12-02 |
| S3-11 | 1 | `BuilderView.php:2244`, `:2363` and their neighbours hold the same three msgids | Wording drifts between the change list and the saved build's | `Words::noLongerFits()` and `::closest()` | Both paths equal | M17 | 2026-12-02 |
| S4-3 | 1, 2 | Seven Cart classes read WooCommerce's cart arrays with two tests (`isset` and `Build::read`), while `WooCart::read()` (`:75-91`) is private; `WC()->cart` unguarded at eight places | A change to the cart keys is made in seven files | One role reader over `CartLine`; one null-safe cart accessor | A unit test of the reader's three answers | M17 | 2026-12-02 |
| S4-4 | 1 | `Cart/ShowHooks.php:42-601` has five jobs: assets, the Store API extension, five classic filters, Edit build, the assembly wording | Unrelated changes land in one class | `CartAssets`, `CartLineExtension`, `ClassicLines`, `EditLink` | Review of each class's one sentence | M17 | 2026-12-02 |
| S4-6 | 1 | The two-tier cache is written twice: `WooPartCards::cards()` (`:101-216`) and `WooPartLooks::looks()` (`:71-153`); looks keyed by part in the object cache and by context in the table | Two methods over 60 lines from one copied algorithm; a fix is made twice | One kept-by-stamp reader | The baseline clone removed; gate 27 | M17 | 2026-12-02 |
| S4-9 | 1 | Image decoding in `WpLayerFile.php:94-160` and `WpWheelFaces.php:203-253`; the library list four times; the uploads folder twice; quality 82 twice | A fix to one copy misses the other | `WpWheelFaces` calls `WpLayerFile`; one `LIBRARIES`, one quality, one `Uploads::folder()` | The baseline clone removed | M17 | 2026-12-02 |
| S4-10 | 1, 2 | The page query in `WooPartCatalogue::page()` and `WooPartSpecs::page()` (already differing on `variable`); own-else-parent and priming twice; the spec sources' loop twice; filesystem start-up twice; schema loading twice; `_cbuild_layer` read in `WooPartLayers.php:51` beside `LayerMeta::own()` | A fix to one copy, such as the statuses listed, misses the other | One helper per pair; `WooPartLayers` through `LayerMeta` and `Products` | The baseline clones removed | M17 | 2026-12-02 |
| S5-1 | 1 | `assets/src/builder/view.ts` is 2,823 lines with six jobs and 22 module-level variables; `stage()` is a 710-line closure; `webXr` 287 lines | The next AR or 3D change lands in the store module, whose tests share its state | Split into `three-view.ts`, `ar-view.ts`, `press.ts`, `foretell.ts`; split `stage()` | Gate 27 extended to TypeScript, with today's 16 listed | M17 | 2026-12-02 |
| S5-3 | 1, 9 | `state.d.ts:739-741` gives `view.money.currency` as an open object; `view.ts:795` casts it onto `motion.ts:411-417`'s hand-written type; 12 more shapes read through casts | A renamed `progress` or `hasLead` passes tsc and the contract test, and every step slides as if forward | Describe the fields in `schema/state.json`; regenerate; drop the casts | A lint rule and a grep gate on `as unknown as` | M17 | 2026-12-02 |
| S5-4 | 1, 5 | What the bar's lines cover is worked out in `bar.ts:137-147` and `view.ts:2154-2165`, over a selector written three times | A third line added to one copy lets a focused control sit under it on a phone (2.4.11) | One `covered( bar )` with the selector as a constant | A `bar.test.ts` case | M17 | 2026-12-02 |
| S6-1 | 1 | `assets/src/admin/spec-tables-list.ts:141-252` draws its own DataViews from its own description; headings in both `spec-tables.php:57-60` and `SpecTablesScreen.php:346-356` (D-641) | D-1000's title column had to be added to it by hand | Describe the list with `Table::of()` and mount it with `table-view.ts` | No `@wordpress/dataviews` import outside `admin/form/` | M17 | 2026-12-02 |
| S6-5 | 1 | Each admin control's label, note, `aria-describedby` and `aria-invalid` are written out in every template (`build-tab.php:154-200`, `settings-mapping.php:61-95` and others) | Adding `aria-errormessage` is about seven edits; a missed one hides an error from a screen reader | A `templates/admin/field.php` partial | jscpd over templates | M17 | 2026-12-02 |
| S6-6 | 1 | The Settings tab's choice lists are built twice (`SettingsPage.php:212-227`, `:577-600`), the help differs, and `->at( 'cbuild-mapping-1-attribute' )` (`:260`) hard-codes the template's ID | Renaming the template's IDs breaks focus after an error, silently | Build the lists once; the `at()` ID from the template's helper | Every Field's `at()` ID exists in the server markup | M17 | 2026-12-02 |
| S14-1 | 1 | O11 since 1.0.0: `BuilderView` 1,934 to 2,787 lines, `StateAnswer` 997 to 1,214, `PartSpecsPanel` 736 to 1,142, `KitEditor` 760 to 1,153 | As S3-8 | Split `BuilderView` by piece, as `BuildTab` was (D-1061) | Gate 27 with lowered lines | M17 | 2026-12-02 |

### Closed before the tag

| # | Dim. | Finding | Done |
| --- | --- | --- | --- |
| S7-2 | 3 | `docs/SECURITY.md` had no v1.6.0 line under A01 to A10: `lean-qr`, the Build tab's moved save and the AR and QR code unwalked | Written before the tag on 2 Dec: a v1.6.0 line under each heading |
| S9-9 | 5 | `docs/A11Y.md` had no "What 1.6.0 draws", no script step for See it at real size and no 1.6.0 results row | Written before the tag on 2 Dec: the section, step 19 and the row |
| S12-6 | 8 | `docs/BENCHMARK.md` had no v1.6.0 section, and v1.5.0's server budgets read "PENDING" | Written before the tag on 2 Dec: v1.5.0's quiet rerun (p95 69.5 ms) and the v1.6.0 section (files, server budgets, Lighthouse) |

S14-7's half that rested on the same "PENDING" closed with S12-6; its Redis half stays open as O21.

### Minor

Owner: milestone 17 (1.7.0), every row; date 2026-12-02.

| # | Dim. | Finding (file:line) | Smallest fix | Owner | Date |
| --- | --- | --- | --- | --- | --- |
| S1-2 | 1 | `Swapper::cost` (`:149-152`) and `ReadyBuilds::cost` (`:311-314`) work out a part's cost undiscounted, a third home beside `Pricer`. `BuildSwaps.php:110-118` re-prices each swap, so no shopper sees a "for less" at no saving | `Pricer::cost( Option, discount )`, called by both | M17 | 2026-12-02 |
| S1-7 | 1, 9 | `RiserClearance.php:29-30` says it decides nothing about fit, yet makes Block findings (`:78`, `:107`, D-245); no invariant names the exception | Correct both docblocks; an `InvariantTest` case for the exception | M17 | 2026-12-02 |
| S1-8 | 1 | `Scene/Scene.php:42-51`, `:154-191` shapes the route's `view.scene` in the domain (public, `cbuild_scene`) | A `SceneShape` value mapped at the edge, the shape kept | M17 | 2026-12-02 |
| S1-9 | 1 | The wheels' sideways offset differs: `Layout.php:185` `intdiv`, `Scene.php:180` `halfUp` with a clamp | `Board::wheelSide()` | M17 | 2026-12-02 |
| S1-10 | 1 | Public domain code no production code calls: `Recommender::recommend()`, `WheelGuide::isOwn()`, `Look::narrowed()`, `Picks::without()`, `Assembly::MOST_DECIMALS` | Delete them; `InvariantTest` calls `among()` | M17 | 2026-12-02 |
| S1-11 | 1, 11 | `WheelFace.php:39-54`'s six refusal codes reach only the transient; `Port/WheelFaces::of()` carries no reason | Carry the code to the Catalogue check with a sentence, or drop the codes and the claim | M17 | 2026-12-02 |
| S1-12 | 1 | String constants where STANDARDS asks for enums, and untyped constants (`ShelfAsk::SORTS`, `KitLayout`, `KitSettings::OPENS`, `BuildTerms`, `AssemblyChoice`, `StoredSpecs`, `Fields::VERSION`) | Backed enums; typed constants | M17 | 2026-12-02 |
| S1-13 | 1 | Small readers written twice: `SizeGuide`/`WheelGuide` spans, `TableRow`/`StoredSpecs`, `Preset`/`KitSettings` keyed objects, `Reading`/`IndexedSpec` | `Fields::span()`, `Fields::keyed()`, one fields reader | M17 | 2026-12-02 |
| S1-14 | 1 | `KitSettings.php:99` takes 17 positional parameters, 11 `bool`; defaults written twice (they agree today) | Named arguments; one default path | M17 | 2026-12-02 |
| S1-15 | 6 | `Shelf.php:265` and `Chips.php:150` sort with `strnatcasecmp`, so "Élan" follows "Zero" | Sort by the folded name the adapter makes | M17 | 2026-12-02 |
| S1-16 | 1 | Slot-filling and size-ranking rules put together in `BuildValidator`, `Recommender`, `SizePicker` and `ReadyBuilds` | `Slots::needs()` and one `SizeRank::of()` | M17 | 2026-12-02 |
| S1-17 | 1 | `BuildTerms.php:39-41`, `:63-76`, `:171-187` keep the route's rate limit and proxy header beside commerce settings | A `RouteTerms` class outside the domain | M17 | 2026-12-02 |
| S2-2 | 1 | `Container.php` 731 lines, `factories()` 386 (D-1062); closures rebuilt per `make()` cost microseconds | Split the factories by layer | M17 | 2026-12-02 |
| S2-9 | 1 | `PartFactsRepository.php:130-133`, `:313` hold the table's keep rules (D-289, covered by `KeptLooksTest`) | Move them to a Service when next changed | M17 | 2026-12-02 |
| S2-12 | 1 | `Schema.php:19`, `SchemaMigration.php:20`, `Activator.php:23` say "two tables"; there are three | "The plugin's tables" | M17 | 2026-12-02 |
| S2-13 | 1 | `marks()` twice; the saved build column list twice; an inline `utc()` copy | `Support\Sql::marks()`; a `COLUMNS` constant | M17 | 2026-12-02 |
| S2-15 | 11 | `SpecImport.php:442`, `IndexJobs.php:255`, `:365` pass `'error'` where `Logger::ERROR` exists | Use the constant | M17 | 2026-12-02 |
| S2-17 | 1 | `Container.php:173-204`: the two ability factories are identical; configuration inline at `:206-216`, `:311-313` | One factory helper; the list in `Options` | M17 | 2026-12-02 |
| S2-18 | 1 | `LayerMeta`, `NotOffered`, `PartRank`, `StoredKit` in Support take `WC_Product` and hold rules (STANDARDS.md:63) | Move to Adapter, the decision to the domain | M17 | 2026-12-02 |
| S2-19 | 1 | `Port/Kits.php` has 14 methods; `decimals()` has two sources | A `KitCache` port; decimals from `Money` | M17 | 2026-12-02 |
| S2-20 | 8 | `CatalogueCheck` reads `kits->candidates()` three times per slot (`:250`, `:283`, `:328`) | Read once per slot | M17 | 2026-12-02 |
| S2-21 | 1 | `KitEditor.php:890-906` and `:989-996`/`:1025-1032` repeat loops | One private helper | M17 | 2026-12-02 |
| S2-22 | 1 | `FitEngine::standard()` built at 9 service call sites | Inject one engine | M17 | 2026-12-02 |
| S2-26 | 1 | `ShowHooks.php:278` hard-codes `cbuild-part__slot` beside `ThemeClasses::CLASS_PART_SLOT`; `:504-543` restate `Options::cartItemFields()` | Read both from Support | M17 | 2026-12-02 |
| S2-27 | 1 | Job and document names repeated across layers; `KitEditor`'s document keys are tied by no test | Names in Port or Domain constants, or a pairing test | M17 | 2026-12-02 |
| S3-7 | 1 | Catalogue finding to row mapped three ways, each a different shape on purpose | Leave, or one mapper with options | M17 | 2026-12-02 |
| S3-10 | 2, 9 | `StartButton.php:56` and `:96` hold about 2 kB of script in PHP strings, outside ESLint, tsc and StrykerJS (the e2e runs it; D-377 places it inline) | Move it to a `.ts` file inlined at build | M17 | 2026-12-02 |
| S3-13 | 1 | Plausible: D-208's with-er boilerplate cloned in five classes | Check against D-208, then share | M17 | 2026-12-02 |
| S3-14 | 1 | `Front\Words` imports `Admin\Labels`, and Admin, Health, Privacy and Rest import `Front\Words` | A presentation layer both use | M17 | 2026-12-02 |
| S3-15 | 1 | The UUID pattern three times; `BuildLink.php:148` `< 6` beside `Kit::MAX_PRESETS` | Constants | M17 | 2026-12-02 |
| S3-16 | 1 | Plausible: hidden GET fields written by `BuilderView::form` and `SavedBuildHooks::fields` | Settle whether they must match, then share | M17 | 2026-12-02 |
| S3-17 | 1 | `BuilderView.php:1405-1410` hard-codes `ShelfAsk::SORTS` | Read the constant | M17 | 2026-12-02 |
| S3-18 | 6 | Translated sentences joined with `' '` (`BuilderView.php:1612-1614`, `SiteHealth.php:330`, `:339`) | A translatable joiner | M17 | 2026-12-02 |
| S3-19 | 1 | `WidthGuide::widths()` and `Words::span()` both write "%1$s to %2$s" | One | M17 | 2026-12-02 |
| S3-20 | 1 | `Words::delta()` and `::change()` share two msgids | Share them | M17 | 2026-12-02 |
| S3-21 | 1 | `Updater::forceCheck` calls the static `HttpManifestSource::flush()` past the interface; the user agent written twice | A method on the interface; one constant | M17 | 2026-12-02 |
| S3-22 | 1 | `'cbuild/v1'` written in three files; the Catalogue check link built four times | Constants and one helper | M17 | 2026-12-02 |
| S3-23 | 2, 9 | CSS and markup inline in PHP, `!important` at `BuildTab.php:110`, `:116`, `SavedBuildHooks.php:81` (each with its reason) | Stylesheets the build copies (with S6-28) | M17 | 2026-12-02 |
| S3-25 | 6 | `SpecsCommand.php:158`, `:169` put three counts in one sentence with no `_n()` | Three sentences | M17 | 2026-12-02 |
| S3-26 | 1 | Limits written into copy (`SpecTablesScreen.php:663-671`, `SettingsPage.php:694`, `Rules.php:110`) | Fill them from the constants | M17 | 2026-12-02 |
| S3-28 | 8 | `CheckScreen.php:311`, `:576` work out the owner twice; `SpecTablesScreen` reads `tables->all()` twice | Once each | M17 | 2026-12-02 |
| S3-29 | 1 | Two ways to strip a label (`Mount.php:120`, `Refusals::said`) | One | M17 | 2026-12-02 |
| S3-30 | 6 | "(in)" and "(mm)" inside msgids in the no-JS labels, where `Labels::sign` exists | Use the sign | M17 | 2026-12-02 |
| S3-31 | 2 | `Form/Assets.php:112` writes `wp_scripts()->registered`; `:199-212` prints translation data inline as core does | Register the dependency; keep core's idiom | M17 | 2026-12-02 |
| S3-32 | 1 | `PageTitle.php:31` static `$asking` | Instance state | M17 | 2026-12-02 |
| S4-7 | 1 | The price context is a static on `WooPartCards`, called from three adapters (swappable through `cbuild_price_context`) | A `PriceContext` port | M17 | 2026-12-02 |
| S4-11 | 1 | Session and customer made twice (`WooCart.php:185-192`, `WooShippingZones.php:103-117`) | One `Shopper::ensure()` | M17 | 2026-12-02 |
| S4-12 | 1 | "Is this a kit?" written seven ways, plus `BuildTab.php:221`, `:263`, `:278` and `KitHooks.php:69` | `KitType::is()` | M17 | 2026-12-02 |
| S4-13 | 1 | Minor-unit money conversion in five places | `MinorUnits::from()` and `::to()` | M17 | 2026-12-02 |
| S4-14 | 1 | The integration name written at `ShowHooks.php:150` and `LinesIntegration.php:30` beside `ShowHooks::SPACE` | Use the constant | M17 | 2026-12-02 |
| S4-15 | 6 | `ShowHooks.php:276`, `:278`, `:345` concatenate fragments | A pattern with a translators comment | M17 | 2026-12-02 |
| S4-16 | 2, 8 | `WooPartSpecs::bySku()` (`:93-102`) asks one query per SKU, up to 5,000 rows (under the 10 s benchmark) | One batched lookup | M17 | 2026-12-02 |
| S4-17 | 1, 2 | `OrderHooks::kit()` (`:307-350`) gathers the snapshot inside a callback | `OrderBuilds::snapshot()` | M17 | 2026-12-02 |
| S4-18 | 1 | A part's kit item found three ways (`PriceHooks::kitItem`, `OrderHooks::name`, `OrderReading`) | One `OrderLines::kitOf()` | M17 | 2026-12-02 |
| S5-2 | 1 | `view.ts:1059-1094` copy the server's display rules at a press (D-356); `builder.spec.ts:5770` holds the shift at 0 for the paths it presses | A contract test over JSON fixtures | M17 | 2026-12-02 |
| S5-7 | 1, 9 | `reset()` (`view.ts:2075-2095`) repeats `unreal()` and `flatten()` by hand | Call `flatten()` | M17 | 2026-12-02 |
| S5-8 | 1 | The z-up turn twice, the maple default twice, the AR overlay's 44 px beside `--cbuild-target` | One `upright()`, one `--cbuild-maple`, `var(--cbuild-target)` | M17 | 2026-12-02 |
| S5-9 | 1 | Two press trackers with different control selectors; board selectors twice; `'deck-1'` three times; two `taken()` | One `CONTROLS`; constants; rename one | M17 | 2026-12-02 |
| S5-10 | 1 | Clones under the threshold or in the baseline: kickflip and heelflip, `build()` and `outline()`, the `--first` rows | Share them; update the baseline | M17 | 2026-12-02 |
| S5-11 | 11 | `webxr.ts:300-337` runs the set-up before the `end` listener and outside any try | Wrap `begin()` and call `refused()` | M17 | 2026-12-02 |
| S5-12 | 12 | The block editor searches every product for its kit (`index.ts:43-50`); `title` has no control | Filter to kits; a toggle for `title` | M17 | 2026-12-02 |
| S5-13 | 1, 6 | `motion.ts:426-447` formats the count's frames without WooCommerce's price filters (D-257) | Count in the server's template, or say when a filter changes the format | M17 | 2026-12-02 |
| S5-14 | 1 | Two generated interfaces both named `CbuildSettings`; 8 of 10 type files imported by nothing | Title the kit schema apart; import or explain | M17 | 2026-12-02 |
| S6-4 | 1 | `step.php:154-161` and `:214-221` repeat the card head (the sold-out card is a deliberate subset) | A partial for the head | M17 | 2026-12-02 |
| S6-7 | 1, 5 | `'… %s'.replace( '%s', name )` mangles a name holding `$$` or `$&` (`table.ts:251`, `:281`, `rows.ts:246`, `:252-253`, `build-tab.ts:240`, `:392`) | A function replacer, as `rows.ts:48-63` does | M17 | 2026-12-02 |
| S6-8 | 1 | The gutter and panel expressions repeated in `style.scss` | Custom properties on `.cbuild` | M17 | 2026-12-02 |
| S6-10 | 1 | `style.scss:1030-1034` never applies (outweighed); the ring width written two ways | Delete the rule; `--cbuild-focus-ring` | M17 | 2026-12-02 |
| S6-11 | 1 | `.cbuild-step__legend` (`:653`) unused; an orphan comment at `:317` | Delete; the sweep in `npm run check` | M17 | 2026-12-02 |
| S6-12 | 1 | The visually-hidden block three times | One placeholder | M17 | 2026-12-02 |
| S6-13 | 1 | `44px`, `opacity: 0.55` five times, a radius and `#fff` beside the custom properties | `--cbuild-dim`, `--cbuild-radius`, `var(--cbuild-target)` | M17 | 2026-12-02 |
| S6-14 | 1 | The snackbar's 184 px and 60 px offsets are off with the menu folded; a prefix repeated eight times | Read the menu's width; one wrapping class | M17 | 2026-12-02 |
| S6-15 | 1 | `step.php:138` hard-codes `cbuild[_width]` | Pass the name; a `BuildLink::WIDTH` constant | M17 | 2026-12-02 |
| S6-16 | 1 | `step.php:11` and `review.php:58` write form IDs the constants hold | Echo the constants | M17 | 2026-12-02 |
| S6-17 | 1 | The hidden carry loop 15 times across five templates | A `carry.php` partial | M17 | 2026-12-02 |
| S6-18 | 1 | Logic in templates (`builder.php:16`, `order-build.php:19-22`, `my-builds.php:22`, `check.php:74-90`) | Into the view models | M17 | 2026-12-02 |
| S6-19 | 9 | `OptionsTest.php:85` checks `ThemeClasses` against itself; no template reads the constants | Grep the templates for each class | M17 | 2026-12-02 |
| S6-20 | 1 | Small admin script duplicates: description parsing three times, `cell()` and `shownAs()`, two menu observers, `REACH` twice | One of each | M17 | 2026-12-02 |
| S6-21 | 1 | `build-tab.ts:147-152`: `move()`'s docblock sits above `kitLink` | Move it | M17 | 2026-12-02 |
| S6-24 | 6 | `spec-tables.php:70` prints `read_on` raw in the no-JS list | `wp_date()` in `listed()` | M17 | 2026-12-02 |
| S6-26 | 1 | `compare.php:18` says "three" where `CompareView::MOST` holds it | `_n()` with the constant | M17 | 2026-12-02 |
| S6-27 | 1 | `cbuild-my-builds__gone` names two things (`my-builds.php:34`, `:92`); not public | Rename one | M17 | 2026-12-02 |
| S6-28 | 9 | 11 `STYLES` constants in `src/` outside Stylelint | Stylesheets under `assets/src` | M17 | 2026-12-02 |
| S7-5 | 2 | `StartButton.php:56`, `:214`: the plugin's own jQuery on the front end, with no recorded exception (WooCommerce's `found_variation` is jQuery-only, so a plain listener won't hear it) | Record the exception in DECISIONS.md and AUDIT.md section 2 | M17 | 2026-12-02 |
| S7-6 | 2 | `SavedBuildHooks.php:394-507` holds Undo's rules (part of S3-9) | With S3-9 | M17 | 2026-12-02 |
| S8-1 | 8 | `WpLayerFile.php:124-160` decodes a layer image with no pixel cap; only a staff-chosen file in a staff save or a job reaches it (not a security item) | Hold `WpWheelFaces`' cap here too, before the decode | M17 | 2026-12-02 |
| S8-2 | 3 | `Updater.php:209` passes an earlier `upgrader_pre_download` reply through unhashed, for its own package too | Hash a readable `$reply` path when it is ours | M17 | 2026-12-02 |
| S8-3 | 3 | The manifest and the zips share one trust root, and nothing signs the manifest (Zach's call) | An Ed25519 signature checked with sodium, if Zach approves the key | M18 (moved 3 Dec, D-1700) | 2026-12-02 |
| S8-4 | 3, 2 | `tools/gates.sh:39`: gates 1 to 3 don't read `templates/`; `tickets.php:46` calls the banned `wp_sprintf()` (D-460) | Add `templates`; use `Words::joined()` | M17 | 2026-12-02 |
| S9-4 | 4 | A waiting import's user ID stays until `state()` is next read; PRIVACY.md:131 says an hour at most | A scheduled clear, or reword | M17 | 2026-12-02 |
| S9-5 | 4 | PRIVACY.md:134 lacks the wheel photo log's `unsized` | Add it | M17 | 2026-12-02 |
| S9-11 | 5 | `view.ts:2764-2773`, `:2746-2751`, `:1868-1874` set the status to words it may already hold | Empty, then refill, as Next does | M17 | 2026-12-02 |
| S9-12 | 5 | `builder.php:26-37`: the stage's h3 comes before the h1 in the DOM | The head before the layout | M17 | 2026-12-02 |
| S9-13 | 5 | Plausible: `spec-tables-list.ts:116-119` focuses the name field without scrolling | `scrollIntoView` after `reach()` | M17 | 2026-12-02 |
| S10-6 | 6 | `fr_CA.po:3819` "largeur?" without a no-break space | `largeur ?` | M17 | 2026-12-02 |
| S10-7 | 6 | Straight apostrophes at `fr_CA.po:3042`, `:5763-5764`, `:5926` | Curly | M17 | 2026-12-02 |
| S10-8 | 6 | The .po header says 0.9.0; both headers point bug reports at wordpress.org | Refresh the header; set `Report-Msgid-Bugs-To` | M17 | 2026-12-02 |
| S10-9 | 6 | The admin shows "po" and `MeasureParser` refuses "8,25 po" | Strip the translated sign at the edge | M17 | 2026-12-02 |
| S10-11 | 6 | `style.scss:340`, `:533`, `:2762`, `:2805`, `:2810` map the inline start to the left root padding in RTL too | Swap the variables under `[dir=rtl]` | M17 | 2026-12-02 |
| S11-2 | 12 | `Sentences.php:261`: an out-of-range kit field lists every limit, the field's own among them | Pass the field's own bound | M17 | 2026-12-02 |
| S11-4 | 12 | "Ready build" names both presets and the guided start's tiers (`Words.php:792-795`, `Switches.php:249`, `:265`, `BuildTab.php:421`) | "Suggested build" for the tiers | M17 | 2026-12-02 |
| S11-6 | 12 | `SavedBuildHooks.php:373-375`: a refused rename or delete says "could not be saved" | One sentence per action | M17 | 2026-12-02 |
| S11-8 | 12 | `Words.php:336-345` name the problem but not what to do | Add the action | M17 | 2026-12-02 |
| S11-9 | 12 | Catalogue check sentences without an action (`Sentences.php:65-93`, `:127-132`) | End each with its action | M17 | 2026-12-02 |
| S11-10 | 6, 12 | `BuilderView.php:2352` puts `__( 'a part' )` in a sentence's slot | Separate sentences | M17 | 2026-12-02 |
| S11-12 | 12 | `BuilderView.php:1514`: an empty step gives no way on | "Change an earlier pick to see more." | M17 | 2026-12-02 |
| S11-13 | 5, 12 | `step.php:95`, `:111`: two no-JS buttons named "Apply" in one form | Distinct names, or one button | M17 | 2026-12-02 |
| S11-14 | 12 | The kit is "Builder kit" and "Skateboard kit" (`KitHooks.php:82`, `PageHooks.php:328`) | One name | M17 | 2026-12-02 |
| S11-15 | 12 | 8 msgids with a curly apostrophe against 159 straight; "media library" and "Media Library" | Pick one; extend gate 8 | M17 | 2026-12-02 |
| S11-16 | 12 | `Updater.php:233`: a checksum mismatch gives no next step | "Check for updates again" | M17 | 2026-12-02 |
| S11-17 | 12 | `SavedBuildHooks.php:360`, `:563`: an expired form or refused save goes to My builds, where nothing was saved | Back to the builder, checked with `wp_validate_redirect()` | M17 | 2026-12-02 |
| S11-19 | 12 | `AgainHooks.php:167-171`: Order again's refusal names no build | Name the kit and the part | M17 | 2026-12-02 |
| S11-20 | 12 | "Lead time" and "Assembly time in business days" (`Assembly.php:71`, `:82`); the shopper reads "Assembly time:" | Relabel the first | M17 | 2026-12-02 |
| S11-21 | 12 | `my-builds.php:47`: the empty state has no link to a builder | Link it | M17 | 2026-12-02 |
| S12-3 | 8 | A brand or `pa_*` term edit drops every row in every context; the next requests refill what they read (cold cost recorded since 0.6.0) | Mark rows stale and refill in the background | M17 | 2026-12-02 |
| S12-5 | 8 | The Spec tables list asks a `WP_Query` per chart, up to 200, by D-800's choice | Leave unless Zach reopens D-800 | M17 | 2026-12-02 |
| S12-7 | 8 | `StartButton::start()` reads and validates every kit on every product page, then each again | Reuse the kits; return early off the first slot's categories | M17 | 2026-12-02 |
| S12-8 | 8 | The migration machinery and the CLI's graphs are built on every request and CLI call | Closures in `InstallHooks`, `CliHooks` and the route's factory | M17 | 2026-12-02 |
| S12-9 | 11 | The route catches only `InvalidMoney`; another throw is a bare 500 with no log | A boundary that logs and answers `cbuild_unavailable` | M17 | 2026-12-02 |
| S12-10 | 8 | Parts table rows per price context are never purged (bounded) | A daily job for rows not read in a day | M17 | 2026-12-02 |
| S12-11 | 8 | `prune()` globs and stats the pictures folder before every job (D-205) | Prune only when due or over a size marker | M17 | 2026-12-02 |
| S12-12 | 8 | `WooKits::forget()` asks one post per ID; a scheduled sale hands it every product | `_prime_post_caches()` first | M17 | 2026-12-02 |
| S13-5 | 10 | CI's PHP 7.4 `php -l` list misses `ThemeClasses.php` and `NetworkFile.php` (the lifecycle run still loads both) | Add both | M17 | 2026-12-02 |
| S13-6 | 10 | HOOKS.md's 14 Catalogue check codes are outside the snapshot | A `check_codes` group | M17 | 2026-12-02 |
| S13-7 | 9 | `WooPartCardsTest.php:290` `assertTrue( true )` | Assert the card is still kept | M17 | 2026-12-02 |
| S13-8 | 9 | `vitest.config.mts:36` and `package.json:27` pass with no tests | Drop both | M17 | 2026-12-02 |
| S13-9 | 9 | `PageTitle.php:67`'s translators comment names Skatehouse, in the POT at `:4418`; no gate | "Shop name"; a gate | M17 | 2026-12-02 |
| S13-10 | 9 | `stryker.config.mjs:2` says 95 % against `break: 98` | 98 % | M17 | 2026-12-02 |
| S13-11 | 10 | AUDIT.md:271 says WooCommerce 11.3.0; the pins are 11.3.1 | 11.3.1 | M17 | 2026-12-02 |
| S13-12 | 10 | No test asks the shop while a migration waits (AUDIT.md:264) | A `MigrationTest` case with a column held back | M17 | 2026-12-02 |
| S13-13 | 9 | `wp-shims.php` differs from WordPress in `esc_html`, `sanitize_text_field` and `wp_strip_all_tags`; `WidthGuide` and `WorkshopWords` rely on the last | Follow WordPress's code, or an integration case each | M17 | 2026-12-02 |
| S14-3 | 3 | SECURITY.md's walks from v1.1.0 cite 16 lines that have drifted (O17) | Cite methods; a gate on `file:line` there | M17 | 2026-12-02 |
| S14-4 | 6 | "Show %s more" (`BuilderView.php:1280`, `:1308`) through `__()` | `_n()` | M17 | 2026-12-02 |
| S14-5 | 2, 8 | `CheckScreen::mayEdit()` (`:302-316`) reads up to 100 products unprimed | `_prime_post_caches()` | M17 | 2026-12-02 |
| S14-6 | 2 | AUDIT.md:98 "None of these, anywhere" against recorded `!important` and `ProductMetaRepository.php:98` (O15) | Name the exceptions with their D-numbers | M17 | 2026-12-02 |
| S14-7 | 8 | With Redis the route has not been timed since 1.0.0 (O21); the rest closed with S12-6 | A Redis run in BENCHMARK.md | M17 | 2026-12-02 |
| S14-8 | 9, 10 | `tools/upgrade/seed.php:238-246`: the update runs' order has no build (O7) | Place a build through the old release's cart | M17 | 2026-12-02 |
| S14-9 | 12 | `BuilderView.php:2783` Sign in goes to `wp_login_url()` (O9, Zach's) | Zach's decision | M17 | 2026-12-02 |
| S14-11 | 4 | O18: the eraser can't reach the Undo copy. Folded into S9-1 | With S9-1 | M17 | 2026-12-02 |
| S14-12 | 4 | PRIVACY.md:111 omits the 15-minute drop that `:86` states | Add it | M17 | 2026-12-02 |
| S14-13 | 3 | 9 dev advisories (2 moderate, 7 high); nothing shipped. The weekly canary's `npm audit --audit-level=high` should be red | `npm audit fix` where safe; an override for `ws` | M17 | 2026-12-02 |
| S14-14 | 11 | `WpLayerRenditions.php:241`'s docblock omits the `quality` step | Add it | M17 | 2026-12-02 |

## For Zach

Each needs his decision rather than code.

1. **S10-1, the decks on the clean page.** SPEC.md:656 and AUDIT.md:184 ask for the first step's options, with names, prices and links, in the HTML. Since D-241 the deck step asks the width first and lists none. Either list the decks under the width question (a closed "All decks" list, carried by GET buttons as now), or record the departure. On a strict reading of AUDIT.md:41 it is a requirement unmet, which is a blocker; the verifier kept it a should-fix because the fix is a product choice. **Answered:** recorded as a departure, the page stays width first (D-1098).
2. **S9-10 and S14-10, the screen-reader passes.** A11Y.md's rows for 1.1.0 to 1.6.0 read "Not yet run". D-291 waived 1.0.0 in writing; nothing waives the rest. A tester and a date, or a written deferral per release. O4, the hallway test, is the same kind of item. **Answered:** waived for 1.1.0 to 1.6.0 (D-1099).
3. **S8-3, signing the manifest.** It would add an Ed25519 key in GitHub's secrets and a step to the release. AUDIT.md's bar (HTTPS and the zip's SHA-256) is met without it. **Answered:** signed in milestone 17, the key made with Zach on 3 Dec (D-1100). **Moved:** to milestone 18 on 3 Dec, Zach's call (D-1700).
4. **S7-4, the abilities signed in and uncounted.** Refuted as a finding: D-121 records your answer, "keep it signed in". Any account can still drive the state computation without the route's limit. Raised only so the choice stays yours. **Answered:** a per-user limit on the abilities, OWASP API4 (D-1101).
5. **S3-8, S14-1 and S1-6, classes allowed by D-1062.** D-1062 lists them to be split "when next changed". D-1085 makes size a should-fix by default, and a deferral of a should-fix is yours. D-1091 hands milestone 17 these findings. Milestone 17 either splits them, or you defer each in writing. S2-2 (`Container`) was graded minor by its verifier on D-1062 alone, which the other verifiers did not accept. **Answered:** milestone 17 splits them all (D-1102).
6. **S6-9, templates under the duplication gate.** Adding `templates/` moves the jscpd baseline. **Answered:** the gate reads `templates/` (D-1103).
7. **S7-1, if a hidden kit's fee is confidential.** The verifier kept it a should-fix because what leaks is unreleased merchandising. If a password-protected kit can carry a private price for a private group, it is a blocker. **Answered:** not confidential; a should-fix, fixed early (D-1104).

## Open items carried from 1.0.0

Every "closed" claim below was checked again at its cited place by the verifier, and none was wrongly closed.

| # | Item | Status at 61760c08 | Owner | When |
| --- | --- | --- | --- | --- |
| O1 | French read by a person | Closed by decision (D-260) | Zach | Done |
| O2 | The manual screen-reader pass | Open and spread: owed for 1.0.0 to 1.6.0, only 1.0.0 waived (S9-10, S14-10) | A tester Zach arranges | Milestone 17 |
| O3 | Canary green (#43) | Closed; `canary.yml:7-8` still weekly | Done | Done |
| O4 | The hallway test | Open: D-291 waived 1.0.0 only, and no result is recorded | Zach | Milestone 17 |
| O5 | Flaky tests #49 to #52 | #49 (be0ed943), #50 (dca6c840) and #51 (5fc671c4, D-352) closed; #52 has only D-344's median of five | Claude Code | The day #52 recurs |
| O6 | The renditions migration has no cursor | Open, and reused by a second migration since 1.2.0 (S14-2) | Milestone 17 | 2026-12-02 |
| O7 | No order holding a build in the update runs | Open (S14-8) | Milestone 17 | 2026-12-02 |
| O8 | Firefox axe crash on the error summary (#36) | Closed by be0ed943 (D-326) | Done | Done |
| O9 | Sign in goes to WordPress's login | Open, no decision since D-217 (S14-9) | Zach | Milestone 17 |
| O10 | The board's turn said by its caption alone | Partly closed: Underside and Top are buttons with `aria-pressed` (9e0680ec); the person's check waits on O2 | Tester, then Claude Code | With O2 |
| O11 | Classes over 300 lines | Worse: `BuilderView` 2,787 lines, `StateAnswer` 1,214, `PartSpecsPanel` 1,142, `KitEditor` 1,153; `BuildTab` down to 525 (D-1061) (S3-8, S14-1) | Milestone 17, or Zach's deferral | 2026-12-02 |
| O12 | #59, the demo's emails | Not checkable in the code | Zach | Close #59 if done |
| O13 | Earlier "For Zach" items on the demo | Not checkable in the code | Cowork, Zach | Cowork's 1.6.0 review |
| O14 | Dev toolchain advisories | The named ones closed; the class is back: 9 dev advisories (S14-13) | Milestone 17 | 2026-12-02 |
| O15 | AUDIT.md's dimension 2 to name its exceptions | Worse (S14-6) | Milestone 17 | 2026-12-02 |
| O16 | M9's minors | `LIMIT` on saved builds, the two admin loops, the forced-colours test and the inset line: closed by c27f56bb. "Show %s more" never went through `_n()` (S14-4). The admin-loop class spread to `CheckScreen::mayEdit()` (S14-5) | Milestone 17 | 2026-12-02 |
| O17 | SECURITY.md's line numbers | Worse: fixed for 1.0.0, back from v1.1.0, and drifting (S14-3) | Milestone 17 | 2026-12-02 |
| O18 | The eraser doesn't reach the Undo copy | Open, and Undo can restore an erased build (S9-1) | Milestone 17 | 2026-12-02 |
| O19 | Grip sheets sized "9 × 33 in" in one attribute | Open, no decision | Zach | Milestone 17 |
| O20 | A preset's tile shows its deck's photo | Closed by D-252 | Done | Done |
| O21 | The route over 80 ms with Redis | Without Redis, held at 1.6.0 (76.5 ms at most, BENCHMARK.md v1.6.0). With Redis, not timed since 1.0.0 (S14-7) | Milestone 17 | 2026-12-02 |
| O22 | 1.0.0's P1 to P3 | Closed by c27f56bb | Done | Done |

1.0.0's other findings, each checked at its place: P4 (the `ABSPATH` guard; gate 17), P5 ("Choose an image for %s"), P6 (PRIVACY.md's rows; the step logged), and second-pass 3 to 5 and 7 to 11 are closed by c27f56bb, second-pass 7 by the plugin's own list words (D-460). Two residues are minors here: the drop PRIVACY.md:111 omits (S14-12) and `WpLayerRenditions.php:241`'s docblock (S14-14). AUDIT-1.0.0.md:267 still names `wp_sprintf( '%l' )`, which D-460 replaced: a stale line, not a defect.

## Coverage

| Scope | Files | Lines | Read whole | Raised | Kept (should-fix, minor) | Refuted |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | 129 | 11,297 | All | 17 | 5, 12 | 0 |
| 2 | 144 | 18,253 | All | 27 | 9, 13 | 5 |
| 3 | 85 | 24,592 | All | 32 | 10, 20 | 2 |
| 4 | 60 | 10,480 | All | 18 | 8, 9 | 1 |
| 5 | 33 | 13,712 | All | 14 | 5, 9 | 0 |
| 6 | 64 | 12,226 | All | 28 | 6, 19 | 3 |
| 7 | 56 code files and SECURITY.md | 16,319 | Every request handler and what it calls; the admin screens' render code skimmed, as it reads no request | 7 | 2, 2 | 3 |
| 8 | 77 | About 11,800 | 63 whole, 14 printing or storing sites in part | 4 | 0, 4 | 0 |
| 9 | About 50 named, and the rest of `assets/src` | About 22,500 | 30 whole, 17 in part or searched, about 9,000 lines unread | 13 | 8, 5 | 0 |
| 10 | 521 | 100,027 | 13 whole (about 19,000 lines with the POT and .po); the rest machine-checked | 11 | 5, 5 | 1 |
| 11 | 516 | 87,018 | The POT's 1,280 strings; about 4,000 lines of code read in context; the rest searched | 22 | 4, 15 | 3 |
| 12 | About 60 | About 22,300 | About 13,000 lines whole, the rest in part | 12 | 4, 8 | 0 |
| 13 | Every test and public item | Tens of thousands | About 4,900 lines whole; the rest scanned by script | 13 | 4, 9 | 0 |
| 14 | 3 audits and each item's place | 819 lines of audits | All three audits; each item at its cited place | 14 | 3, 11 | 0 |
| **Total** | | | | **232** | **73, 141** | **18** |

Scopes 1 to 6 read every file in their area whole, and between them every file in `src/`, `assets/src` and `templates/` was read whole once for DRY and SOLID. Scopes 7 and 8 read some files in part by design: the request handlers and the printing and storing sites.

### Second pass owed

Scopes 9 to 13 did not read every file in their scope whole. Their findings stand, but milestone 17 owes a second pass, under the named dimensions, on what each skipped:

- **Scope 9 (Privacy, Accessibility):** `assets/src/builder/view.ts` outside 440-620, 1590-2075 and 2140-2790; `three/ar/webxr.ts` past line 120; `three/ar/quicklook.ts`; `style.scss` outside 3060-3500; `motion.ts`, `three/stage.ts` and `three/index.ts` (searched for reduced motion only); `admin/form/list.ts`, `table.ts`, `mount.ts` and `spec-tables-list.ts` outside the ranges read; `admin/form/style.css`; the admin templates `check.php`, `import.php`, `spec-table.php`, `spec-tables.php`, `spec-table-delete.php`, `part-specs.php`, `build-tab.php` and the three settings templates (searched for labels, roles and `aria`); `tickets.php` past line 45; `Service/SavedBuilds.php`, `Service/SpecImport.php`, `Adapter/WpWheelFaces.php`, `Front/BuilderPage.php`, `Service/IndexJobs.php` and `Install/Uninstaller.php` in part; and, not read at all, `admin/build-tab.ts`, `part-specs.ts`, `rows.ts`, `table-view.ts`, `describe.ts`, `three/*.ts` and the types (about 9,000 lines).
- **Scope 10 (Internationalisation, SEO):** every file of `src/` and `assets/src` but the 13 read whole was machine-checked only (gettext, `_n()`, number, date, price, CSS and link patterns), about 84,000 lines. Read in part: `BuilderView.php`, `StateRoute.php`, `OrderHooks.php`, `Labels.php`, `PrivacyHooks.php`, `CompareView.php`, `MyBuildsView.php`, `BuilderPage.php`, `StateAnswer.php`, `SiteTime.php`, `build-tab.ts`, `table.ts`, `rows.ts`, `index.ts`, `navigate.ts`, `spec-tables-list.ts` and `style.scss`. The templates were tokenized, not read.
- **Scope 11 (UX and content):** the 1,280 strings were read, but the code only around each: `BuilderView.php`, `Words.php`, `SavedBuildHooks.php`, `StateAnswer.php`, `PageHooks.php`, `Sentences.php`, the Build tab's `Save`, `Presets`, `Switches`, `Rules`, `Assembly` and `Refusals`, `CheckScreen.php`, the Cart's `Refusals`, `ShowHooks`, `AgainHooks` and `LineHooks`, `BuildCart.php`, `KitHooks.php`, `Updater.php` (strings only), `three.php`, `step.php`, `my-builds.php`, `spec-tables.php`, `index.ts` and `spec-tables-list.ts`; the other scripts, about 18,700 lines, were searched for English literals only.
- **Scope 12 (Performance, Resilience):** not read: `StateAnswer.php`, `BuilderView.php`, `StepShelf.php`, `BuildCart.php`, `three/stage.ts` beyond its context-loss lines, and the AR halves. In part: `KitHooks.php`, `MigrationRunner.php`, `WooPartLooks.php` past 200, `WpLayerRenditions.php`, `StartButton.php`, `Builder.php`, `SavedBuildHooks.php`, `ShowHooks.php`, `EmailHooks.php`, `SpecTablesScreen.php`, the Build tab and Part specs enqueues, `Updater.php`, `HttpManifestSource.php`, `SiteHealth.php`, `view.ts` outside 1600-2070, and `tests/Benchmark`.
- **Scope 13 (Testing, Upgrades):** the test bodies under `tests/Unit`, `tests/Integration`, `tests/e2e` and `tests/js` were scanned by script, not read; `tools/api-surface.php` lines 1-260 by search; `tools/upgrade/keep.php`, `seed.php` and `upload.mjs`; `Port/MigrationStore.php`; `Install/Migrations/SeedSpecTables.php`; `ci.yml` outside 222-290 and 376-500; HOOKS.md outside the sections cross-checked; and `src/Admin/BuildTab/*` but `Fields.php`.

## Appendix: refuted findings

Listed so they aren't raised again. The reason is the verifier's.

| # | Claim | Why it was refuted |
| --- | --- | --- |
| S2-8 | `BuildLines::room()` ignores `inStock`, so an unmanaged sold-out part can be raised in the cart | Its docblock limits it to the parts the shop counts on purpose. A sold-out part makes the build unsellable at any quantity, and `tidy()` refuses it on every cart view (`LineHooks.php:201-219`, `BuildLinesTest.php:322-328`) |
| S2-10 | `ChartNamesRepository` runs a query per chart in a loop and holds no SQL | D-800 records both: CRUD over raw SQL on core's tables, one `WP_Query` a chart. S12-5 keeps the cost as a minor note |
| S2-11 | `Sites` and `Schema` check a table's existence two ways | They never check the same tables, and run only on activation, deactivation and uninstall |
| S2-24 | The network dispatch is copied between `Activator` and `Deactivator` | Both already call `Sites::each()`; the rest is a four-line branch |
| S2-25 | The two renditions migrations are clones | `UnsizedRenditionsMigration::run` delegates to `RenditionsMigration`; the clone is the header and constructor |
| S3-24 | Transients used as storage for refused drafts | D-108: a one-view carry for an hour at most |
| S3-27 | The export prints dates as `Y-m-d H:i:s UTC`, and reads a product per part | The date form is D-222's, as S10-10 found. The per-part read is part of S3-9 |
| S4-8 | The assembly wording is written three times | D-1054 puts the rule in `AssemblyChoice::said()` and lets each surface word it its own way; the Yes/No meta is kept for the workshop and the REST API |
| S6-22 | `spec-tables-add.ts:100-102` builds a selector without `CSS.escape` | The only field is `cbuild_name`, written by the server; no input reaches it |
| S6-23 | The preset photo's types are hard-coded | A rider photo rightly takes JPEG, which layer types refuse; the server keeps no photo-type list |
| S6-25 | "Open from the address hash" is written twice | Different schemes and behaviours; the settling is already shared in `settle.ts` |
| S7-3 | The rate limit's tally races | D-112 and D-119 record the race and its reach, and leave a table to Zach |
| S7-4 | The abilities run the state computation uncounted | D-121, Zach's answer (For Zach, item 4) |
| S7-7 | Another manager can discard or replace a waiting import | D-076: one import in hand per shop; only Confirm is held to the sender |
| S10-10 | The export's dates don't go through `wp_date()` | D-222: one unambiguous form for any reader's language |
| S11-11 | "Choose myself" is unclear | SPEC-CONFIGURATOR.md:188 sets the words, and no Undo button sits beside it |
| S11-18 | "Picked in %1$s. Not made in %2$s." is telegraphic | DECISIONS.md:4543 records the sentence; no copy rule is broken |
| S11-22 | SPEC.md:416 still says "Make it a complete" | STANDARDS.md:298 forbids rewording the spec; D-253 records the divergence |

Claims dropped from findings that stand, so they aren't raised again either:

| # | Dropped claim | Why |
| --- | --- | --- |
| S1-2 | A shopper is offered a swap "for less" at no saving | `BuildSwaps.php:111-113` drops a swap for less unless it saves (D-397); the duplication stands as a minor |
| S2-2, S2-9 | Should-fix | D-1062 lists `Container`; D-289 records the parts table's keep rules, which `KeptLooksTest` covers |
| S2-7 | A stale option cache breaks an update; `alloptions` is touched | The schema version and the lock are read from the table; neither copy touches `alloptions` |
| S2-20 | The candidate map is built three times on the hot route | `BuildState::of` and `::check` serve different requests, and `offered()` is held per request |
| S3-1 | The two form descriptions have drifted already | The select is D-870's no-JS choice, the help is the same note cut to 140 characters, "(in)" is translated whole, and every limit matches |
| S3-10 | The start button's script is untested | `builder.spec.ts:10166-10510` run it on several themes |
| S3-12 | My builds prices a build twice with Undo | `name()` runs only for the build just deleted |
| S3-25 | `CheckCommand.php:85-93`'s branch is redundant | Without its `return` a clean catalogue would exit 1 |
| S4-3 | Four different role tests; an unreadable build reaches the hooks | Two tests; `linePurchasable` removes an unreadable build first |
| S4-4 | `ShowHooks` is a line from the ceiling | The class is 560 lines by gate 27's count |
| S4-9 | The wheel reader takes a different path on a host without a coder | Both answer null |
| S4-10 | The two `_cbuild_layer` writers apply different checks | Both check with `LayerCheck` |
| S4-14 | `edit_shop_orders` should be a constant | D-222 keeps it literal for WPCS and Plugin Check |
| S5-2 | The shift goes unseen with every test green | `builder.spec.ts:5770` holds it at 0 on the paths it presses |
| S6-4 | The sold-out card has drifted | It is a deliberate subset |
| S6-6 | A no-JS manager can save a mapping with no spec | `SettingsEditor.php:231` refuses it |
| S6-7 | `counted()` is affected | It substitutes a number |
| S6-8 | A cruiser kit's placeholder is the wrong shape | Neither property reaches the empty placeholder |
| S6-13 | The duration fallback disagrees | 0.2s equals 200ms |
| S6-14 | The snackbar is wrong in RTL | `inset-inline-start` already flips |
| S8-1 | A security finding | Only staff choose the file, in a staff save or a job, and WordPress decoded it first at upload |
| S11-2, S11-4, S11-6 | Should-fix | The bound is in the sentence; SPEC.md:254 glosses a preset as a ready build and fr_CA names the two apart; the build is listed on the page the notice lands on |
| S11-21 | The Spec tables empty state has no way on | The "Add a chart" form is on the same screen |
| S12-3 | No refill, a storm on every visitor | The first request refills what it reads; the cold cost is recorded |
| S12-6, S14-7 | The 80 ms budget unproven for two releases | CI holds it scaled on every merge, and M15's quiet rerun passed at 69.5 ms |
| S13-5 | No gate would see a parse error | `zip-lifecycle.sh` loads both files on PHP 7.4 in the heavy run |
