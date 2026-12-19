#!/usr/bin/env bash
# tools/run-history.mjs (M22 item 7, D-3779): one JSON line a /verify or handback run, appended to
# tmp/verify/history.jsonl, with the commit, the tree's changes, the lane, the run's times and exit, each step's status
# and seconds, and the tests its logs count; and verify.sh and handback.sh each append theirs, and keep the file.
set -euo pipefail
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
# The scaffold: $root, $work, check() and the throwaway repository (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
selftest_repo
echo one > a.txt && git add a.txt && git commit -qm one
head="$(git rev-parse HEAD)"
logs="$work/logs"
mkdir -p "$logs"

# Logs as the tools print them: PHPUnit 13 under paratest, PHPUnit 9.6 in the integration site, Vitest, focused.sh's
# plan and Playwright's summary.
printf 'ParaTest upon PHPUnit 13.0.1 by Sebastian Bergmann\n\nOK (2108 tests, 9000 assertions)\n' > "$logs/unit.log"
printf 'PHPUnit 9.6.29 by Sebastian Bergmann\n\nTests: 640, Assertions: 3000, Failures: 1.\n' > "$logs/integration.log"
printf ' Test Files  90 passed (90)\n      Tests  2 failed | 700 passed (702)\n' > "$logs/vitest.log"
printf '  browser tests/e2e/cart.spec.ts  (changed)\n  browser tests/e2e/smoke.spec.ts > "loads"  (x)\n+ npx playwright test\n  41 passed (1.2m)\n  2 flaky\n' > "$logs/browser.log"
printf 'composer check\tok\t95\t%s/unit.log\nbash tools/focused.sh\tFAILED\t610\t%s/integration.log\nnpm run check\tok\t70\t%s/vitest.log\nbrowsers\tok\t300\t%s/browser.log\ncomposer audit:deps\tskipped\t0\t\n' "$logs" "$logs" "$logs" "$logs" > "$logs/steps.tsv"
echo two > a.txt
CBUILD_HISTORY="$work/h.jsonl" CBUILD_PORT=8900 node "$root/tools/run-history.mjs" handback "$logs/steps.tsv" 1766140000 1766141075 1
# shellcheck disable=SC2034 # read by check's eval.
line="$(cat "$work/h.jsonl")"
check "it appends one JSON line" "[ \"\$(wc -l < '$work/h.jsonl' | tr -d ' ')\" = 1 ] && jq -e . <<< \"\$line\" > /dev/null"
check "with the tool, the commit, the tree's changes and the lane" "[ \"\$(jq -r '[.tool, .commit, .dirty, .lane] | map(tostring) | join(\" \")' <<< \"\$line\")\" = 'handback $head true 2' ]"
check "its start and end in UTC, and its exit code" "[ \"\$(jq -r '[.started, .ended, .exit] | map(tostring) | join(\" \")' <<< \"\$line\")\" = '2025-12-19T10:26:40.000Z 2025-12-19T10:44:35.000Z 1' ]"
check "each step's status and seconds, skipped ones too" "[ \"\$(jq -r '[.steps[] | \"\(.name)=\(.status)/\(.seconds)\"] | join(\",\")' <<< \"\$line\")\" = 'composer check=ok/95,bash tools/focused.sh=FAILED/610,npm run check=ok/70,browsers=ok/300,composer audit:deps=skipped/0' ]"
check "and the tests: unit, integration, Vitest, the browser tests picked and run" "[ \"\$(jq -c .tests <<< \"\$line\")\" = '{\"unit\":2108,\"integration\":640,\"vitest\":702,\"browserPicked\":2,\"browserRun\":43}' ]"
git checkout -q -- a.txt
CBUILD_HISTORY="$work/h.jsonl" CBUILD_PORT=9990 node "$root/tools/run-history.mjs" verify "$logs/steps.tsv" 1766140000 1766140100 0
check "a second run appends, a clean tree and a port no lane's said so" "[ \"\$(wc -l < '$work/h.jsonl' | tr -d ' ')\" = 2 ] && [ \"\$(tail -n 1 '$work/h.jsonl' | jq -r '[.tool, .dirty, .lane] | map(tostring) | join(\" \")')\" = 'verify false :9990' ]"

# Both tools write it, and /verify's clearing of tmp/verify/ before a run leaves it.
cd "$root"
check "verify.sh appends its line on exit, every exit" "grep -qE '^\s*node tools/run-history.mjs verify ' tools/verify.sh && grep -q 'record_history' tools/verify.sh && awk '/^finish\(\) \{/,/^\}/' tools/verify.sh > '$work/finish.txt' && grep -q record_history '$work/finish.txt'"
check "and clears its logs, not the history" "! grep -qx 'rm -rf \"\$logs\"' tools/verify.sh && grep -q 'history.jsonl' tools/verify.sh"
check "handback.sh appends its line after its block" "grep -qE '^\s*node tools/run-history.mjs handback ' tools/handback.sh"

if [ "$fail" -ne 0 ]; then
	echo "Run history selftest: FAILED"
	exit 1
fi
echo "Run history selftest: every case holds."
