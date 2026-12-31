# Creative Skateboard Builder

Creative Skateboard Builder is a WooCommerce plugin that sells complete skateboards built from parts the shop already stocks. Skatehouse is the first shop. The plugin:

- checks fit from each part's specs;
- draws a picture of the build;
- keeps the total in view;
- gives each part its own cart and order line.

It is the agency's showpiece, built to the twelve-dimension audit in `docs/AUDIT.md`.

**Read before any code:** `docs/SPEC.md` (what to build; start with "What changed on 9 Nov"), then the milestone you're on in `docs/ROADMAP.md`.

**Read as needed:**

- `docs/PROJECT.md`: the shop, the phases, the agency's other plugins.
- `docs/STANDARDS.md`: how the code is written.
- `docs/AUDIT.md`: how it's judged.
- `docs/PIPELINE.md`: how the pipeline runs, from the pre-commit hook to the release, for a developer joining.
- `docs/UX-RESEARCH.md`: patterns P1 to P12, failures W1 to W9.
- `docs/DECISIONS.md`: what's decided, the index by area of `docs/decisions/`, one file a decision (`D-NNNN.md`), with [the index by release](docs/decisions/README.md). To add one: take the next number in your block, write `docs/decisions/D-NNNN.md` in a decision's shape (front matter with `status`, `date`, `release` and `area`, one of the index's areas; the title as `# D-n · Title · YYYY-MM-DD`; then the text and its `**Why:**` and `**Status:**`), list any number you leave unused under the index's `## Numbers not given`, and run `php tools/gate-decisions.php --fix docs/decisions`, which writes both indexes. A decision is amended by a new one, never renumbered, renamed or removed (D-3780).

## How each milestone runs

1. `/plan-milestone`: write the plan into `docs/reviews/M<n>.md`, with the risks under all twelve dimensions. Ask Zach anything that needs him before writing code.
2. Build. The spec's test cases come first. Run `/verify` (`bash tools/verify.sh`) before every commit (docs-only commits skip it). A push needs no local `--full`: CI runs the set on every push, `gh workflow run ci.yml --ref <branch> -f job=all` runs the full set on a draft and leaves the passed-code marker (D-3223), and a merge waits for it green. Run `bash tools/verify.sh --full` locally only to reproduce a CI failure or when CI can't answer, and batch landings into one push, since a newer push cancels the run before it (D-1660). Before a commit its browser step runs only the tests that cover the change, unless the change is in the builder's script, a template, a stylesheet or the tests' support (D-567). Keep commits small and green. A lane commits `languages/*.po` alone; once the lanes' commits have landed, `bash tools/land-i18n.sh` makes the POT, `.mo`, `.l10n.php` and JSON again on the landing tree, in one `i18n:` commit (D-922).
3. `/audit-milestone`: the `spec-reviewer` and `auditor` agents read the diff since the last tag. Fix every blocker and should-fix with a test that fails without the fix, then write the review.
4. Open a draft pull request with the template and a `CHANGELOG.md` entry, and mark it ready once the gates pass locally (D-041). Claude merges once the full CI run is green, and tags the release. Claude in Cowork then reviews the release, on the demo and in the code, and its fixes go into the next milestone (D-223).
5. Clean up. Once a landing is pushed, `bash tools/land-done.sh <milestone branch> <worktree>…` removes each landed lane's worktree, branch and sites, the day it lands, not at the milestone's end (D-1047, D-2720). After the tag, `bash tools/release-tidy.sh <tag>` removes what the tag holds and puts the main checkout on main (D-2721), and each `/plan-milestone` starts with `bash tools/tidy.sh --report`, which deletes nothing (D-2722).
6. Stop. Don't start the next milestone until Zach says "Milestone N is approved". The next `/plan-milestone` tags the merge: `v0.<n>.0`, and `v1.0.0` for milestone 10 (D-236).

## Commands

- `composer install && npm ci`
- `composer lint`: PHPCS with WordPress-Extra, WordPress-Docs, WordPress-VIP-Go and PHPCompatibilityWP (8.5-), and three of slevomat/coding-standard's sniffs: typed class constants (outside the files loaded below the PHP floor), constants first, sorted use lines (D-3464); zero warnings
- `composer analyse`: PHPStan 2, level 9 on `src/` and level 10 on `src/Domain`, with the WordPress and WooCommerce stubs, the strict, deprecation and disallowed-calls rules, ShipMonk's dead-code detector, which fails on unused public code, its baseline (`phpstan-dead-code-baseline.neon`) empty, and gate 35 refuses an entry (D-1196, D-1571), and `tomasvotruba/cognitive-complexity`, at most 15 a function or method, the class rule off (D-1475, D-1585). It runs through `tools/phpstan/analyse.sh`, which fails a run that exits 0 having read no rule (D-1574)
- `composer arch`: deptrac's layers
- `composer gates`: `tools/gates.sh`. It checks:
  - SQL outside repositories;
  - banned functions and `date()`;
  - `strict_types`, and the direct-access guard outside the domain;
  - outbound requests;
  - WordPress, words, untyped throws and top-level statements in the domain;
  - em dashes and banned words in the POT;
  - the builder block's version in `block.json` not the plugin's (gate 16);
  - an mbstring case change with no `function_exists()` fallback (#72);
  - `.gitattributes`' export-ignore lines against `.distignore`, and every tracked dotfile on both (D-346);
  - a merge's conflict marker left in any tracked file (D-347);
  - `readme.txt`'s Features naming no feature of the release's minor version (gate 21);
  - SQL on WordPress's or WooCommerce's own tables in `src/Repository/` or `src/Install/`, unless `tools/core-tables-allowed.txt` lists the file with its decision (gate 22);
  - a word written into a field's suffix, where the unit is the shop's language's (gate 23);
  - under `pipefail`, a command that streams piped into `grep -q`, `grep -m` or `head` (D-1035), or one whose errors go to `/dev/null` piped on (D-3471);
  - a commit since `origin/main` not headed `i18n:` that carries the POT, a `.mo`, a `.l10n.php` or `languages/*.json` (D-922, D-1080);
  - ShellCheck 0.11.0 on every tracked shell script, with `.shellcheckrc` (`tools/shellcheck.sh`, pinned as actionlint is; D-467);
  - a job of `release.yml` that holds the token and runs anything but `gh`, and the release plan's cases.
  - a living document citing a path or a plugin member that isn't there (gate 31, D-1502);
  - a test's quarantine citing an issue that is not open (gate 32, D-1253);
  - a cast through `unknown` in the plugin's TypeScript (gate 33), and an `!important` without its reason beside it or before its rule (gate 34, D-1501, D-1575);
  - any entry in the size list or the dead-code baseline (gate 35, D-1571);
  - em dashes and exclamation marks in tracked Markdown, a shop's name in shipped code, and an address in the tests and tools outside example.com, .org or .net (gates 36 to 38, D-1572);
  - a translator comment missing or differing for a string with placeholders (`tools/i18n-translators.sh`, D-1500).
  - in a file loaded below the PHP floor, a typed constant, a PHP 8 type PHP 7.4 reads as a class, or a catch with no variable (gate 39, D-2002, D-2942);
  - a version `docs/SECURITY.md` walks in fewer than ten of A01 to A10 (gate 40, D-2014);
  - the builder reaching outside its root unless `tools/outside-root-allowed.txt` lists the file, and a stale entry there (gate 41, D-2017);
  - a `unit-*` artifact uploaded without `overwrite: true` (gate 42, D-2078);
  - a release without its `docs/A11Y.md` section and results row, or its benchmarks (gate 43, D-2446);
  - the decisions out of step: a file whose name is not its title's number, or whose front matter is not its date, a release and one of the index's areas; `docs/DECISIONS.md`'s index lines or `docs/decisions/README.md` not exactly what the files write, one line each in number order; or a number up to the highest given that is neither a decision nor listed under `## Numbers not given` (gate 44, `tools/gate-decisions.php`, D-2786, D-3780). Before the split, the same of the single file;
  - in `tests/e2e`, a test's own option named under the plugin's prefix, unless `tools/e2e-options-allowed.txt` lists it with its decision (gate 45, D-2864);
  - a test file under `tests/` over 1,000 lines, the fixtures and snapshots left out (gate 46, `tools/gate-size-tests.php`, D-3467, D-3735);
  - in `tests/e2e`, a fixed wait without a comment above it starting "Fixed wait:" (gate 47, D-3589);
  - a test reaching a member of the plugin's that is not public, unless `tools/reflection-allowed.txt` lists it with its decision (gate 48, `tools/gate-reflection.php`, D-3588);
  - `docs/SECURITY.md`'s walk saying of a release's diff what the diff shows false (gate 50, `tools/gate-walk-claims.php`, D-3600);
  - a log line `docs/PRIVACY.md` does not list, or an export that does not say where it stops (gate 51, `tools/gate-log-rows.php`, D-3601);
  - a release's benchmarks without its builder's files, its Lighthouse medians or its run with Redis (gate 52, D-3606);
  - a class under `src/` that no integration test reaches, which the focused picker would run the whole suite for, unless `tools/php-tests-whole.txt` lists it with its decision (gate 54, `tools/php-tests.mjs --check`, D-3740);
  - a string the code gives the text domain with no translated entry in a `languages/*.po`, read with no site, also run by the pre-commit hook and the handback (gate 55, `tools/i18n-strings.php`, D-3991);
  - a test PHP would refuse to load or run: a method overriding its parent's or a trait's against PHP's rules, an unknown class or function, a variable never set. PHPStan at level 0 reads `tests/Integration`, `tests/Support` and `tests/Benchmark` on PHPUnit 9.6 (`phpstan-tests.neon`) and `tests/Unit` on PHPUnit 13 (`phpstan-tests-unit.neon`), with no site. The pre-commit hook runs it when a test's PHP is staged, and the handback's `composer check` runs it too (gate 56, `tools/phpstan/analyse-tests.sh`, D-4020).
  - an item a Deprecated section of `changelog.d/`, or of CHANGELOG.md's [Unreleased] entry or the plugin's own version's, names that `src/` still declares without `@deprecated <version>`, or, public in `docs/HOOKS.md`, without `_deprecated_function()` (gate 57, `tools/gate-deprecated.php`, D-4280).
- `composer test:unit`: PHPUnit 13, no WordPress. `composer test:unit:parallel` runs the same suite under paratest, one process a core: `composer check`'s unit step uses it with `--stop-on-defect`; the coverage runs, Infection, CI and the pre-commit hook stay on PHPUnit (D-3739)
- `composer test:coverage`: unit tests with the domain's floors: 100 % of lines and branches in `src/Domain` (Xdebug's path coverage, since pcov measures lines only). The path step runs only when the change since the base (`CBUILD_DIFF_BASE`, else the upstream, else `origin/main`) touches `src/Domain/`, `tests/Unit/Domain/`, a unit test naming an `App\Domain` class, `phpunit*.xml*`, `tests/bootstrap*.php`, `tools/coverage.sh`, `composer.lock` or the PHP version; otherwise it prints "Domain path coverage: skipped" and passes, the line floors still read. `CBUILD_COVERAGE_PATH=always` forces it, and CI sets it for a full manual run and every run on main and tags (D-3741)
- `composer test:coverage:all`: the unit and integration suites' line coverage merged, with the floor: 95 % of all of `src/`, each file's direct-access guard left out (D-050, D-061). Needs the integration site, which `npm run env:start` starts with Xdebug in coverage mode. `CBUILD_COVERAGE_DRIVER=pcov` runs the integration half with pcov and Xdebug off (`tools/pcov.sh` builds it into the cli container), about 2.7 times faster, and /verify uses it; `=xdebug` forces Xdebug on both halves (D-312). In CI the integration suite runs in three shards (`tools/integration-shards.php`), and `CBUILD_COVERAGE_SHARDS=<folder>` merges their reports in place of a run of the suite (D-323). `php tools/integration-shards.php weigh <folder>` writes each class's time from a green run's shard reports into `tools/integration-shards.json`, and `node tools/e2e-shards.mjs weigh <folder>` each browser spec's into `tools/e2e-shards.json`; commit both once a milestone, as each plan fails once a quarter of its classes or specs have no time (D-1539, D-3350)
- `bash tools/verify.sh [--full [--split <lane> <checkout>]]`: /verify's steps in order, stopping at the first failure. One run a lane, and a stopped run stops the suite in the container too (D-567). `--split` runs chromium-phone in another lane's clean checkout at the same commit, beside chromium-desktop here (D-570). `--full` starts its browser step with the fresh-lane check and ends with `npm run upgrade` on the lane's browser site (D-880, D-1084). Each step's output is in `tmp/verify/`, and a failed step prints its tail (D-1520); every run, a failed one too, appends a line to `tmp/verify/history.jsonl` (`tools/run-history.mjs`: commit, changes, lane, times, each step's status and seconds, the tests counted; D-3779); the quick checks (lint, analyse, arch, gates, api:check, the types and each part of `npm run check`) run side by side before any long step, and all their failures print before the run stops (D-1536, D-3870). Before a commit the browser step runs what `focused.sh --browser-only` picks: a mapped builder module's tests by the browser map (W5-cov, D-1473), a PHP class's specs by what it serves (D-1531). It runs a template's specs by the classes that render it (D-3733), a piece partial of the builder's styles' specs by the blocks they name, on every engine (`tools/style-map.json`, D-3746), and whole for a builder module the map can't place, a template nothing places, a shared or unmapped stylesheet, the tests' support or Playwright's config, for a change `focused.sh` can't map, and when the plan would cost more (D-1530). It runs nothing when `focused.sh`'s last run passed the same tests on the same tree and lane (D-1537)
- `bash tools/full-set.sh [--dry-run] [<lane>:<checkout>…]`: WebKit's and Firefox's three widths, chromium-tablet, no-js, fr-ca and rtl, the visual run and the update, split over this checkout's lane and the clean checkouts given, each moved to this commit, to reproduce a failure of CI's full set (D-1660). Each lane's output is in `tmp/full-set-<lane>.log` (D-1538)
- `bash tools/fresh-lane.sh [<base-ref>]` (in a lane: `bash tools/lane.sh 2 bash tools/fresh-lane.sh`): the lane's sites cleaned and started again (`npm run env:clean`, `env:start`), then the browser tests the change since `<base-ref>` touches (default: the branch's upstream, else `origin/main`), once, so a test that leans on what an earlier run left fails before CI. `verify.sh --full` runs it (D-1024, D-1084)
- `composer focused` / `bash tools/focused.sh [--dry-run] [--browser-only | --integration-only] [<base-ref>]`: before the full /verify, only the integration and browser tests that cover what changed since `<base-ref>` (HEAD: the working tree), with the reason for each, and the browser projects the change needs: every engine for a stylesheet or a builder module that handles input (`tools/engine-input.txt`, D-3860), fr-ca and rtl for words (D-919, D-1030); in a lane, `bash tools/lane.sh 2 bash tools/focused.sh`. It never replaces /verify (D-324). `--integration-only` prints the whole plan but runs no browser test, for the handback that hands its browser step to CI (D-3777). `--landing [<base-ref>]` is the landing tree's run before its push: the handback against `origin/main` (fetch it first) or the base given (D-1836)
- `bash tools/phone.sh` (in a lane: `bash tools/lane.sh 2 bash tools/phone.sh`): phones on the Mac's Wi-Fi reach the lane's browser site at `https://<mac>.local:8920/`, and the AR proof page at `/ar-proof/`, through mkcert and a proxy on the LAN address alone. Never a tunnel, the demo or CI (D-915, D-1036)
- `bash tools/sort-failures.sh <report>`: each failed test of a Playwright JSON report or a PHPUnit JUnit file run again alone five times, labelled load or real. It only reports; a load failure still needs a quiet rerun of the whole set (D-920)
- `composer hooks`: registers the merge drivers that join the decisions' two indexes (`docs/DECISIONS.md`, `docs/decisions/README.md`) and the `.po` files by entry (D-462, D-463, D-3780; a conflict the driver leaves in an index is settled by taking either side and running `php tools/gate-decisions.php --fix docs/decisions`), and turns on `.githooks/pre-commit` (phpcbf and PHPCS on staged PHP in the lint's scope, Prettier on staged files in the format's scope, markdownlint-cli2 on staged Markdown, re-staged; a file staged in part is checked, not rewritten; D-313), and the unit tests and checks that read a staged doc (D-921, D-1031), and `.githooks/pre-push` (`npm run build` and `npm run budget` when the commits pushed change the builder's assets, a stylesheet, `package*.json`, a webpack config or a tsconfig, or hold a merge; it says why it ran or that it didn't, and stops the push on OVER; D-3863)
- `composer test:benchmark`: the server budgets
- `composer test:benchmark:integration`: `tests/Benchmark` in the integration site with Xdebug off: 2,000 parts indexed, exported, checked and dry-run, each inside a request. On a shared runner (`CBUILD_BENCHMARK_SHARED=1`) it first times the runner in the site's CLI and fails at once, naming the runner and its ratio, when it is over `RunnerSpeed::MOST` (2.5) times the calibration (D-3778); CI reruns a job failed so, as it does a browser job whose runner check failed, at most twice a run (D-3866)
- `composer infection`: 100 % MSI on `src/Domain`, 98 % elsewhere (D-750). In the domain, a mutant only static analysis catches must be in `tools/infection-static-allowed.txt` (D-063)
- `composer infection:diff`: CI's pull request run, on the lines changed since `CBUILD_DIFF_BASE` (default `origin/main`). A lane runs it against the milestone branch before landing (D-465)
- `composer api:check`: the public API against `docs/HOOKS.md`, `tests/Fixtures/api-surface.json` and the changelog's entry for each item's version. `composer api:snapshot` rewrites the snapshot; do it, `HOOKS.md` and the changelog in the same commit as the change
- `composer check`: lint, analyse, arch, gates, unit tests and api:check
- `npm run env:start`: two wp-env environments on WordPress 7.2, WooCommerce 11.4.0 and PHP 8.5: the browser site at :8898 (`.wp-env.json`, with Plugin Check) and the integration site at :8899 (`.wp-env.tests.json`, D-047). It, `env:stop` and `env:clean` run through `tools/wp-env.sh`, which gives each site its lane's port. `npx wp-env start` starts the browser site alone; a command for the integration site takes `--config=.wp-env.tests.json`, and `--xdebug=coverage` when it starts it. `npm run env:oldest` switches to WordPress 7.0 with WooCommerce 11.2.0 (`-- --start` starts both sites on it), and `npm run env:newest` back. Every start fails unless its site runs the pins in force (D-548), each site's PHP is checked on every request (`tools/opcache-revalidate.sh`, D-3465), and under CI a start that fails on a download is tried again (D-565). `@wordpress/env` is pinned to the major Creative Search uses (^12). Search still runs its integration suite in wp-env's built-in tests site, which wp-env 12 deprecates
- `bash tools/worktree-done.sh [--dry-run] [--into <ref>]… <worktree>`: once a lane's or an agent's work has landed, removes its worktree, its branch and its own wp-env sites. It refuses the main checkout, a worktree with changes, and one with a commit whose subject is on none of `origin/main` and the `--into` refs (D-1047)
- `bash tools/lane.sh <1|2|3> <command…>`: runs a command in a lane, a checkout's own pair of sites, so a worktree can run /verify beside the main checkout. Lane 1 is :8898 and :8899; lane 2 is :8900 and :8901 (MySQL :8910, :8911); lane 3 is :8902 and :8903 (MySQL :8912, :8913). It sets `CBUILD_PORT` and `CBUILD_TESTS_PORT`, which every script, Playwright and Lighthouse read. Start, use and stop a checkout's sites in the same lane. A lane runs one command at a time: a second waits, or with `--no-wait` stops and names the holder (D-918). No fourth lane (D-311)
- `bash tools/linux-lane.sh <1|2|3> <command…>`: a command in OrbStack's Linux machine, Ubuntu 26.04 on x86-64 as CI's browser runners (`CBUILD_LINUX_ARCH=arm64` for the static and js jobs'), in a clean clone of HEAD's commit on the lane's ports and inside its lock, for what a Mac's lanes hide: a Linux user and file system, Linux's browsers, a slower machine. The first run makes the machine and sets it up (`tools/linux-lane-setup.sh`); the tree must be clean (D-1083)
- `gh workflow run ci.yml --ref <branch> -f job=<job> [-f part=<text>] [-f form=draft]`: one CI job by hand (`static`, `js`, `mutation`, `integration`, `suite` or `browsers`), or `all` of them, as a full run would run it, or a draft's with `form=draft`, with `part` keeping only the legs, or the browser groups and parts, whose name holds it (`tools/ci-pick.sh`). `browsers` runs every browser leg's group: Plugin Check, the zip and the update, and each project's shards (`tools/e2e-shards.mjs`, D-1479). Only `all` with no `part` leaves the passed-code marker (D-3223); its mutation testing takes the branch's changes against main (D-1082)
- `composer test:integration`: PHPUnit 9.6 from `tools/integration/`, inside the integration site, as Search's `tools/integration.sh`. The variants are `composer test:integration:hpos-off`, `:hpos-sync`, `:multisite` and `:object-cache`. `:object-cache` starts a Redis 8.10 server on wp-env's network with Redis Object Cache 3.0.1's drop-in, and removes both after (`tools/object-cache.sh`, D-066). `composer test:integration:yoast` puts Yoast SEO 28.9 in the integration site, runs the tests that need it alone, and removes it (`tools/yoast.sh`, D-102)
- `npm run upgrade` / `npm run upgrade:all`: the update from the newest published release, or from each release a shop could update from by the support floor in `tools/upgrade-releases.sh` (unset: the previous release alone), each with that release's own kits and data made on it, on the browser site. `npm run upgrade:all -- --release` runs before every release tag: from `supported_from` (1.0.0), the two most recent releases, each release whose schema changed, the last of each earlier major, and `supported_from` itself. Releases before the previous one update deactivated. `--every` is a deprecated alias (D-232, D-549, D-2046)
- `npm run build` / `npm run start`: `wp-scripts --experimental-modules` (script modules, Interactivity API)
- `npm run types`: the state route's TypeScript types, generated from its JSON Schema. CI fails if the tree changes
- `npm run lint:md`: markdownlint-cli2 on every Markdown file git doesn't ignore, with the rules `.markdownlint-cli2.jsonc` sets (D-345)
- `npm run check`: ESLint (with `eslint-plugin-sonarjs`'s `sonarjs/cognitive-complexity` alone, at most 15 a function in `assets/src`, D-1475), Stylelint, markdownlint, Prettier, `tsc --noEmit`, `private-apis` (`tools/private-apis.mjs`: no bundled WordPress package reaches into a private API of a script WordPress provides, D-553), `duplication` (jscpd's clones against `tools/duplication-baseline.json` and `tools/duplication-tests-baseline.json`, lists that only shrink: an entry added since the merge base with `origin/main` fails unless `--update --admit <D-number>` recorded the decision that admits it; D-1033, D-3468), `size` (`tools/gate-size-ts.mjs`: gate 27's ceilings on the TypeScript, 600 lines a module or class and 60 a function, D-1117), `browser-map` (`tools/browser-map.mjs --check`: every builder module in one of the browser map's lists, D-1243) and Vitest, with fast-check's property tests on each TypeScript decoder of input the page doesn't control (D-2643, D-2499)
- `npm run mutate:js`: StrykerJS on the plugin's TypeScript, the builder's and the admin's (98 %). `-- --diff <base-ref>` mutates only the lines changed since `<base-ref>`'s merge base, new files whole, as CI's pull request run does, and passes when no TypeScript line changed; `-- --incremental` reuses the last run's results (D-465, D-1081)
- `npm run budget`: the builder's script under 15 kB and its styles under 10 kB, and each admin screen under 170 kB (174,080 B): the screen's own script plus the shared admin kit, as a page loads them (D-553, D-681); compressed with Brotli at quality 11; the 3D chunk with AR's beside it under 200 kB, compressed with gzip at level 9 (#139, D-908), each DataViews chunk a screen loads once drawn held to the screens' line as part of that screen (D-680), and the graphic editor's chunk under 5 kB, compressed with Brotli (D-2157)
- `npm run test:e2e`: Playwright with axe. The projects are `chromium-desktop`, `chromium-phone`, `webkit-desktop`, `webkit-phone`, `firefox-desktop`, `firefox-phone`, `no-js`, `fr-ca`, `rtl` and `visual`. `visual` runs only in Playwright's Linux container, through `bash tools/visual.sh` (CI's `Browser (visual)` job runs it, beside the newest leg (D-258); `--update-snapshots` remakes the baselines, on purpose only), so its baselines stay stable
- `npm run lhci`: Lighthouse CI on the builder page (LCP, CLS, TBT, SEO)
- `npm run plugin-check`: builds the zip and runs Plugin Check on it in wp-env. Any error or warning fails
- `composer i18n:pot` / `composer i18n:check` / `composer i18n:compile`: run inside wp-env. `composer i18n:check-po` checks the committed POT and `.po` files without making the POT again; `tools/land-i18n.sh` runs it after its own `i18n:pot` (D-1535) (`.mo`, `.l10n.php` and script JSON)
- `bash tools/land-i18n.sh` (in a lane: `bash tools/lane.sh 2 bash tools/land-i18n.sh`): on the landing tree, once the lanes' commits are in, `composer i18n:pot`, `i18n:po`, `i18n:compile` and `i18n:check`, and what they made committed alone as "i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes". It refuses a tree with changes, and commits nothing where the files already match (D-922). `--no-commit` makes and checks them and leaves them in the tree: CI's i18n check on a lane's branch, through `tools/ci-i18n.sh`, where main, a tag, a pull request into main and a branch whose landing's `i18n:` commit has its `.po` changes behind it keep the strict `composer i18n:check` (D-3865)
- `bash tools/lane.sh <n> bash tools/handback.sh <wave base> [--ci-run <id>]`: what a lane agent runs on its own commits before it reports, and pastes the block it prints, which must say "Handback: green." On the change since its merge base with `<wave base>`: `composer check`, `npm run check` and the types; the domain's coverage, the benchmarks and the audits where they apply; `composer infection:diff` and `npm run mutate:js -- --diff` on the changed lines; the build and the budget; `composer i18n:check` with the translators gate; `tools/decisions-kept.sh`, every decision on `<wave base>` still at HEAD with its title (D-2787); and `focused.sh` on the lane's sites, or the full /verify where it can't map a change. The steps that share no file run side by side, in groups (the PHP checks, the unit coverage, the server's budgets, Infection, the types then the build and the budget, npm's checks, StrykerJS), and `i18n:check` and `focused.sh` run last (D-3734). Every step runs and a red one fails it, as does an untracked file left under `tests/`. With the lane's sites down, `i18n:check` and `focused.sh` fail saying so, and run nothing (D-3776). Where the lane can't run its browser step (a change to `tests/e2e/support`, its mu-plugins or fixtures, or `playwright.config.ts`, or a plan `focused.sh` would run whole), it hands it to CI's full set on the lane's branch: `focused.sh --integration-only`, /verify with `CBUILD_VERIFY_BROWSER=ci`, and a last step that prints `gh workflow run ci.yml --ref <branch> -f job=all` and fails until `--ci-run <id>` names that run green at HEAD with its passed-code marker (a lane's run is green at its i18n check since CI makes the generated files there as the landing does, D-3865; one red only at CI's strict i18n check, made before, still counts, D-922). A green full run at HEAD also stands in for the lane's sites in `i18n:check` and `focused.sh` (D-3777). The block ends with a `Tokens:` line the lane agent fills in with the tokens it has used before pasting, and the run appends its line to `tmp/verify/history.jsonl` (D-3779). `tools/landing-selftest.sh` holds its steps to CI's static, js and mutation jobs (D-1832 to D-1835)
- `php tools/split-decisions.php [--check] [--next <version>]`: the single `docs/DECISIONS.md` split into `docs/decisions/D-NNNN.md`, one a decision in MADR's shape with its release (the first tag that holds it, else the release being built), and the two indexes; it proves the round trip byte for byte and that gate 44 passes, or writes nothing. Deterministic: a landing drops the split's commit, merges the lanes and runs it again (D-3780)
- `php tools/changelog.php --assemble <version> <date>`: puts `changelog.d/`'s fragments into CHANGELOG.md's release entry before the release's pull request; `composer changelog:check` (in `composer gates`) holds their shape (D-464)
- `composer audit:deps`: `composer audit` and `npm audit --omit=dev`
- `composer build`: `tmp/creative-skateboard-builder-<version>.zip`, without dev files
- `git tag v<version> && git push --tags`: run on the merge commit on `main`. `release.yml` publishes to `zachatkinson/creative-releases` once CI has passed on that commit. The zip anyone installs is the release's

## Rules

- **Layout.** PSR-4 under `src/`, in the layers `docs/STANDARDS.md` sets out; deptrac enforces them. `src/Domain` has no WordPress in it; if a domain class needs a shim to be tested, it's wrong.
- **One engine.** Hooks call services and hold no logic. There is one fit engine, in `src/Domain`, and the browser never decides fit or price.
- **Data access.** SQL only in `src/Repository/` and `src/Install/`, always prepared. Products and orders only through WooCommerce's CRUD.
- **Trust.** Nothing from the browser is trusted. Picks are IDs, re-validated on every use, and prices are the server's.
- **Markup.** One template per piece of the builder, rendered by the server and re-rendered by the store. On the shopper's pages no markup is built in JavaScript, and the store is private. The admin's React (DataForm and DataViews) is drawn from one PHP field description, over the server's form, whose controls it writes back to, and the server decides (D-830).
- **Strings.**
  - Every string goes through the text domain, and the domain returns codes, not English.
  - No concatenated sentences; `_n()` for counts.
  - Prices through `wc_price()`, units through the translatable patterns.
- **Time.** Times through the Clock (UTC), never `date()`, `time()` or MySQL `NOW()`.
- **No outbound requests** but the update manifest.
- **Nothing shop-specific in code.** No Skatehouse names. Shop choices are settings, or another plugin's answer to a hook.
- **Copy.** Plain words and sentence case. No em dashes, superlatives, exclamation marks or templated constructions.
- **Documentation:**
  - every public API item in `docs/HOOKS.md` with `@since`;
  - every setting in `docs/SETTINGS.md`;
  - everything stored in `docs/PRIVACY.md`;
  - every decision you make yourself as its own file in `docs/decisions/`, with its reason (D-3780);
  - a `CHANGELOG.md` entry per milestone, written in lanes as `changelog.d/` fragments (D-464).
- **Check before relying.** Where the spec names a WordPress or WooCommerce hook, function or event, confirm it in the source wp-env installed. Record any difference in `docs/DECISIONS.md` with the file and line.
- **Tests.**
  - The spec's cases come first.
  - A bug gets a failing test first, and a fix gets a deliberate-break run.
  - A test and the code that passes it go in one green commit, and its message carries the red run: the test's name and the line it failed with (D-065).
  - No floor is lowered and no test weakened to make a run pass.
  - A flaky test is fixed or quarantined with an issue the same day.

## Ask Zach before

- adding a run-time dependency, or a dev tool these docs don't already name;
- adding or changing a table after milestone 1;
- renaming or removing anything public;
- moving a floor;
- deciding anything the spec leaves to the owner;
- deferring a should-fix.

## Never

- Touch the demo (zachatkinson.com/demos/skate) or the live shop. This repository works in wp-env and CI only.
- Commit a credential, key or token. Secrets live in GitHub's secrets.
- Use a real person's address in tests (use `shopper+N@example.com`), or send mail outside wp-env.
- Change a sibling repository. When this brief says "as Creative Search", read `~/web-projects/creative-search` to see how, and copy the approach here.

## Quirks, learned in the sibling repositories

- Docker on this Mac is OrbStack (`open -a OrbStack`), not Docker Desktop.
- wp-env uses :8898 and :8899 (lane 1), :8900 and :8901 (lane 2) and :8902 and :8903 (lane 3); a lane's MySQL ports are in 8910 to 8919. Ports 8888 to 8897 belong to Stockroom, Search, Shipment Tracking, Restock and Reviews.
- The WordPress core test suite still needs PHPUnit 9.6. It lives with the Yoast polyfills in `tools/integration/`, a Composer project of its own. Register the plugin's Composer loader behind PHPUnit 9.6's, or PHPUnit 9.6 loads PHPUnit 13's classes and dies (Search D-021, D-023).
- The WordPress suite never reinstalls Action Scheduler's tables. Don't let a test depend on state another left behind (Search `reviews/M1.md`).
- `composer.json` pins `platform.php` to `8.5.99`, so no dependency can need more than the floor.
- Plugin Check doesn't read `phpcs.xml`. Suppress a sniff it runs inline (`phpcs:ignore` with `-- reason`), not in the ruleset.
- Run PHPCS through `composer lint`: it sets `error_reporting`, so PHP 8.5's deprecations from the sniffs don't swamp the report.
- The WP-CLI stubs don't cover WordPress 7. Stub the WP-CLI symbols PHPStan needs by hand in `tools/`.
- Firefox under Playwright on macOS 27 needs `CFFIXED_USER_HOME` set to a fresh directory (Search D-022).
- The demo's host has no SSH or WP-CLI. Anything a shop needs must also work from wp-admin.
