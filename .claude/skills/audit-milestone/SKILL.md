---
name: audit-milestone
description: Close a milestone. Run the full gates, review the diff and the whole codebase with fresh agents (spec, audit, cohesion), verify every finding, fix every blocker and should-fix with a test that fails without the fix, write the review and the release audit, update the docs and open the pull request.
---

1. **Everything green, in full.** With wp-env running, run `/verify`, then:
   - `composer infection`
   - `npm run mutate:js`
   - `composer test:benchmark`
   - `composer test:benchmark:integration`, which holds the state route to its 80 ms budget on this machine; CI holds it to its query counts and the budget scaled by the runner's speed (D-124, D-171)
   - the integration variants: `composer test:integration:hpos-off`, `:hpos-sync`, `:multisite` and `:object-cache`
   - the oldest leg: `npm run env:oldest`, the integration and browser suites, then `npm run env:newest`
   - `npm run test:e2e -- --project=chromium-desktop --project=chromium-phone --project=chromium-tablet --project=webkit-desktop --project=webkit-phone --project=webkit-tablet --project=firefox-desktop --project=firefox-phone --project=firefox-tablet --project=no-js --project=fr-ca --project=rtl` (everything but `visual`, which runs in its Linux container through `bash tools/visual.sh`)
   - `composer infection:diff`, CI's own run on the lines the pull request changes (D-465)
   - `composer i18n:check`
   - `npm run lhci`
   - `composer audit:deps`

   Fix anything red before going on.
2. **Reviews with fresh context, of the diff and of the whole codebase (D-1091, D-1474).** Start them in parallel. Don't give any reviewer your own view of the code.
   - **The diff:** the `spec-reviewer` and `auditor` agents, each given the milestone number; they diff the branch against `git merge-base main HEAD`. They answer whether the milestone built what it set out to, and built it well.
   - **The release audit, tiered (D-3687, `docs/AUDIT.md`'s release audit):** `auditor` agents split by area read every file whole for DRY and SOLID and for testing; the other ten dimensions read every file changed since the last tag whole and trace each changed entry point into what it reaches, except those due a whole read by the rotation (each at least every third release; security at any release changing a route, a permission check or an upload; all twelve before 2.0.0). The audit file names which dimensions read whole. Each auditor marks every rule of its dimensions with evidence. Scopes 9 to 13 (maintainability, duplication, tests, docs, the update) read whole what earlier audits sampled. Open items from earlier `docs/AUDIT-<version>.md` files are checked one by one.
   - **Cohesion, the whole codebase (Zach, 2 Dec):** fresh agents by area (front, admin, server, domain) read every class and module whole for one job each, said in one sentence with no "and": a second job (split), logic written twice (dup), a piece too thin to stand alone (fold), a member nothing calls (dead) and a name that hides the job (name). Under the size ceiling is not done.
   - **Verify every finding:** a second agent is told to disprove each one, with file:line, before it is counted. Only what survives goes in the review.
   - The findings go to `docs/AUDIT-<version>.md` (the whole-codebase reads) and `docs/reviews/M<n>.md` (the diff's). Lanes take the fixes by the files they own, as in the milestone's plan.
3. **Fix.**
   - **Blocker or should-fix:** write a test or gate that fails on the current code, fix the code, and show the test passing. Then revert the fix once and show the test failing (the deliberate break). Note both in the findings table. The fix's commit message carries the red run and the break, and names what its test covers and what it doesn't (`docs/STANDARDS.md`, Git; D-2641). Every brief that hands fixes to agents says so too.
   - **Should-fix you can't fix now:** stop and ask Zach to defer it. Record his answer.
   - **Minor:** fix it too, with its test where one can be written (Zach, 3 Dec and 16 Dec). A minor is left open only when it needs an owner call, asked with one recommendation, or a decision records why fixing it costs more than it saves.
4. **Rerun** step 1's gates on what changed. When the fixes changed much, run the whole-codebase reads of step 2 again on the scopes they touched, until a pass finds no blocker or should-fix.
5. **Write the review.** Fill the rest of `docs/reviews/M<n>.md`:
   - what was built, against the plan;
   - the gates table with numbers (tests, coverage, MSI for PHP and JavaScript, runs per engine and width, budgets measured, Lighthouse medians);
   - the twelve verdicts, each with its evidence;
   - the findings and what was done with each;
   - the decisions taken;
   - For Zach.
6. **Docs.** Update every doc the milestone touched:
   - `CHANGELOG.md`;
   - `docs/HOOKS.md` (and the API snapshot);
   - `docs/SETTINGS.md` and `docs/PRIVACY.md`;
   - `docs/SECURITY.md` (walk it before the tag);
   - `docs/BENCHMARK.md` and `docs/A11Y.md`;
   - `readme.txt`.
7. **The walkthrough.** For a milestone with a screen, take its screenshots into `docs/reviews/M<n>/`: every screen at desktop and phone width, light, in English; and the main screens (for the builder, the review and the phone bar) once more in dark and once in French. The visual snapshots hold the rest of the combinations (Zach, 16 Nov 2026). Cover what the milestone built. Admin-only milestones walk their screens. From milestone 6, also cover the ways in built so far, a change that breaks later picks, a sold-out part in a preset, and the phone bar.
8. **The pull request.** Run `bash tools/release-fixes.sh "<the milestone's title>"` and paste its lines under the template's Fixes heading: lanes' pull requests go to the milestone branch, where closing keywords do nothing, so this body closes the issues on merge, and CI fails a pull request into main that leaves an open issue of its milestone unnamed (D-3693). Open it as a draft with `.github/pull_request_template.md` filled from the review, and mark it ready once the gates pass locally, which starts the full CI run (D-041). When the full run is green, merge it and tag the release (D-223). Once the tag is pushed, run `bash tools/release-tidy.sh v<version>`: it puts the main checkout on `main` and fast-forwards it (refusing when it has changes), removes each worktree whose commits are all in the tag, with its branch and sites, and lists the branches with commits the tag lacks, deleting none (D-2721). Tell Zach it's ready for Claude in Cowork's review of the release; its findings go into the next milestone's plan. Then stop: the next milestone waits for "Milestone N is approved".
