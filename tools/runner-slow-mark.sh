#!/usr/bin/env bash
# The step "Runner too slow, marked for one rerun" in ci.yml (D-3862, D-3866): it runs where tmp/runner-slow.txt is,
# which the runner checks' verdicts alone write (tools/runner-check.php, tools/benchmark-integration.sh, and
# tools/lhci-runner.mjs for Lighthouse, D-4198), and puts the
# runner's words on the job's summary. The step's success is the mark tools/rerun-slow-runner.mjs reads.
set -euo pipefail
cd "$(dirname "$0")/.."
{
	echo "The runner said it is too slow for the job's timings, so CI reruns this job by itself, at most twice a run (D-3866):"
	echo
	sed 's/^/    /' tmp/runner-slow.txt
} >> "${GITHUB_STEP_SUMMARY:-/dev/stdout}"
