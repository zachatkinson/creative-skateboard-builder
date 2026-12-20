## Milestone

<!-- Number and name, from docs/ROADMAP.md. The full review is docs/reviews/M<n>.md. -->

## What it builds

<!-- A short list, against the roadmap's Builds. Name any gap. -->

## Fixes

<!-- Release pull request into main: paste the output of `bash tools/release-fixes.sh "<milestone title>"`, a "Fixes #N: title" line for each open issue of the milestone. Lanes' pull requests go to the milestone branch, where closing keywords do nothing, so this body is where the issues close (D-3693). CI fails the pull request without them. -->

## Before ready

- [ ] The milestone's `changelog.d/` fragments are assembled into `CHANGELOG.md` under the release's version and date (`php tools/changelog.php --assemble`, D-464).

## Gates

| Gate | Result |
| --- | --- |
| PHPCS, PHPStan (9 and 10 on the domain), deptrac, grep gates | |
| Unit tests and coverage (`src/Domain` / overall) | |
| Infection MSI (`src/Domain` / rest), StrykerJS | |
| API snapshot | |
| Integration: newest, oldest, HPOS off and syncing, multisite, object cache | |
| Browser: runs per engine and width; JavaScript off, fr_CA, right to left, visual | |
| axe and the keyboard paths | |
| Budgets: state route p95, add to cart, script and styles, LCP, CLS, TBT, pick to paint | |
| Plugin Check | |
| `composer audit`, `npm audit`, secrets scan | |

## The twelve dimensions

| Dimension | Verdict | Evidence |
| --- | --- | --- |
| DRY and SOLID | | |
| Anti-patterns | | |
| Security | | |
| Privacy and data handling | | |
| Accessibility | | |
| Internationalisation | | |
| SEO | | |
| Performance | | |
| Testing | | |
| Upgrades and compatibility | | |
| Resilience and error handling | | |
| UX and content | | |

## Findings from spec-reviewer and auditor

| # | From | Severity | Finding | Done (fix, and the test that fails without it) |
| --- | --- | --- | --- | --- |

## Public API changes

<!-- Hooks, routes, abilities, block attributes, settings and meta keys, events: added, changed, deprecated. Each is in docs/HOOKS.md and CHANGELOG.md. -->

## Decisions

<!-- D-numbers added, a line each. -->

## For Zach

<!-- Anything that needs his decision, any should-fix he's asked to defer, anything to check on the demo once installed. -->
