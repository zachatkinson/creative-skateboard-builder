#!/usr/bin/env bash
# No decision lost (#314, D-2787): every `### D-n` heading of docs/DECISIONS.md on the wave base is still at HEAD, with
# the same text. A decision is amended by a new one, never renumbered, renamed or removed. On 9 December a lane's
# branch had given the lead's D-2720 to its own decision and lost the lead's, and every gate passed.
#
#   bash tools/decisions-kept.sh <wave base>
#
# tools/handback.sh runs it against its <wave base>, and so the landing's run (focused.sh --landing) against its base.
# A heading the wave base gained after HEAD's merge base with it, and HEAD does not have, is not lost: the lane has not
# merged it yet. One HEAD holds under the same number with other text is refused all the same, as the two would meet at
# the landing as one number given twice. tools/gate-decisions.php compares the headings;
# tools/decisions-kept-selftest.sh holds the cases.
set -euo pipefail
cd "$(dirname "$0")/.."
if [ $# -ne 1 ]; then
	echo "Usage: bash tools/decisions-kept.sh <wave base>" >&2
	exit 2
fi
base="$1"
if ! git rev-parse --verify --quiet "${base}^{commit}" > /dev/null; then
	echo "decisions-kept: ${base} is not a commit." >&2
	exit 2
fi
file=docs/DECISIONS.md
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
if ! git show "${base}:${file}" > "$work/base" 2> /dev/null; then
	echo "Decisions kept: ${base} has no ${file}, so none can be lost."
	exit 0
fi
git show "HEAD:${file}" > "$work/head" 2> /dev/null || : > "$work/head"
compared=("$work/base" "$work/head")
# Without a merge base, every heading on the wave base must be here.
if from="$(git merge-base HEAD "$base")"; then
	git show "${from}:${file}" > "$work/merged" 2> /dev/null || : > "$work/merged"
	compared+=("$work/merged")
fi
# The comparison exits 1 with what is lost; any other failure, or a failure that names nothing, is a comparison that
# did not run, never a file with every decision kept (ALL-J-6, D-2864).
code=0
lost="$(php tools/gate-decisions.php --kept "${compared[@]}")" || code=$?
if [ "$code" -gt 1 ] || { [ "$code" -eq 1 ] && [ -z "$lost" ]; }; then
	echo "Decisions kept: ${file} could not be compared with ${base}'s: php tools/gate-decisions.php --kept exited ${code}." >&2
	exit 2
fi
if [ -n "$lost" ]; then
	echo "Decisions kept: ${file} at HEAD has lost or changed a decision on ${base}. Put each back as it was there, and give a decision of your own the next number in your block:"
	echo "$lost"
	exit 1
fi
echo "Decisions kept: every decision on ${base} is here, with its title."
