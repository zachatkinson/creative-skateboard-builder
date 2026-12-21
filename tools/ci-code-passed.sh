#!/usr/bin/env bash
# Whether a full CI run has passed on this code (D-188): prints the run's ID and exits 0, or exits 1. A full run uploads
# the marker `passed-code-<hash>` (tools/ci-code-hash.sh) when it starts, so only its run's conclusion says whether it
# passed. A marker counts only from this repository's own ci.yml, in a run other than this one, that ended in success.
# Anything this cannot read counts as not passed, so the full run happens.
# Where the run takes the strict i18n check (tools/ci-i18n.sh --form: main's push, a pull request into main), a run that
# passed in the lane form with generated files that differ from the committed ones (its `i18n-made` artifact) counts
# as not passed either: its code was never held to the strict check, which the full run then runs (D-3865).
# CBUILD_GH stands in for gh in tools/landing-selftest.sh.
#
# Usage: bash tools/ci-code-passed.sh <hash>   (needs GH_TOKEN with actions: read, and GITHUB_REPOSITORY)
set -uo pipefail

code="${1:?the code hash}"
repo="${GITHUB_REPOSITORY:?the repository}"
read -r -a gh <<< "${CBUILD_GH:-gh}"
strict="$(bash "$(dirname "$0")/ci-i18n.sh" --form)"

runs="$("${gh[@]}" api "repos/${repo}/actions/artifacts?name=passed-code-${code}&per_page=100" \
	--jq '.artifacts[] | select(.expired | not) | .workflow_run.id')" || exit 1

for run in $runs; do
	if [ "$run" = "${GITHUB_RUN_ID:-}" ]; then
		continue
	fi
	verdict="$("${gh[@]}" api "repos/${repo}/actions/runs/${run}" \
		--jq "select(.path == \".github/workflows/ci.yml\" and .head_repository.full_name == \"${repo}\") | .conclusion")" || continue
	if [ "$verdict" = success ] && [ "$strict" = strict ]; then
		made="$("${gh[@]}" api "repos/${repo}/actions/runs/${run}/artifacts?name=i18n-made" --jq .total_count)" || continue
		[ "$made" = 0 ] || continue
	fi
	if [ "$verdict" = success ]; then
		echo "$run"
		exit 0
	fi
done
exit 1
