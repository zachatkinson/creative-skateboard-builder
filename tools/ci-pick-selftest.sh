#!/usr/bin/env bash
# tools/ci-pick.sh, held to what it promises (D-1082, D-1479): a push or a pull request keeps every leg, browser group
# and browser part; a manual run with a part keeps the legs, or the groups and parts, whose name holds it; a part that
# matches nothing, or one given to a job with no matrix, fails and names what there is. And ci.yml gives each job the
# manual run's guard.
# shellcheck disable=SC2034 # $out is read by check's eval.
set -euo pipefail
cd "$(dirname "$0")/.."
fail=0
# Its own file for ci-pick.sh's errors: three lanes run composer gates at once, and $TMPDIR is the user's (D-1550).
err="$(mktemp)"
trap 'rm -f "$err"' EXIT
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}
legs='[{"name":"Lighthouse CI (newest)","part":"lighthouse"},{"name":"Integration (oldest)","part":"integration"},{"name":"Integration (variants: HPOS syncing)","part":"the-rest"}]'
groups='[{"name":"Plugin Check, the zip, browser (oldest)","slug":"oldest"},{"name":"Browser (webkit, phone)","slug":"webkit-phone"},{"name":"Browser (rtl)","slug":"rtl"}]'
parts='[{"part":"updates","run":"a"},{"part":"visual","run":"b"}]'
pick() { EVENT="$1" JOB="$2" PART="$3" LEGS="$legs" BROWSER_GROUPS="$groups" PARTS="$parts" bash tools/ci-pick.sh 2> "$err"; }
out=''
out="$(pick pull_request '' '')"
check "a pull request keeps every leg, group and part" "grep -qxF \"legs=\$(jq -c . <<< '$legs')\" <<< \"\$out\" && grep -qxF \"groups=\$(jq -c . <<< '$groups')\" <<< \"\$out\" && grep -qxF \"parts=\$(jq -c . <<< '$parts')\" <<< \"\$out\""
out="$(pick workflow_dispatch browsers visual)"
check "a manual run of the browsers' visual part keeps that part alone" "grep -qxF 'parts=[{\"part\":\"visual\",\"run\":\"b\"}]' <<< \"\$out\" && grep -qxF 'groups=[]' <<< \"\$out\""
out="$(pick workflow_dispatch browsers 'webkit, phone')"
check "a part's text keeps the group whose check's name holds it, and no part" "grep -qxF 'groups=[{\"name\":\"Browser (webkit, phone)\",\"slug\":\"webkit-phone\"}]' <<< \"\$out\" && grep -qxF 'parts=[]' <<< \"\$out\""
out="$(pick workflow_dispatch browsers i)"
check "a part's text keeps every group and part whose name holds it" "[ \"\$(sed -n 's/^groups=//p' <<< \"\$out\" | jq length)\" = 2 ] && [ \"\$(sed -n 's/^parts=//p' <<< \"\$out\" | jq length)\" = 1 ]"
out="$(pick workflow_dispatch integration Integration)"
check "a manual run of the integration legs keeps those two" "[ \"\$(sed -n 's/^legs=//p' <<< \"\$out\" | jq -r '.[].part' | tr '\n' ' ')\" = 'integration the-rest ' ]"
out="$(pick workflow_dispatch integration '')"
check "a manual run with no part keeps every leg" "[ \"\$(sed -n 's/^legs=//p' <<< \"\$out\" | jq length)\" = 3 ]"
check "a part that matches nothing fails and names the groups and parts" "! pick workflow_dispatch browsers safari > /dev/null && grep -q 'No browser group or part holds \"safari\"' \"\$err\" && grep -q '^  Browser (webkit, phone)$' \"\$err\" && grep -q '^  visual$' \"\$err\""
check "a part given to a job with no matrix fails" "! pick workflow_dispatch static lint > /dev/null && grep -q 'has no legs or parts' \"\$err\""

# Every job either is the manual run's named job or is skipped on one: its `if:` names it, or it needs a job that does.
workflow=.github/workflows/ci.yml
for job in static js mutation integration suite browsers; do
	check "ci.yml's ${job} job runs alone on a manual run that names it" "awk -v job='${job}' '\$0 == \"  \" job \":\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == '${job}'\" > /dev/null"
	check "and the manual run offers it" "awk '/^      job:\$/ { on = 1 } on && /options:/ { print; exit }' '$workflow' | grep -E '(\\[| )${job}(,|\\])' > /dev/null"
done
for job in browser-checks e2e e2e-merge; do
	check "ci.yml's ${job} job runs with the browsers job on a manual run" "awk -v job='${job}' '\$0 == \"  \" job \":\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == 'browsers'\" > /dev/null"
done
check "suite-merge runs with the suite" "awk '\$0 == \"  suite-merge:\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == 'suite'\" > /dev/null"

if [ "$fail" -ne 0 ]; then
	echo "ci-pick selftest: FAILED"
	exit 1
fi
echo "ci-pick selftest: every case holds."
