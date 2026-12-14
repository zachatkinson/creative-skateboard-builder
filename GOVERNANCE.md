# Governance

How decisions about Creative Skateboard Builder are made, and who does what. It is the OpenSSF Best Practices silver criteria `governance` and `roles_responsibilities` (D-2645).

## Contents

- [The model](#the-model)
- [Roles](#roles)
- [How a decision is made](#how-a-decision-is-made)
- [How a change reaches a release](#how-a-change-reaches-a-release)
- [Continuity](#continuity)

## The model

The plugin is built and owned by [Creative Branding](https://creativebranding.ca), and has one maintainer, who decides. Its work is public: the code, the rules ([CLAUDE.md](CLAUDE.md), [docs/STANDARDS.md](docs/STANDARDS.md)), the audit it is held to ([docs/AUDIT.md](docs/AUDIT.md)) and every decision with its reason ([docs/DECISIONS.md](docs/DECISIONS.md)).

## Roles

| Role | Who | Responsible for |
| --- | --- | --- |
| Maintainer | Zach Atkinson ([@zachatkinson](https://github.com/zachatkinson)), Creative Branding | The plan and the scope of each milestone; the calls CLAUDE.md reserves to him (a run-time dependency, a table change, a public rename or removal, a floor moved, a should-fix deferred, anything the spec leaves to the owner); approving each milestone; the repository's settings and secrets; the security response in [SECURITY.md](SECURITY.md); the only one with write access |
| Coding agent | Claude Code, working in this repository under the maintainer's direction | Planning, building and testing each milestone to CLAUDE.md's rules; recording each decision it takes; opening the pull request; merging and tagging only once every required CI job is green and the maintainer has approved the milestone |
| Release reviewer | Claude in Cowork, after each release | Reviewing the release on the demo and in the code; its findings go into the next milestone (D-223) |
| Auditors | Fresh `spec-reviewer` and `auditor` agents for each milestone and release | Reading the diff and, before a release, the whole codebase against the twelve dimensions, with evidence; a finding counts only once a second agent fails to disprove it |
| Contributors | Anyone | Issues, through the templates; pull requests by invitation, under [CONTRIBUTING.md](CONTRIBUTING.md) and its sign-off |
| Security reporters | Anyone | A vulnerability, reported privately as [SECURITY.md](SECURITY.md) says |

## How a decision is made

- The maintainer decides scope, priorities and the calls reserved to him; each is recorded in `docs/DECISIONS.md` with the date and his words where he gave them.
- A technical decision inside those bounds is taken by whoever does the work, and recorded in `docs/DECISIONS.md` with its reason before it lands. A later decision supersedes an earlier one by number; none is edited away.
- A disagreement goes to the maintainer, whose call is final and recorded.

## How a change reaches a release

1. A milestone's plan in `docs/reviews/M<n>.md`, with its risks under all twelve dimensions.
2. Each change test first, in small green commits.
3. The milestone's audits, every blocker and should-fix fixed with a test.
4. A pull request into `main`, which the ruleset lets merge only with every required CI job green.
5. A tag on the merge commit; `release.yml` builds, signs and publishes the zip.

## Continuity

The project does not yet meet the OpenSSF criterion `access_continuity`: with one maintainer and one account with write access, it could not continue without interruption if he were unavailable. Naming a second person with access is the maintainer's call, and is open (D-2047, D-2645).
