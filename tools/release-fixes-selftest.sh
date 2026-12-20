#!/usr/bin/env bash
# The cases of tools/release-fixes.sh and tools/release-fixes-check.sh (D-3693), with no network: v1.11.0's own pull
# request body (#356) against milestone 21's issues, as they were open before its merge, fails and names them all;
# a body with a Fixes line for each passes; one missing names it; an issue moved out of the milestone needs no line;
# a pull request with no milestone fails, as #356 had none and passed, unless its branch is not a milestone's, as
# Dependabot's are not (#359). Last, the workflow runs the check on a pull request into main only. Part of composer gates.
set -euo pipefail
cd "$(dirname "$0")/.."
status=0
count=0
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fixtures=tests/Fixtures/release-fixes
export CBUILD_RELEASE_FIXES_ISSUES="$fixtures/m21-issues.json"
title='Milestone 21'
total="$(jq length "$CBUILD_RELEASE_FIXES_ISSUES")" || total="jq failed"

check() { # what, a test of $code and the files in $work
	count=$((count + 1))
	if ! eval "$2"; then
		echo "FAILED: $1"; status=1
	fi
}
run() { # body file, writing $code and $work/out
	code=0
	bash tools/release-fixes-check.sh "$1" "$title" > "$work/out" 2>&1 || code=$?
}

lines="$(bash tools/release-fixes.sh "$title")" || lines="release-fixes.sh failed"
check 'the tool prints one Fixes line for each issue' '[ "$(wc -l <<< "$lines")" -eq "$total" ]'
check 'sorted by number, as Fixes #N: title' '[ "$(sort -t"#" -k2,2n <<< "$lines")" = "$lines" ] && grep -Eq "^Fixes #[0-9]+: ." <<< "$lines"'

run "$fixtures/pr-356-body.txt"
check "#356's body fails" '[ "$code" = 1 ]'
check "and says how many it lacks (${total})" 'grep -q "^release-fixes-check.sh: ${total} open issue" "$work/out"'
check 'and names each of them' '[ "$(grep -c "^Fixes #" "$work/out")" -eq "$total" ]'

{ cat "$fixtures/pr-356-body.txt"; printf '\n## Fixes\n\n'; printf '%s\n' "$lines"; } > "$work/all.md"
run "$work/all.md"
check 'the body with every Fixes line passes' '[ "$code" = 0 ]'

# shellcheck disable=SC2034 # read by check's eval below
first="$(head -1 <<< "$lines")"
{ cat "$fixtures/pr-356-body.txt"; printf '\n'; tail -n +2 <<< "$lines"; } > "$work/one-short.md"
run "$work/one-short.md"
check 'a body missing one fails' '[ "$code" = 1 ] && grep -q "^release-fixes-check.sh: 1 open issue" "$work/out"'
check 'and names that one' 'grep -qF "$first" "$work/out"'

# #1 and #12 in one body: #12 must not pass for #1.
printf '[{"number":1,"title":"a"},{"number":12,"title":"b"}]\n' > "$work/two.json"
printf 'Fixes #12: b\n' > "$work/twelve.md"
code=0
CBUILD_RELEASE_FIXES_ISSUES="$work/two.json" bash tools/release-fixes-check.sh "$work/twelve.md" "$title" > "$work/out" 2>&1 || code=$?
check 'a number is matched whole, not as a prefix' '[ "$code" = 1 ] && grep -q "^Fixes #1: a$" "$work/out" && ! grep -q "^Fixes #12" "$work/out"'

# An issue moved to another milestone is no longer in the open list.
printf '[]\n' > "$work/none.json"
code=0
CBUILD_RELEASE_FIXES_ISSUES="$work/none.json" bash tools/release-fixes-check.sh "$fixtures/pr-356-body.txt" "$title" > "$work/out" 2>&1 || code=$?
check 'a milestone with no open issue passes with no line' '[ "$code" = 0 ]'
code=0
# shellcheck disable=SC2034 # read by check's eval below
bash tools/release-fixes-check.sh "$fixtures/pr-356-body.txt" '' > "$work/out" 2>&1 || code=$?
check 'a pull request into main with no milestone fails, saying so' '[ "$code" = 1 ] && grep -q "^release-fixes-check.sh: the pull request into main has no milestone" "$work/out"'
code=0
# shellcheck disable=SC2034 # read by check's eval below
bash tools/release-fixes-check.sh "$fixtures/pr-356-body.txt" '' m21-ux > "$work/out" 2>&1 || code=$?
check "a milestone's branch with no milestone still fails" '[ "$code" = 1 ] && grep -q "has no milestone" "$work/out"'
code=0
# shellcheck disable=SC2034 # read by check's eval below
bash tools/release-fixes-check.sh "$fixtures/pr-356-body.txt" '' dependabot/composer/composer-df2f23a023 > "$work/out" 2>&1 || code=$?
check "Dependabot's pull request into main releases no milestone, and passes saying so (#359)" '[ "$code" = 0 ] && grep -q "releases no milestone" "$work/out"'

# shellcheck disable=SC2034 # read by check's eval.
step="$(awk '/^      - name: The pull request names the milestone/ { on = 1; print; next } on && /^      - / { exit } on' .github/workflows/ci.yml)"
check 'the workflow runs the check on a pull request into main only, in the one step' '[ -n "$step" ] && grep -qE "^        if: .*pull_request.*github.base_ref == .main." <<< "$step" && grep -qF "bash tools/release-fixes-check.sh" <<< "$step"'
check "and gives it the pull request's branch" 'grep -qF "HEAD_REF: \${{ github.head_ref }}" <<< "$step" && grep -qF "\"\$milestone\" \"\$HEAD_REF\"" <<< "$step"'

if [ "$status" = 0 ]; then
	echo "release-fixes-selftest.sh: ${count} cases hold."
fi
exit "$status"
