---
name: verify
description: Run every local gate (lint, analysis, architecture, grep gates, unit tests with the coverage floors, the API snapshot, the JavaScript, CSS and type checks, the asset budgets), plus the integration tests, Plugin Check and the browser tests when wp-env is up. Invoke before every commit. A push needs no local --full: CI runs it (D-1660).
---

Run `bash tools/verify.sh` (in another checkout, `bash tools/lane.sh <n> bash tools/verify.sh`). It runs the steps below in order, stops at the first failure, and ends with `VERIFIED` or a `FAILED:` line. Report a failure's output verbatim: each step's whole output is in `tmp/verify/<n>-<step>.log`, and a failing step prints its last lines and the log's path (D-1520). Docs-only commits skip this skill. Run it in bash, in the background for a long run, and read its last line: `grep -E 'FAILED|VERIFIED'`.

A push needs no local full run: CI runs the set on every push, and a merge waits for it green (D-1660). Run `bash tools/verify.sh --full`, or `bash tools/verify.sh --full --split <lane> <checkout>` (D-570), only to reproduce a CI failure or when CI can't answer. Before a commit, the browser step is focused (D-567). Before the whole script, when wp-env is up, `bash tools/focused.sh` runs only the integration and browser tests that cover the change, so an early failure shows in minutes.

When `focused.sh`'s browser tests pass, it stamps the tree, and the script's focused browser step then runs nothing on the same tree and lane (D-1537). `bash tools/full-set.sh <lane>:<checkout>…` runs the projects `--full` leaves to CI, the visual run and the update over the free lanes, to reproduce a failure of CI's full set (D-1538, D-1660).

One run a lane: a second run on the same sites refuses. Stopped with Ctrl-C or a signal, a run stops its own processes and the integration suite in the container.

Steps 2 to 4 are the quick checks: three jobs side by side, and a red check stops none of the others. Once all are done, the run prints every red check's last lines and stops before step 5, so one run shows every quick fault (D-1536, D-3870).

1. `composer install` and `npm ci`, when a lock file changed since this checkout's last run
2. `composer lint`, `composer analyse`, `composer arch` and `composer api:check`, in order
3. `composer gates`
4. `npm run types`, then `git status --porcelain -- assets/src/types`, which must print nothing (generated types must already be committed), then each part of `npm run check` (`npm run lint:js`, `npm run lint:css` and the rest, as its script lists them) as its own step
5. `composer test:coverage`
6. `npm run build && npm run budget`
7. If wp-env is up on the lane's port:
    1. `CBUILD_COVERAGE_DRIVER=pcov composer test:coverage:all` (the whole integration suite, and the 95 % floor on both suites together; pcov can only under-count, so it is stricter than CI's Xdebug, D-312)
    2. `composer i18n:check-sources` (the translations against the code's own strings, D-2189)
    3. `npm run plugin-check`
    4. With `--full`, the fresh-lane check (`tools/fresh-lane.sh`): the lane's sites cleaned and started again, and the browser tests the push touches run on them once (D-1084).
    5. The browser tests, chromium-desktop and chromium-phone:
       - with `--full`, every test, on the sites the fresh-lane check left;
       - before a commit, every test when a change is a builder module the browser map can't place (neither mapped nor inheriting its importers' tests, or one it runs whole), a template, a stylesheet, `tests/e2e/support/` or `playwright.config.ts`, when `focused.sh` can't map a change, or when its plan would cost more than the whole step (D-1473, D-1530);
       - otherwise only the tests that cover the change (`focused.sh --browser-only`): a mapped builder module's tests by the browser map (W5-cov), a spec run whole when it declares a test or a title the map hasn't seen (D-1533), and a PHP class's specs by what it serves (D-1531). Nothing runs when `focused.sh`'s last run passed the same tests on the same tree and lane (D-1537).
    6. With `--full`, `npm run upgrade`: the update from the newest published release, on the lane's browser site (D-880).

The run ends with `VERIFIED (full)`, `VERIFIED (focused browser step…)`, or `VERIFIED, but wp-env is down…` naming what it skipped. Only report "verified" when it says so, and say which.

This is the fast path. Mutation testing, the other engines, the integration variants, Lighthouse and the benchmarks run in `/audit-milestone` and in CI. The full project set runs locally before a release push (`full-project-set-before-push`).
