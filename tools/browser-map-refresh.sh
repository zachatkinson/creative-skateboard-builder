#!/usr/bin/env bash
# Makes the browser map again from a coverage run on a pushed branch (W5-cov, D-1473), for the landing after a stack
# that adds or splits builder modules, or adds browser tests. It dispatches CI's coverage parts (D-1244), waits for
# them, downloads their records, then rewrites tools/browser-map.json from them. It changes nothing else, and commits
# nothing.
#
#   bash tools/browser-map-refresh.sh <branch>
#
# This checkout must stand on the branch's pushed head: the map counts each spec's declared tests from the files here.
# A run that ends red still makes the map, as long as all four parts uploaded their records.
set -euo pipefail
cd "$(dirname "$0")/.."

branch="${1:-}"
if [ -z "$branch" ]; then
	echo "Usage: bash tools/browser-map-refresh.sh <branch>" >&2
	exit 2
fi
head="$(git ls-remote origin "refs/heads/${branch}" | cut -f1)"
if [ -z "$head" ]; then
	echo "${branch} is not on origin. Push it first." >&2
	exit 1
fi
if [ "$(git rev-parse HEAD)" != "$head" ]; then
	echo "This checkout is at $(git rev-parse --short HEAD), not ${branch}'s pushed head ${head:0:8}. Check it out first." >&2
	exit 1
fi

# The run the dispatch made: the newest manual run on the branch's head numbered past the newest before it. GitHub's
# own numbers, not this Mac's clock against GitHub's (the 1.11.0 audit's ALL-I2-14, D-3364): a clock ahead of GitHub's
# by a minute missed the run and waited out its five minutes.
gh="${CBUILD_GH:-gh}"
newest() { # the jq filter's answer on the branch's newest manual runs
	"$gh" run list --workflow ci.yml --branch "$branch" --event workflow_dispatch --limit 5 \
		--json databaseId,headSha --jq "$1"
}
before="$(newest '[.[].databaseId] | max // 0')"
"$gh" workflow run ci.yml --ref "$branch" -f job=browsers -f part='coverage map'
run=''
for _ in $(seq 1 30); do
	run="$(newest "[.[] | select(.databaseId > ${before} and .headSha == \"${head}\")][0].databaseId // empty")"
	[ -z "$run" ] || break
	sleep "${CBUILD_REFRESH_WAIT:-10}"
done
if [ -z "$run" ]; then
	echo "No coverage run started on ${branch} within five minutes." >&2
	exit 1
fi
echo "Coverage run ${run} on ${branch}."
"$gh" run watch "$run" --exit-status > /dev/null || echo "Run ${run} ended red; its records are read if every part uploaded them."

records="tmp/coverage-runs-${run}"
rm -rf "$records"
"$gh" run download "$run" -p 'coverage-map-*' -D "$records"
parts="$(find "$records" -mindepth 1 -maxdepth 1 -type d | wc -l | tr -d ' ')"
if [ "$parts" -ne 4 ]; then
	echo "Run ${run} uploaded ${parts} of the four parts' records; the map is left as it was." >&2
	exit 1
fi
node tools/browser-map.mjs "$records"
node tools/browser-map.mjs --check
echo "tools/browser-map.json is made again from run ${run}. Review its picks, then commit it."
