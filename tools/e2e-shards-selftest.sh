#!/usr/bin/env bash
# tools/e2e-shards.mjs, held to what it promises (D-1479): every project's plan places each of its files in one shard;
# and its verify passes the shards that ran a project's list once, and fails a shard missing or reported twice, a test in
# no shard, a test failed, a test the list doesn't hold, and a leg with no motion trace.
set -euo pipefail
cd "$(dirname "$0")/.."
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}
work="$(mktemp -d "${TMPDIR:-/tmp}/e2e-shards.XXXXXX")"
trap 'rm -rf "$work"' EXIT

check "every project's plan holds each of its files once" "node tools/e2e-shards.mjs plan > /dev/null"
check "a shard's filters are anchored file paths" "node tools/e2e-shards.mjs filters webkit-tablet 1 | grep -xF '/tests/e2e/builder\\.spec\\.ts\$' > /dev/null"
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
check "a failed test fails" "shard '$work/failed' 0 \"\$(report unexpected failed one two)\" && ! verify '$work/failed' no-js && grep -qF 'unexpected (failed)' '$work/out'"
check "a test the list doesn't hold fails" "shard '$work/extra' 0 \"\$(report expected passed one two three)\" && ! verify '$work/extra' no-js && grep -qF \"the project's list doesn't hold it\" '$work/out'"
check "a project's shard missing fails" "mkdir -p '$work/none' && ! verify '$work/none' no-js && grep -qF 'not 1 to 1' '$work/out'"
check "a leg's project with no motion trace fails" "! verify '$work/pass' --motion=no-js no-js && grep -qF 'no shard kept a motion trace' '$work/out'"
check "and passes with one" "shard '$work/motion' 3 \"\$(report expected passed one two)\" && verify '$work/motion' --motion=no-js no-js"
mkdir -p "$work/flat" && cp "$work/pass/unit/"*.json "$work/flat/"
check "a lone shard downloaded straight into the folder is read" "verify '$work/flat' no-js && grep -qF '2 passed' '$work/out'"
cp -R "$work/pass/unit" "$work/pass/twice"
check "a shard reported twice fails" "! verify '$work/pass' no-js && grep -qF 'are [1, 1], not 1 to 1' '$work/out'"

if [ "$fail" -ne 0 ]; then
	echo "e2e-shards selftest: FAILED"
	exit 1
fi
echo "e2e-shards selftest: every case holds."
