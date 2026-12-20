#!/usr/bin/env bash
# A browser shard's tests, as ci.yml's shard jobs and the canary's run them (D-1479, D-3744): one project's shard k of
# its spec files, with Playwright's list and JSON reporters, the report in tmp/e2e-unit/report.json beside
# last-run.json, which Playwright writes of the failed tests.
#
# A rerun of a failed job (GITHUB_RUN_ATTEMPT 2 or more) finds the earlier attempt's report and last-run.json
# downloaded in tmp/e2e-unit, and runs only the tests that failed (--last-failed); the earlier report is kept as
# previous.json, and the rerun's tests are put into it, so the shard's report still holds every test once. With no
# list, an empty one or no earlier report it runs the shard whole, as the first attempt does: a rerun never passes on
# nothing. The exit status is Playwright's. Usage: bash tools/e2e-shard-run.sh <project> <shard>. CBUILD_E2E_UNIT
# stands in for tmp/e2e-unit in tools/e2e-shards-selftest.sh.
set -euo pipefail
project="$1"
shard="$2"
unit="${CBUILD_E2E_UNIT:-tmp/e2e-unit}"
mkdir -p "$unit"

# A read loop, not mapfile: the Mac's bash 3.2 has none, and the self-test runs here. An empty plan is caught below.
filters=()
while IFS= read -r filter; do filters+=("$filter"); done < <(node tools/e2e-shards.mjs filters "$project" "$shard")
[ "${#filters[@]}" -gt 0 ]
flag="$(node tools/e2e-shards.mjs rerun "${GITHUB_RUN_ATTEMPT:-1}" "$unit")"
extra=()
if [ -n "$flag" ]; then
	echo "A rerun: only the tests that failed on the earlier attempt."
	extra=("$flag")
	mv "$unit/report.json" "$unit/previous.json"
fi

code=0
PLAYWRIGHT_LAST_RUN_OUTPUT_FILE="$unit/last-run.json" PLAYWRIGHT_JSON_OUTPUT_FILE="$unit/report.json" \
	npm run test:e2e -- "--project=${project}" --reporter=list,json ${extra[@]+"${extra[@]}"} "${filters[@]}" || code=$?

if [ -n "$flag" ]; then
	# A run that wrote no report leaves the earlier one, which still fails the shard's verify.
	if [ -f "$unit/report.json" ]; then
		node tools/e2e-shards.mjs merge "$unit/previous.json" "$unit/report.json"
	fi
	mv "$unit/previous.json" "$unit/report.json"
fi
exit "$code"
