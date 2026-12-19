#!/usr/bin/env bash
# tools/e2e-shards.mjs, held to what it promises (D-1479): every project's plan places each of its files in one shard;
# and its verify passes the shards that ran a project's list once, and fails a shard missing or reported twice, a test in
# no shard, a test failed, a test the list doesn't hold, and a leg with no motion trace.
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"

check "every project's plan holds each of its files once" "node tools/e2e-shards.mjs plan > /dev/null"
# D-300 holds a job to about 20 minutes: with the times weighed from a green run, no project's longest planned shard is
# over 20 minutes of spec time, setup (about 2.5 minutes) and the runner's load coming on top (D-3734).
check "no project's longest planned shard is over 20 minutes of spec time (D-3734)" \
	"node tools/e2e-shards.mjs plan | grep -oE 'about [0-9.]+ min' | awk '\$2 > 20 { bad = 1 } END { exit bad }'"
check "a shard's filters are anchored file paths" "node tools/e2e-shards.mjs filters webkit-tablet 2 | grep -xF '/tests/e2e/builder-without-script\\.spec\\.ts\$' > /dev/null"
check "a shard past the count fails" "! node tools/e2e-shards.mjs filters no-js 2 2> /dev/null"

# report <status> <last> <title>...: a JSON report of no-js, one spec per title in tests/e2e/a.spec.ts.
report() {
	local status="$1" last="$2"
	shift 2
	jq -nc --arg status "$status" --arg last "$last" '$ARGS.positional | {suites: [{title: "a.spec.ts", specs: [to_entries[] | {title: .value, file: "a.spec.ts", line: (.key + 1), column: 1, tests: [{projectName: "no-js", status: $status, results: (if $last == "" then [] else [{status: $last}] end)}]}]}]}' --args "$@"
}
# shard <dir> <motion> <report>: one shard of no-js (1 of 1) that listed tests one and two.
shard() {
	mkdir -p "$1/unit"
	echo "{\"project\":\"no-js\",\"shard\":1,\"motion\":$2}" > "$1/unit/meta.json"
	report skipped '' one two > "$1/unit/list.json"
	printf '%s' "$3" > "$1/unit/report.json"
}
verify() { node tools/e2e-shards.mjs verify "$@" > "$work/out" 2>&1; }

shard "$work/pass" 0 "$(report expected passed one two)"
check "a project whose shards ran its list once passes, with its counts" "verify '$work/pass' no-js && grep -qF 'no-js: 1 shards, 2 tests: 2 passed, 0 skipped, 0 failed.' '$work/out'"
check "a skipped test counts as skipped" "shard '$work/skip' 0 \"\$(report skipped '' one two)\" && verify '$work/skip' no-js && grep -qF '0 passed, 2 skipped' '$work/out'"
check "a test in no shard fails" "shard '$work/missing' 0 \"\$(report expected passed one)\" && ! verify '$work/missing' no-js && grep -qF 'ran in no shard' '$work/out'"
# A test.fail() that failed as it should: Playwright's outcome "expected", its last result "failed", expectedStatus
# "failed" (the suites' net's own cases, D-3430). It counts as passed.
expected_failure="$(report expected failed one two | jq -c '.suites[0].specs[].tests[].expectedStatus = "failed"')"
check "a test.fail() that failed as it should counts as passed" "shard '$work/fail-ok' 0 '$expected_failure' && verify '$work/fail-ok' no-js && grep -qF '2 tests: 2 passed, 0 skipped, 0 failed.' '$work/out'"
check "a failed test fails" "shard '$work/failed' 0 \"\$(report unexpected failed one two)\" && ! verify '$work/failed' no-js && grep -qF 'unexpected (failed)' '$work/out'"
check "a test the list doesn't hold fails" "shard '$work/extra' 0 \"\$(report expected passed one two three)\" && ! verify '$work/extra' no-js && grep -qF \"the project's list doesn't hold it\" '$work/out'"
check "a project's shard missing fails" "mkdir -p '$work/none' && ! verify '$work/none' no-js && grep -qF 'not 1 to 1' '$work/out'"
check "a leg's project with no motion trace fails" "! verify '$work/pass' --motion=no-js no-js && grep -qF 'no shard kept a motion trace' '$work/out'"
check "and passes with one" "shard '$work/motion' 3 \"\$(report expected passed one two)\" && verify '$work/motion' --motion=no-js no-js"
mkdir -p "$work/flat" && cp "$work/pass/unit/"*.json "$work/flat/"
check "a lone shard downloaded straight into the folder is read" "verify '$work/flat' no-js && grep -qF '2 passed' '$work/out'"
cp -R "$work/pass/unit" "$work/pass/twice"
check "a shard reported twice fails" "! verify '$work/pass' no-js && grep -qF 'are [1, 1], not 1 to 1' '$work/out'"

# The 1.11.0 audit's ALL-I2-1 (D-3350): the times are weighed from a green run's shard reports, the longest leg kept, and
# the plan fails once more than a quarter of the specs are listed by no project. A tree of its own, as the script reads
# tools/e2e-shards.json and tests/e2e from where it runs.
tree="$work/tree"
mkdir -p "$tree/tools" "$tree/tests/e2e"
for spec in a b c d; do : > "$tree/tests/e2e/$spec.spec.ts"; done
printf '{"shards":{"no-js":1},"elsewhere":[],"seconds":{"no-js":{"tests/e2e/a.spec.ts":1}}}\n' > "$tree/tools/e2e-shards.json"
e2e() { ( cd "$tree" && node "$OLDPWD/tools/e2e-shards.mjs" "$@" ) > "$work/out" 2>&1; }
check "the plan fails where more than a quarter of the specs are listed by no project, saying to weigh (ALL-I2-1)" \
	"! e2e plan && grep -qF '3 of 4 spec files are listed by no project' '$work/out' && grep -qF 'weigh' '$work/out'"
# timed <dir> <ms of a> <ms of b>: one leg's shard of no-js, a.spec.ts's two tests and b.spec.ts's one.
timed() {
	mkdir -p "$1"
	echo '{"project":"no-js","shard":1}' > "$1/meta.json"
	jq -nc --argjson a "$2" --argjson b "$3" '{suites: [{title: "a.spec.ts", specs: [{title: "one", file: "a.spec.ts", tests: [{projectName: "no-js", results: [{duration: ($a - 500)}]}]}, {title: "two", file: "a.spec.ts", tests: [{projectName: "no-js", results: [{duration: 500}]}]}], suites: [{title: "b", specs: [{title: "three", file: "b.spec.ts", tests: [{projectName: "no-js", results: [{duration: $b}]}]}]}]}]}' > "$1/report.json"
}
timed "$work/run/unit-newest--no-js-1" 2500 1000
timed "$work/run/unit-oldest--no-js-1" 4000 200
check "weigh writes each file's seconds from the shard reports, the longest leg kept (ALL-I2-1)" \
	"e2e weigh '$work/run' && [ \"\$(jq -c '.seconds' '$tree/tools/e2e-shards.json')\" = '{\"no-js\":{\"tests/e2e/a.spec.ts\":4,\"tests/e2e/b.spec.ts\":1}}' ] && [ \"\$(jq -c '.shards' '$tree/tools/e2e-shards.json')\" = '{\"no-js\":1}' ]"
printf '{"shards":{"no-js":1,"rtl":1},"elsewhere":[],"seconds":{"no-js":{"tests/e2e/a.spec.ts":1},"rtl":{"tests/e2e/a.spec.ts":1}}}\n' > "$tree/tools/e2e-shards.json"
cp "$tree/tools/e2e-shards.json" "$work/before.json"
check "a run with a project missing writes nothing, naming it (ALL-I2-1)" \
	"! e2e weigh '$work/run' && grep -qF 'No report in' '$work/out' && grep -qF 'rtl' '$work/out' && cmp -s '$work/before.json' '$tree/tools/e2e-shards.json'"
printf '{"shards":{"no-js":1},"elsewhere":["tests/e2e/d.spec.ts"],"seconds":{"no-js":{"tests/e2e/a.spec.ts":1,"tests/e2e/b.spec.ts":2}}}\n' > "$tree/tools/e2e-shards.json"
check "and passes with a quarter or fewer unlisted (ALL-I2-1)" "e2e plan"

if [ "$fail" -ne 0 ]; then
	echo "e2e-shards selftest: FAILED"
	exit 1
fi
echo "e2e-shards selftest: every case holds."
