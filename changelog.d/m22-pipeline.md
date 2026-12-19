### Changed

- For developers: `composer check`'s unit step runs under paratest, one process a core, about three times faster; the coverage runs, Infection, CI and the pre-commit hook stay on PHPUnit (D-3739).
- For developers: Infection runs the unit suite once for both its configurations and reuses that coverage only on the tree it was made from (D-3738).
- For developers: the domain's path coverage runs in sixteen shards whatever the cores, each with a time limit that names a slow shard's files, and runs only when what it measures changed; the release's full run always runs it (D-3736, D-3741).
- For developers: the focused picker follows what `src/Wiring/` passes in and the classes a template uses, and gate 54 holds every class under `src/` to an integration test the picker can reach (D-3740).
- For developers: the focused picker runs a template's browser specs by the classes that render it (D-3733).
- For developers: the handback runs its independent steps side by side, in groups, with `i18n:check` and the focused run last (D-3734).
- For developers: PHPUnit runs the tests that failed last first and stops at the first defect before a commit (D-3737).
- For developers: test files over 1,000 lines are split by subject, one subject a file, and gate 46 holds them to it (D-3735).
- For developers: a CI browser shard on a runner over 3.5 times slower than the reference fails in its first minutes, naming the runner (D-3741).
- For developers: a rerun of a failed CI browser shard runs only the tests that failed (D-3744).
- For developers: the nightly canary runs its Chromium tests in shards and reports a timeout to its issue, where before it was cut off at an hour unreported (D-3744).
- For developers: a site start tries again when Docker Hub fails to serve an image layer (D-3699).
- For developers: the test that holds the handback's steps side by side counts how many ran at once, not the wall clock, which a loaded machine stretched (D-3734).
- For developers: a stopped integration run leaves no PHPUnit process behind in the site, and the next run stops one that was left (D-3689).
- For developers: the benchmarks run under Redis in CI as well, the self-tests share one `check()`, and a Chromium desktop run that draws no WebGL 2 fails rather than letting the 3D, AR and tricks tests skip (D-3731).
- For developers: #340's flake, not reproduced, stays open with a failure message that names the page it saw (D-3698).
- For developers: a change to one piece's partial of the builder's styles runs the specs that name its blocks on every engine, not the whole browser set; a Stylelint rule holds each partial to its own blocks, and seven rules that sat in another piece's partial moved (D-3746).
- For developers: when the handback falls back to the full /verify, its browser step picks tests against the handback's base, not HEAD, where a landing's committed change looked like none and no browser test ran; and a picker that sees no change where git sees one runs the whole Chromium step (D-3753).
