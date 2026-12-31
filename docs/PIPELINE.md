# The pipeline, for a developer joining

This is a short guide to how a change gets from your editor to a release. It is for a WordPress and WooCommerce developer new to this repository. [CLAUDE.md](../CLAUDE.md) lists every command and rule, and [docs/decisions/](decisions/README.md) holds the reason for each; read this first, then go there when you need the detail. Numbers like D-3863 are decisions: `docs/decisions/D-3863.md` says what was decided and why.

## The shape of it

Locally, the cheap and focused checks run before each commit, so most mistakes never leave your machine. CI runs everything on every push, on fresh sites, across the supported WordPress and WooCommerce versions and three browser engines. The local runs save you time; CI is the proof (D-1660). A merge waits for CI's full set, and a release is published only from a commit CI has passed.

## The local setup

You need PHP 8.5, Composer, Node.js and Docker. On the agency's Macs, Docker is OrbStack (`open -a OrbStack`), not Docker Desktop.

```sh
composer install && npm ci
composer hooks       # the pre-commit and pre-push hooks, and the merge drivers
npm run env:start    # the browser site and the integration site
```

**wp-env.** `npm run env:start` starts two sites with `@wordpress/env`: the browser site, which Playwright and Lighthouse drive (`.wp-env.json`, with Plugin Check installed), and the integration site, where PHPUnit runs inside WordPress (`.wp-env.tests.json`). Both run the newest supported WordPress, WooCommerce and PHP. `npm run env:oldest` switches them to the oldest supported pair and `npm run env:newest` back. A start fails if a site is not running the pinned versions, so a stale container can't pass for the real one.

**Lanes.** One checkout's pair of sites is a lane. There are three, so up to three worktrees can run their tests side by side without sharing a database:

| Lane | Browser site | Integration site | MySQL |
| --- | --- | --- | --- |
| 1 | :8898 | :8899 | wp-env's own |
| 2 | :8900 | :8901 | :8910, :8911 |
| 3 | :8902 | :8903 | :8912, :8913 |

The main checkout is lane 1. In a worktree, prefix a command with its lane: `bash tools/lane.sh 2 bash tools/verify.sh`. A lane runs one command at a time; a second waits for the first. Start, use and stop a checkout's sites in the same lane, and clean a lane through `npm run env:clean` in that lane, never with `npx wp-env clean` by hand. There is no fourth lane (D-311), and ports 8888 to 8897 belong to the agency's other plugins.

**The Linux lane.** CI's browser runners are Ubuntu on x86-64, which a Mac can hide differences from: a case-sensitive file system, Linux's browser builds, a slower machine. `bash tools/linux-lane.sh 2 <command>` runs a command in OrbStack's Linux machine, in a clean clone of your commit, on that lane's ports. Use it when CI fails and your Mac doesn't.

## What runs when

In the order a change meets them.

**The pre-commit hook** (`.githooks/pre-commit`). On the staged files only: phpcbf, Prettier and markdownlint fix what they can and re-stage it, then PHPCS and markdownlint stop the commit on what no tool can fix. A file staged in part is checked, not rewritten. It also runs the unit tests and checks that read a staged document. It takes seconds.

**/verify** (`bash tools/verify.sh`). Run it before every commit that touches code; a docs-only commit skips it. It runs its stages in order and stops at the first failure:

1. the static checks, PHP and JavaScript side by side: lint, PHPStan, deptrac, the grep gates, the unit tests with the domain's coverage floors and the API snapshot on one side; the generated types and `npm run check` (ESLint, Stylelint, markdownlint, Prettier, TypeScript, size, duplication, Vitest) on the other;
2. the build and the asset budgets;
3. with the lane's sites up: the integration suite, with unit and integration coverage merged against the 95 % floor;
4. the translation source checks, and Plugin Check on the built zip;
5. the browser tests that cover your change, which the focused picker chooses.

With the sites down, /verify still passes the first two stages and says plainly what it skipped. Each stage's output lands in `tmp/verify/`, and a failed stage prints its tail. Always run it with bash, as the script says; under zsh a failed gate once printed VERIFIED.

**The focused picker** (`bash tools/focused.sh`). /verify's browser stage asks the picker which tests cover what changed. It maps a PHP class to the specs of what it serves, a template to the classes that render it, a builder module to its specs by measured coverage, and a stylesheet partial to the specs that name its blocks. It runs the whole browser set instead when it can't place a change (shared styles, the tests' own support files, Playwright's config) or when the pick would cost more. `--dry-run` prints the plan and the reason for each test without running anything. It never replaces /verify or CI (D-324).

**The pre-push hook** (`.githooks/pre-push`). If the commits being pushed touch the builder's assets, a stylesheet, `package.json` or a build config, or hold a merge, it runs `npm run build` and `npm run budget` and stops the push if a budget is over. Otherwise it says so and exits at once (D-3863).

**A lane's handback** (`bash tools/handback.sh`). When work is split across worktrees, each lane runs this on its own commits before they are merged into the milestone branch: `composer check`, `npm run check`, the coverage and benchmarks where they apply, Infection and StrykerJS on the changed lines only, the build and budget, the translation checks, and the focused tests. It prints a block that must end "Handback: green." Where a lane can't run its browser step, it hands it to CI's full set on the lane's branch and won't go green until that run passes.

**CI** (`.github/workflows/ci.yml`). Every push and pull request. A first `scope` job decides what this change needs and runs the secrets scan; a change to the docs alone runs nothing. Then, in parallel:

- **static**: lint, PHPStan, deptrac, the grep gates, unit tests, the API snapshot, the dependency audits and the server benchmarks;
- **js**: the TypeScript, JavaScript and CSS standards, the generated types, and the asset budgets;
- **mutation**: Infection and StrykerJS, and a dry run of the release;
- **integration**: the legs, each on its own site: the oldest WordPress pair, the database and HPOS variants, object cache, Yoast, multisite, the benchmarks at 2,000 parts, and Lighthouse;
- **suite**: the integration suite on the newest pair, in shards;
- **browsers**: every Playwright project in shards, beside Plugin Check, the zip's install and the update from the previous release, after the i18n check. That check is strict on main, a tag, a pull request into main and a branch whose landing's `i18n:` commit is in: the committed POT must be current. On any other branch, a lane's, CI makes the POT, `.mo`, `.l10n.php` and JSON as the landing does (`tools/land-i18n.sh --no-commit`), checks them and commits nothing, so a lane's run is green and the steps after it run too (`tools/ci-i18n.sh`, D-3865);
- **visual**: the screenshot comparisons, a part of the browsers job beside the updates from published releases, run in Playwright's own Linux image (`tools/visual.sh`) so the baselines are one machine's pictures.

**The full set and the passed-code marker.** A draft pull request runs a lighter set: fewer legs, and one desktop and one phone engine. Marking it ready starts the full set: every leg, every browser project at every width, no-JS, French and right to left. A full run that passes leaves a passed-code marker, an artifact keyed to a hash of the code. A later run on the same code finds it and skips the heavy jobs, so adding a changelog line doesn't cost another hour. `gh workflow run ci.yml --ref <branch> -f job=all` runs the full set on a draft and leaves the marker too (D-3223); `-f job=<job>` runs one job, which proves a fix quickly but leaves no marker. A run whose i18n check made files that differ from the committed ones, a lane's, leaves the `i18n-made` artifact, and main's push and a pull request into main take no marker from it, so they always run their strict i18n check (D-3865).

**The merge.** Before opening the pull request, merge main into the branch: GitHub can't run the merge drivers that join the decision indexes and the `.po` files, so a branch behind main shows as conflicting and gets no CI. The pull request uses the template and carries a `changelog.d/` fragment. It merges once the full set is green.

**The tag and release.** On the merge commit on main, `git tag v<version> && git push --tags`. CI doesn't run again for the tag: `.github/workflows/release.yml` waits for main's run on that commit to pass, then builds the zip, its manifest and SBOMs, and publishes them to the releases repository that shops' updaters read. The job that holds the token runs nothing but `gh`.

## What each kind of gate protects

There are more than fifty grep gates and about a dozen tools. The header of `tools/gates.sh` lists every grep gate with its reason. Grouped by what they protect:

### The code's shape

- **Lint** (`composer lint`): WordPress-Extra, WordPress-Docs, VIP and PHP compatibility, with zero warnings.
- **PHPStan** (`composer analyse`): level 9 everywhere and 10 on the fit engine in `src/Domain`, with strict and deprecation rules. It also fails on unused public code and on a function over cognitive complexity 15.
- **deptrac** (`composer arch`): the layers in `docs/STANDARDS.md`. The domain may not reach WordPress; hooks may not hold logic.
- **Size and complexity**: 600 lines a class or module and 60 a method or function, in PHP and TypeScript, and 1,000 lines a test file. There is no exceptions list.
- **Duplication** (`npm run check`'s jscpd step): clones are held to a baseline that only shrinks.
- **The grep gates** (`composer gates`): the rules a linter can't express, such as SQL only in repositories, no `date()`, no outbound requests, no shop names in shipped code, no markup built in the shopper's scripts.

### Behaviour

- **Unit tests** (`composer test:unit`): PHPUnit 13, no WordPress; the domain is tested here.
- **Integration tests** (`composer test:integration`): PHPUnit inside a real WordPress and WooCommerce, for repositories, hooks, REST routes, orders and the cart.
- **The tests' own analysis** (gate 56, `tools/phpstan/analyse-tests.sh`): PHPStan at level 0 on the tests, with no site, so a test that would not load or run fails before CI's integration legs do. It catches a method that overrides its parent's or a trait's against PHP's rules, an unknown class (a lost use line) and a variable never set. The integration side reads PHPUnit 9.6 from `tools/integration/`, as the suite runs on it; `tests/Unit` reads PHPUnit 13. It takes about a minute cold and a few seconds from its cache, and the pre-commit hook runs it when a test's PHP is staged.
- **Browser tests** (`npm run test:e2e`): Playwright on Chromium, WebKit and Firefox at phone, tablet and desktop widths, without JavaScript, in French and right to left, with axe checking accessibility on each page it visits.
- **Visual**: screenshots against committed baselines, remade only on purpose.

### Strength of the tests

- **Coverage floors**: 100 % of lines and branches in `src/Domain`, 95 % of `src/` with unit and integration merged. No floor is lowered to make a run pass.
- **Infection** (`composer infection`): mutation testing on the PHP, 100 % in the domain and 98 % elsewhere.
- **StrykerJS** (`npm run mutate:js`): the same for the TypeScript, at 98 %, with every killable mutant killed.

### The shop

- **Plugin Check** (`npm run plugin-check`): wordpress.org's checks on the built zip; any error or warning fails.
- **The update from older releases** (`npm run upgrade`): the previous release installed with its own data, then updated to this one. Before a tag, `npm run upgrade:all -- --release` runs it from a set of releases chosen by risk.
- **Budgets** (`npm run budget`): the builder's script under 15 kB and styles under 10 kB, compressed, and limits on each admin screen and the 3D chunk.
- **Lighthouse** (`npm run lhci`): LCP, CLS, TBT and SEO on the builder page.
- **Benchmarks** (`composer test:benchmark`, `composer test:benchmark:integration`): the server's timing budgets, and 2,000 parts indexed and checked inside a request.

### The docs

- **Decisions**: every decision is a file under `docs/decisions/`, and gate 44 holds the files and both indexes in step. Add one with `php tools/gate-decisions.php --fix docs/decisions`.
- **Hooks and the API snapshot** (`composer api:check`): every public hook, filter and function is in `docs/HOOKS.md` with `@since`, in `tests/Fixtures/api-surface.json`, and in the changelog of its version.
- **i18n**: every string through the text domain, translator comments on placeholders, and the generated POT, `.mo` and JSON only in their own `i18n:` commit (`bash tools/land-i18n.sh`). CI holds the committed files current on main and its pull requests, and makes them itself on a lane's branch (D-3865).
- **Deprecations** (gate 57, `tools/gate-deprecated.php`, D-4280): an item the changelog's Deprecated section names carries `@deprecated <version>` where it is declared, with its home; a member `docs/HOOKS.md` makes public also calls `_deprecated_function()`.
- **Living documents**: gate 31 fails a doc that names a path or plugin member that isn't there, and gate 36 an em dash or exclamation mark in Markdown.

## A first change, end to end

Say you are fixing a bug in how a step's price is shown.

1. **Branch.** From the milestone branch, in a worktree under `work/worktrees/` if the main checkout is busy, on a free lane.
2. **Test first.** Write the test that shows the bug, at the lowest level that can: a unit test if the domain is wrong, an integration test if WordPress is involved, a browser test only for what only a browser shows. Run it and watch it fail; note the test's name and the line it failed with.
3. **Fix it,** and watch the test pass. Then break the fix on purpose and see the test fail again; that proves it tests the fix and not something nearby.
4. **Quick checks.** `bash tools/focused.sh --dry-run` shows what the change touches. `composer check` and `npm run check` take a few minutes and catch most things.
5. **/verify, then commit.** `bash tools/verify.sh`, then commit the test and the fix together. The message carries the red run: the test's name and the line it failed with. If the change adds a decision, a hook or a setting, its doc goes in the same commit.
6. **Push.** The pre-push hook runs if the change can move a budget. CI starts; you don't need a local `--full`.
7. **CI.** Open a draft pull request, or let the change ride with the milestone's. Watch the run; fix what it finds with a new commit, never by weakening a test.
8. **Review.** At the milestone's end, the spec and audit reviews read the diff against `docs/SPEC.md` and `docs/AUDIT.md`, and each finding is fixed with a test that fails without the fix.

## When something goes red

**Read the failure where it is.** Locally, /verify prints the failed stage's tail, and the whole output is in `tmp/verify/`. In CI, open the run's summary page first: each browser shard writes its failed tests there, with project, file and line, and the error's first line, so you can read a red even when GitHub has lost the job's log. The artifacts hold the rest: each browser shard's report is its `unit-*` artifact, Infection's logs are `infection-logs`, and the coverage summary is `coverage`.

**Load or real.** A test can fail because the machine was busy, not because the code is wrong. `bash tools/sort-failures.sh <report>` takes a Playwright JSON report or a PHPUnit JUnit file and runs each failed test again alone, five times. Five passes is "load"; anything less is "real". It only reports: it never turns a red green.

- **Real**: a bug. Write or keep the failing test, and fix the code.
- **Load**: run the whole set again on a quiet machine. A load label is never a pass on its own.
- **Flaky** (it fails and passes on the same code): fix it, or quarantine it with an open issue, the same day. Gate 32 fails a quarantine whose issue is closed.

**The rerun rules.** CI reruns a job by itself only where it said its runner was too slow: the benchmarks' runner check, the browser shards' and parts', and Lighthouse's, a red on LCP or TBT where the reports' median benchmarkIndex, which the job's summary prints beside the medians, is under 2,500 (`tools/lhci-runner.mjs`, D-4198) (`.github/workflows/rerun.yml`, `tools/rerun-slow-runner.mjs`, D-3862, D-3866). Where every failed job said so, or is a browser group that failed with its slow shard, the failed jobs rerun together; where another job failed for its own reason, the slow job reruns alone and that red stays. A run is rerun by itself at most twice; a third slow runner, and any other red, browser tests and a Lighthouse red on a runner at normal speed included, is a person's call, since a real failure can look like load. The rerun workflow runs from main alone, so a branch's run is rerun once the workflow is on main. Rerunning until it passes is not a fix. To reproduce CI's set locally, `bash tools/full-set.sh` splits it across your lanes, and `bash tools/linux-lane.sh` runs it on Linux.

**Never:**

- **`--no-verify`** on a commit or a push. If a hook is wrong, fix the hook.
- **Lower a floor or weaken a test** to make a run pass: coverage, mutation score, budgets, size limits. Moving a floor is the owner's call, with a decision.
- **`git stash`.** The stash list is shared by every worktree of the repository, so one checkout's stash or pop takes another's work. A hook (`tools/no-git-stash.sh`) refuses it for agents; humans keep the rule by hand. Commit to a branch instead.
- **Touch the demo or the live shop.** This repository works in wp-env and CI only.
- **Commit a secret,** or use a real address in a test (`shopper+N@example.com`).

## Where to read more

- [CLAUDE.md](../CLAUDE.md): every command, the rules, and what needs the owner's approval.
- [docs/STANDARDS.md](STANDARDS.md): how the code is written, layer by layer.
- [docs/AUDIT.md](AUDIT.md): the twelve dimensions a release is judged on.
- [docs/decisions/](decisions/README.md): why each rule is there, by number, with [an index by area](DECISIONS.md).
- The header comment of each script in `tools/` says what it does and why; `tools/gates.sh`, `tools/verify.sh` and `.github/workflows/ci.yml` are the ones worth reading whole.
