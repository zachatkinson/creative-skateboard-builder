#!/usr/bin/env bash
# The fresh-lane check (D-1024, D-1084): the browser tests a change touches, run once on this lane's sites cleaned and
# started again, so a test that passes only on a site an earlier run left (a kit another test saved, a fixture's order
# by ID) fails here and not first in CI, whose sites are always new. `bash tools/verify.sh --full` runs it before its
# whole browser step; CI's fresh sites make the same check on every push (D-1660).
#
#   bash tools/fresh-lane.sh [<base-ref>]
#   bash tools/lane.sh 2 bash tools/fresh-lane.sh [<base-ref>]     a second checkout's sites (tools/lane.sh)
#
# In order, stopping at the first failure: `npm run build` unless CBUILD_BUILT=1 says the caller has built this tree
# (verify.sh), `npm run env:clean` and `npm run env:start`, through tools/wp-env.sh with the
# lane's ports (never `npx wp-env clean`, which would clean another lane's), then `tools/focused.sh --browser-only` on
# what changed since <base-ref>'s merge base: CBUILD_FRESH_BASE, else the branch's upstream, else origin/main; that is,
# what the push adds. Where focused.sh can't map a change (exit 3) it says so and passes: verify.sh's whole browser
# step comes next, on the same fresh sites. CBUILD_NPM and CBUILD_FOCUSED stand in for npm and focused.sh in
# tools/fresh-lane-selftest.sh.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
read -r -a npm <<< "${CBUILD_NPM:-npm}"
read -r -a focused <<< "${CBUILD_FOCUSED:-bash tools/focused.sh}"

base="${1:-${CBUILD_FRESH_BASE:-}}"
if [ -z "$base" ]; then
	base="$(git rev-parse --abbrev-ref --symbolic-full-name '@{upstream}' 2> /dev/null || echo origin/main)"
fi
if ! git rev-parse --verify --quiet "${base}^{commit}" > /dev/null; then
	echo "fresh-lane: ${base} is not a commit. Name the base: bash tools/fresh-lane.sh <base-ref>." >&2
	exit 2
fi
from="$(git merge-base "$base" HEAD)"
echo "The fresh-lane check: the browser tests the change since ${base} (${from:0:8}) touches, on the sites at :${CBUILD_PORT} cleaned and started again."
# The sites serve this checkout's build/, so the build is made first, unless the caller has just made it (B8, D-1528).
if [ "${CBUILD_BUILT:-}" != 1 ] && ! "${npm[@]}" run -s build; then
	echo "fresh-lane: npm run build failed." >&2
	exit 1
fi
for script in env:clean env:start; do
	if ! "${npm[@]}" run -s "$script"; then
		echo "fresh-lane: npm run ${script} failed." >&2
		exit 1
	fi
done
set +e
"${focused[@]}" --browser-only "$from"
code=$?
set -e
case "$code" in
	0) echo "fresh-lane: the touched tests pass on fresh sites." ;;
	3) echo "fresh-lane: focused.sh can't map a change, so the whole browser step that follows is the fresh run." ;;
	*)
		echo "fresh-lane: FAILED on fresh sites. A test that passes on a used lane and fails here leans on what an earlier run left (D-1024)." >&2
		exit 1
		;;
esac
