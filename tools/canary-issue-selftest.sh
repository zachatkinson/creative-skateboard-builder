#!/usr/bin/env bash
# The cases of tools/canary-issue.sh (D-2881), with a stand-in gh that notes what it is asked and answers the open
# issues from FAKE_OPEN: a run that failed before its tests comments on the canary's open issue and names the step it
# stopped at; one that reached them says so; with no issue open one is opened; and a list that can't be read fails the
# step and writes nothing. Last, the workflow is read: it runs the script when red, with the three steps' outcomes, and
# the token is on that step alone. Part of composer gates.
set -euo pipefail
cd "$(dirname "$0")/.."
status=0
count=0
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

cat > "$work/gh" <<'STUB'
#!/usr/bin/env bash
# The stand-in: each call is one line of the log, its body on the lines after it.
printf 'gh %s %s %s\n' "$1" "$2" "${3:-}" >> "$FAKE_LOG"
case "$1 $2" in
	'issue list')
		[ "${FAKE_LIST_FAILS:-}" = 1 ] && exit 1
		printf '%s' "${FAKE_OPEN:-}"
		;;
	'issue comment' | 'issue create')
		while [ "$#" -gt 0 ]; do
			if [ "$1" = --body ]; then printf '%s\n' "$2" >> "$FAKE_LOG"; fi
			if [ "$1" = --label ]; then printf 'label %s\n' "$2" >> "$FAKE_LOG"; fi
			shift
		done
		;;
esac
STUB
chmod +x "$work/gh"

check() { # what, a test of $code and the log
	count=$((count + 1))
	if ! eval "$2"; then
		echo "FAILED: $1"; status=1
	fi
}
# shellcheck disable=SC2034 # read by check's eval.
run() { # the pins', the start's and the trunk check's outcomes
	: > "$work/log"
	code=0
	CBUILD_GH="$work/gh" FAKE_LOG="$work/log" CBUILD_CANARY_DAY=2026-12-14 \
		CANARY_PINS_STEP="$1" CANARY_START_STEP="$2" CANARY_TRUNK_STEP="$3" \
		CANARY_PINS='The override files are written (WordPress trunk, WooCommerce 11.4.0-beta.1, PHP 8.5).' \
		CANARY_RUN='https://example.com/actions/runs/1' \
		bash tools/canary-issue.sh > "$work/out" 2>&1 || code=$?
}

# A run that failed before its tests comments on the open issue, and names the step.
export FAKE_OPEN=$'95\n'
run success failure skipped
check 'a start that failed comments on the open issue, #95' '[ "$code" = 0 ] && grep -q "^gh issue comment 95$" "$work/log"'
check 'and opens no second issue' '! grep -q "^gh issue create" "$work/log"'
check 'and says trunk was not tested, before the tests' 'grep -q "failed on 2026-12-14 before it reached the tests, so WordPress trunk was not tested this week" "$work/log"'
check 'and names the start' 'grep -q "the sites did not start on the override (npm run env:start)" "$work/log"'
check 'and keeps the pins and the run' 'grep -q "WooCommerce 11.4.0-beta.1" "$work/log" && grep -q "^Run: https://example.com/actions/runs/1$" "$work/log"'
run success success failure
check 'a site off trunk is named' 'grep -q "before it reached the tests" "$work/log" && grep -q "the site was not running WordPress trunk" "$work/log"'
run failure skipped skipped
check 'pins that were not written are named' 'grep -q "the override files for WordPress trunk were not written" "$work/log"'
run skipped skipped skipped
check 'a step before the sites is named' 'grep -q "a step before the sites failed: the checkout, the packages or the build" "$work/log"'

# A run that reached its tests says so, on the same issue.
run success success success
check 'a red test comments on the open issue too' '[ "$code" = 0 ] && grep -q "^gh issue comment 95$" "$work/log"'
check 'and does not say trunk went untested' '! grep -q "before it reached the tests" "$work/log" && grep -q "The sites ran WordPress trunk, and a test or a check after they started failed" "$work/log"'

# With none open, one is opened under the canary's label.
export FAKE_OPEN=''
run success failure skipped
check 'with no issue open, one is opened' '[ "$code" = 0 ] && grep -q "^gh issue create" "$work/log" && grep -q "^label canary$" "$work/log"'
check 'and nothing is commented on' '! grep -q "^gh issue comment" "$work/log"'

# A list that can't be read fails the step, and nothing is written.
export FAKE_OPEN=$'95\n'
FAKE_LIST_FAILS=1 run success failure skipped
check 'a list that fails fails the step' '[ "$code" != 0 ]'
check 'and writes no comment and no issue' '! grep -qE "^gh issue (comment|create)" "$work/log"'

# The workflow: the script runs when red with the three outcomes, and the token is on that step alone.
flow=.github/workflows/canary.yml
# shellcheck disable=SC2034 # read by check's eval.
red="$(grep -A12 'if: failure()' "$flow" || true)"
# shellcheck disable=SC2034 # read by check's eval.
token="$(grep -B4 -A8 'GH_TOKEN: ${{ github.token }}' "$flow" || true)"
check 'the canary runs the script when red' 'grep -q "run: bash tools/canary-issue.sh" <<<"$red"'
for step in pins start trunk; do
	check "the workflow has a step with the id ${step}" "grep -qE '^      - id: ${step}\$|^        id: ${step}\$' \"\$flow\""
	check "and gives the script its outcome" "grep -q 'steps.${step}.outcome' \"\$flow\""
done
check 'the token is named once, on the step that comments' '[ "$(grep -c "github.token" "$flow")" = 1 ] && grep -q "tools/canary-issue.sh" <<<"$token"'
check 'the three steps come before the tests' '[ "$(grep -nE "id: (pins|start|trunk)$" "$flow" | tail -n 1 | cut -d: -f1)" -lt "$(grep -n "composer test:integration" "$flow" | cut -d: -f1)" ]'

if [ "$status" = 0 ]; then
	echo "canary-issue-selftest.sh: ${count} cases hold."
fi
exit "$status"
