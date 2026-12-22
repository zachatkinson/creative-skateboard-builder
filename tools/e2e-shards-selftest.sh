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
check "a shard's filters are anchored file paths" "for k in \$(seq \"\$(node tools/e2e-shards.mjs count firefox-desktop)\"); do node tools/e2e-shards.mjs filters firefox-desktop \"\$k\"; done | grep -xF '/tests/e2e/builder-without-script\\.spec\\.ts\$' > /dev/null"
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
# The times CI keeps 30 days (D-3764): each test's key, status, milliseconds summed over its results, and retries.
jq -nc '{suites: [{title: "a.spec.ts", specs: [{title: "one", file: "a.spec.ts", line: 3, column: 2, tests: [{projectName: "rtl", status: "flaky", results: [{duration: 700}, {duration: 300}]}]}], suites: [{title: "b", specs: [{title: "two", file: "a.spec.ts", line: 9, column: 4, tests: [{projectName: "rtl", status: "expected", results: [{duration: 250}]}]}]}]}]}' > "$work/timed.json"
check "timings writes each test's key, status, time and retries from a shard's report (D-3764)" \
	"node tools/e2e-shards.mjs timings '$work/timed.json' '$work/timings/t.json' > /dev/null && [ \"\$(jq -c '[.tests[] | [.key, .status, .ms, .retries]]' '$work/timings/t.json')\" = '[[\"rtl › a.spec.ts:3:2 › one\",\"flaky\",1000,1],[\"rtl › a.spec.ts:9:4 › b › two\",\"expected\",250,0]]' ]"
check "weigh writes each file's seconds from the shard reports, the longest leg kept (ALL-I2-1)" \
	"e2e weigh '$work/run' && [ \"\$(jq -c '.seconds' '$tree/tools/e2e-shards.json')\" = '{\"no-js\":{\"tests/e2e/a.spec.ts\":4,\"tests/e2e/b.spec.ts\":1}}' ] && [ \"\$(jq -c '.shards' '$tree/tools/e2e-shards.json')\" = '{\"no-js\":1}' ]"
printf '{"shards":{"no-js":1,"rtl":1},"elsewhere":[],"seconds":{"no-js":{"tests/e2e/a.spec.ts":1},"rtl":{"tests/e2e/a.spec.ts":1}}}\n' > "$tree/tools/e2e-shards.json"
cp "$tree/tools/e2e-shards.json" "$work/before.json"
check "a run with a project missing writes nothing, naming it (ALL-I2-1)" \
	"! e2e weigh '$work/run' && grep -qF 'No report in' '$work/out' && grep -qF 'rtl' '$work/out' && cmp -s '$work/before.json' '$tree/tools/e2e-shards.json'"
printf '{"shards":{"no-js":1},"elsewhere":["tests/e2e/d.spec.ts"],"seconds":{"no-js":{"tests/e2e/a.spec.ts":1,"tests/e2e/b.spec.ts":2}}}\n' > "$tree/tools/e2e-shards.json"
check "and passes with a quarter or fewer unlisted (ALL-I2-1)" "e2e plan"

# A rerun of a failed shard runs only what failed (D-3744): tools/e2e-shard-run.sh gives Playwright --last-failed on a
# rerun (run attempt 2 or more) whose previous attempt left a last-run.json that lists failures, and runs the shard whole
# otherwise, never on nothing; the rerun's report is merged into the previous attempt's, so the shard's verify still
# sees every test of the shard once. A stub npm notes its arguments and writes the report a run of "one" alone would.
mkdir -p "$work/bin"
cat > "$work/bin/npm" <<'STUB'
#!/usr/bin/env bash
printf '%s\n' "$*" > "$FAKE_ARGS"
cp "$FAKE_REPORT" "$PLAYWRIGHT_JSON_OUTPUT_FILE"
exit "${FAKE_EXIT:-0}"
STUB
chmod +x "$work/bin/npm"
shard_run() { # attempt, then the stub's report and exit; the shard's folder is $work/unit
	: > "$work/args"
	FAKE_ARGS="$work/args" FAKE_REPORT="$2" FAKE_EXIT="${3:-0}" PATH="$work/bin:$PATH" GITHUB_RUN_ATTEMPT="$1" \
		CBUILD_E2E_UNIT="$work/unit" bash tools/e2e-shard-run.sh no-js 1 > "$work/run.out" 2>&1
}
# previous <failed-ids-json>: what the failed attempt uploaded: its report (one failed, two passed) and last-run.json.
previous() {
	rm -rf "$work/unit"; mkdir -p "$work/unit"
	{ report unexpected failed one | jq -c --argjson two "$(report expected passed two | jq -c '.suites[0].specs[0]')" '.suites[0].specs += [$two | .line = 2]'; } > "$work/unit/report.json"
	printf '{"status":"failed","failedTests":%s}\n' "$1" > "$work/unit/last-run.json"
}
report expected passed one > "$work/one-passes.json"
report unexpected failed one > "$work/one-fails.json"
rm -rf "$work/unit"
check "the first attempt runs the shard whole" "shard_run 1 '$work/one-passes.json' && ! grep -qF -- '--last-failed' '$work/args' && grep -qF -- '--project=no-js' '$work/args'"
previous '["abc"]'
check "a first attempt does not read an earlier attempt's list" "shard_run 1 '$work/one-passes.json' && ! grep -qF -- '--last-failed' '$work/args'"
previous '["abc"]'
check "a rerun with failures listed passes --last-failed" "shard_run 2 '$work/one-passes.json' && grep -qF -- '--last-failed' '$work/args'"
check "and the shard's report holds every test, the rerun's result in place of the failure" "mkdir -p '$work/merged' && cp '$work/unit/report.json' '$work/merged/report.json' && echo '{\"project\":\"no-js\",\"shard\":1,\"motion\":0}' > '$work/merged/meta.json' && report skipped '' one two > '$work/merged/list.json' && verify '$work/merged' no-js && grep -qF '2 passed, 0 skipped, 0 failed' '$work/out'"
check "and the previous report is not left in the shard's folder" "[ ! -e '$work/unit/previous.json' ]"
rm -rf "$work/unit"
check "a rerun with no list from the earlier attempt runs whole" "shard_run 2 '$work/one-passes.json' && ! grep -qF -- '--last-failed' '$work/args'"
previous '[]'
check "a rerun whose list is empty runs whole, never on nothing" "shard_run 2 '$work/one-passes.json' && ! grep -qF -- '--last-failed' '$work/args'"
previous '["abc"]'
echo 'not json' > "$work/unit/last-run.json"
check "a rerun whose list can't be read runs whole" "shard_run 2 '$work/one-passes.json' && ! grep -qF -- '--last-failed' '$work/args'"
previous '["abc"]'
rm "$work/unit/report.json"
check "a rerun with a list but no earlier report runs whole" "shard_run 2 '$work/one-passes.json' && ! grep -qF -- '--last-failed' '$work/args'"
previous '["abc"]'
check "a rerun that fails again fails the job, and its report still fails the shard's verify" "! shard_run 2 '$work/one-fails.json' 1 && mkdir -p '$work/again' && cp '$work/unit/report.json' '$work/again/report.json' && echo '{\"project\":\"no-js\",\"shard\":1,\"motion\":0}' > '$work/again/meta.json' && report skipped '' one two > '$work/again/list.json' && ! verify '$work/again' no-js && grep -qF 'unexpected (failed)' '$work/out'"

# tools/e2e-sites.sh, a shard's sites, one a worker (D-3766): more than one only under CI, and a command run in each
# listed site's checkout with its port. Its start is proved on CI's chromium-desktop shards.
check "more than one site is refused outside CI" "! env -u CI bash tools/e2e-sites.sh start 2 2> '$work/sites-err' && grep -qF 'under CI alone' '$work/sites-err'"
check "a count that is not a number is refused" "! CI=1 bash tools/e2e-sites.sh start two 2> /dev/null"
mkdir -p "$work/site-2"
check "each runs the command in each listed site's checkout with its ports" "CBUILD_E2E_SITES='8898:$root 8900:$work/site-2' bash tools/e2e-sites.sh each sh -c 'echo \"\$PWD \$CBUILD_PORT \$CBUILD_TESTS_PORT\"' > '$work/each' && printf '%s\\n' '$root 8898 8899' '$work/site-2 8900 8901' | diff - '$work/each'"
check "each runs in this checkout alone where no sites are listed" "env -u CBUILD_E2E_SITES CBUILD_PORT=8902 CBUILD_TESTS_PORT=8903 bash tools/e2e-sites.sh each sh -c 'echo \"\$PWD \$CBUILD_PORT\"' > '$work/alone' && grep -qxF '$root 8902' '$work/alone'"

if [ "$fail" -ne 0 ]; then
	echo "e2e-shards selftest: FAILED"
	exit 1
fi
echo "e2e-shards selftest: every case holds."
