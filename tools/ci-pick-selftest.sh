#!/usr/bin/env bash
# tools/ci-pick.sh, held to what it promises (D-1082, D-1479): a push or a pull request keeps every leg, browser group
# and browser part; a manual run with a part keeps the legs, or the groups and parts, whose name holds it; a part that
# matches nothing, or one given to a job with no matrix, fails and names what there is. And ci.yml gives each job the
# manual run's guard. From #342 (D-3223): the passed-code marker is left by a full run that does all of it, a manual run
# of every job (`job=all`) among them, and by no run of one job, a part, a draft's form or a run that skipped the legs.
# shellcheck disable=SC2034 # $out is read by check's eval.
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
# Its own file for ci-pick.sh's errors: three lanes run composer gates at once, and $TMPDIR is the user's (D-1550).
err="$work/err"
legs='[{"name":"Lighthouse CI (newest)","part":"lighthouse"},{"name":"Integration (oldest)","part":"integration"},{"name":"Integration (variants: HPOS syncing)","part":"the-rest"}]'
groups='[{"name":"Plugin Check, the zip, browser (oldest)","slug":"oldest"},{"name":"Browser (webkit, phone)","slug":"webkit-phone"},{"name":"Browser (rtl)","slug":"rtl"}]'
parts='[{"part":"updates","run":"a"},{"part":"visual","run":"b"}]'
pick() { EVENT="$1" JOB="$2" PART="$3" FULL="${4:-true}" BROWSERS="${5:-every}" HEAVY="${6:-true}" LEGS="$legs" BROWSER_GROUPS="$groups" PARTS="$parts" bash tools/ci-pick.sh 2> "$err"; }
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

# The marker (D-188), from a run that does all of it (#342, D-3223).
marks() {
	local said
	said="$(pick "$@")"
	grep -qx 'marker=true' <<< "$said"
}
check "a pull request's full run leaves the marker" "marks pull_request '' ''"
check "a push to main that runs everything leaves it" "marks push '' ''"
check "a manual run of every job, whole and in full, leaves it" "marks workflow_dispatch all ''"
check "a manual run of one job leaves none" "! marks workflow_dispatch browsers '' && ! marks workflow_dispatch integration ''"
check "a manual run of every job in a draft's form leaves none" "! marks workflow_dispatch all '' false two"
check "a draft, or a run with fewer browser projects, leaves none" "! marks pull_request '' '' false two && ! marks pull_request '' '' true two"
check "a run that skipped the legs for a marker already left leaves none" "! marks pull_request '' '' true every false && ! marks workflow_dispatch all '' true every false"
check "a manual run of every job with a part fails, as it runs every job whole" "! pick workflow_dispatch all visual > /dev/null && grep -q 'runs every job whole' \"\$err\""
check "and ci.yml uploads the marker by what this script says" "grep -F \"if: steps.pick.outputs.marker == 'true'\" '.github/workflows/ci.yml' > /dev/null"

# Every job either is the manual run's named job or is skipped on one: its `if:` names it, or it needs a job that does.
workflow=.github/workflows/ci.yml
for job in static js mutation integration suite browsers; do
	check "ci.yml's ${job} job runs alone on a manual run that names it" "awk -v job='${job}' '\$0 == \"  \" job \":\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == '${job}'\" > /dev/null"
	check "and the manual run offers it" "awk '/^      job:\$/ { on = 1 } on && /options:/ { print; exit }' '$workflow' | grep -E '(\\[| )${job}(,|\\])' > /dev/null"
	check "and runs it on a manual run of every job (#342)" "awk -v job='${job}' '\$0 == \"  \" job \":\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == 'all'\" > /dev/null"
done
check "the manual run offers every job at once (#342)" "awk '/^      job:\$/ { on = 1 } on && /options:/ { print; exit }' '$workflow' | grep -E '(\\[| )all(,|\\])' > /dev/null"
for job in browser-checks e2e e2e-merge; do
	check "ci.yml's ${job} job runs with the browsers job on a manual run" "awk -v job='${job}' '\$0 == \"  \" job \":\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == 'browsers'\" > /dev/null"
done
for job in browser-checks e2e e2e-merge suite-merge; do
	check "ci.yml's ${job} job runs on a manual run of every job (#342)" "awk -v job='${job}' '\$0 == \"  \" job \":\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == 'all'\" > /dev/null"
done
check "the variants' halves run with the integration legs on a manual run (D-3864)" "awk '\$0 == \"  variants:\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == 'integration'\" | grep -F \"inputs.job == 'all'\" > /dev/null"
check "and the jobs' minutes wait for them (D-3864)" "awk '\$0 == \"  minutes:\" { on = 1; next } on && /^    needs:/ { print; exit }' '$workflow' | grep -E '[[, ]variants[],]' > /dev/null"
check "suite-merge runs with the suite" "awk '\$0 == \"  suite-merge:\" { on = 1; next } on && /^  [a-z-]+:\$/ { on = 0 } on && /^    if:/ { print }' '$workflow' | grep -F \"inputs.job == 'suite'\" > /dev/null"

# The static and js jobs keep PHPStan's result cache and ESLint's between runs (D-3734): the folders, keyed on the lock
# file, the tool's config and the runner, falling back to the last cache of the same inputs, then to any.
step_of() { awk -v job="$1" '$0 == "  " job ":" { on = 1; next } on && /^  [a-z-]+:$/ { on = 0 } on' "$workflow"; }
check "the static job restores and saves PHPStan's result cache" "step_of static | grep -F 'uses: actions/cache@' | grep -E '@[0-9a-f]{40} # v[0-9]' > /dev/null && step_of static | grep -F 'path: tmp/cache/phpstan' > /dev/null"
check "keyed on composer.lock and phpstan's config, with restore keys" "step_of static | grep -F \"hashFiles('composer.lock', 'phpstan*.neon'\" > /dev/null && step_of static | grep -A3 -F 'restore-keys:' | grep -F 'phpstan-' > /dev/null"
check "the js job restores and saves ESLint's cache" "step_of js | grep -F 'uses: actions/cache@' > /dev/null && step_of js | grep -F 'path: tmp/cache/eslint' > /dev/null && step_of js | grep -F \"hashFiles('package-lock.json', 'eslint.config.js'\" > /dev/null"
check "and lint:js writes the cache there, by content, as a fresh checkout's file times differ" "grep -F '\"lint:js\": \"bash tools/js-scope.sh wp-scripts lint-js --cache --cache-strategy content --cache-location tmp/cache/eslint/ ' package.json > /dev/null"
check "no other job restores a cache of these" "[ \"\$(grep -c 'path: tmp/cache/' '$workflow')\" = 2 ]"

# A browser shard on a slow runner fails in its first minutes, not at its timeout (D-3741): tools/runner-check.php times
# the unit benchmarks' fixed work against the Mac's (MachineSpeed::REFERENCE) and fails over MachineSpeed::MOST times it.
# A stub stands in for the timing.
reference="$(sed -n 's/.*const REFERENCE = \([0-9.]*\);.*/\1/p' tests/Support/MachineSpeed.php)"
times() { awk -v r="$reference" -v f="$1" 'BEGIN { printf "%.3f", r * f }'; }
runner() { CBUILD_RUNNER_TOOK_MS="$1" RUNNER_NAME=GitHub-Actions-7 php -d xdebug.mode=off tools/runner-check.php > "$work/runner.out" 2>&1; }
check "a runner 1.2 times the reference passes the shard's speed check" "runner \"\$(times 1.2)\""
code=0
runner "$(times 3.6)" || code=$?
check "a runner 3.6 times the reference fails it, with the factor, the runner's name and what to do" "[ \"$code\" = 1 ] && grep -F 'GitHub-Actions-7 is 3.6 times slower' '$work/runner.out' > /dev/null && grep -F 'a slow runner, not the change: rerun this job' '$work/runner.out' > /dev/null"
check "a runner 3 times the reference, a fair x64 runner near the benchmarks' limit, passes, and says its factor" "runner \"\$(times 3)\" && grep -F '3.0 times the reference, under 3.5' '$work/runner.out' > /dev/null"
check "a runner just under the limit passes, just over fails" "runner \"\$(times 3.49)\" && ! runner \"\$(times 3.51)\""
# Its verdict, and nothing else, writes the mark's file where CBUILD_RUNNER_SLOW_FILE names one, which the browser
# jobs' step "Runner too slow, marked for one rerun" reads for rerun.yml (D-3866).
slow_file="$work/slow/runner-slow.txt"
code=0
CBUILD_RUNNER_SLOW_FILE="$slow_file" runner "$(times 3.6)" || code=$?
check "a runner over the limit writes its sentence to the mark's file, and still fails (D-3866)" "[ \"$code\" = 1 ] && grep -F 'GitHub-Actions-7 is 3.6 times slower' '$slow_file' > /dev/null"
rm -f "$slow_file"
CBUILD_RUNNER_SLOW_FILE="$slow_file" runner "$(times 1.2)" || true
check "one under the limit writes none" "[ ! -e '$slow_file' ]"
check "every job that checks its runner is marked on its verdict alone: the shards, the browser parts and the benchmarks" "[ \"\$(grep -c 'CBUILD_RUNNER_SLOW_FILE: tmp/runner-slow.txt' '$workflow')\" = 2 ] && [ \"\$(grep -c \"if: \\\${{ failure() && hashFiles('tmp/runner-slow.txt') != '' }}\" '$workflow')\" = 4 ]"
# Lighthouse's job writes the mark from its reports after its run, and marks itself after that (D-4198): the integration
# job's one mark step comes after the step that runs tools/lhci-runner.mjs with the Lighthouse step's outcome.
check "the Lighthouse job marks a slow runner's red after its run, with its outcome (D-4198)" "awk '/tools\/lhci-runner\.mjs tmp\/lhci \"\\\$OUTCOME\"/ { r = NR } /OUTCOME: \\\$\{\{ steps\.lhci\.outcome \}\}/ { o = NR } /name: Runner too slow, marked for one rerun/ && r && ! m { m = NR } END { exit ! ( o && r > o && m > r ) }' '$workflow'"
check "the limit and the reference are MachineSpeed's, written nowhere else" "! grep -vE '^\\s*(\\*|/\\*|//)' tools/runner-check.php | grep -E '[^0-9.]3\\.5[^0-9]|5\\.2[^0-9]' > /dev/null"
check "every browser shard runs the check after its set-up and before its site starts" "step_of browsers | awk '/uses: shivammathur\\/setup-php/ { s = NR } /uses: ramsey\\/composer-install/ { c = NR } /runner-check\\.php/ { r = NR } /npm run env:start/ { e = NR } END { exit ! ( s && c && r > c && e > r ) }'"
# The sharded legs (the e2e job) are where run 50452827010's slow runner was: they run it too, before their site.
check "every sharded browser leg runs it after its set-up and before its site starts" "step_of e2e | awk '/uses: ramsey\\/composer-install/ { c = NR } /runner-check\\.php/ { r = NR } /tools\\/e2e-sites\\.sh start/ { e = NR } END { exit ! ( c && r > c && e > r ) }'"
check "and only the browser jobs run it" "[ \"\$(grep -c 'runner-check.php' '$workflow')\" = 2 ]"
# Item 39 (D-3778): the integration benchmarks hold their budgets scaled by RunnerSpeed, at most RunnerSpeed::MOST
# times; a runner past that ran some eleven minutes to fail a budget (run 50538672884's Redis job: the fixed work
# 25.74 ms against 7.05, 3.65 times). The check, in its benchmarks mode, fails at once over MOST, naming the runner.
bench_reference="$(sed -n 's/.*const REFERENCE = \([0-9.]*\);.*/\1/p' tests/Support/RunnerSpeed.php)"
bench() { CBUILD_RUNNER_CHECK=benchmarks CBUILD_RUNNER_TOOK_MS="$(awk -v r="$bench_reference" -v f="$1" 'BEGIN { printf "%.3f", r * f }')" RUNNER_NAME=GitHub-Actions-9 php -d xdebug.mode=off tools/runner-check.php > "$work/bench.out" 2>&1; }
code=0
bench 3.651 || code=$?
check "a benchmark runner 3.65 times the calibration fails at once, naming the runner, its ratio and the cap (D-3778)" "[ \"$code\" = 1 ] && grep -F 'Runner GitHub-Actions-9 is 3.7x slower than the calibration (the fixed work 25.74 ms against 7.05 ms), over the 2.5x cap: rerun the job.' '$work/bench.out' > /dev/null"
check "one 2.4 times it passes and says its ratio" "bench 2.4 && grep -F 'GitHub-Actions-9: 2.4x the calibration, under the 2.5x cap' '$work/bench.out' > /dev/null"
check "the cap is RunnerSpeed::MOST: just under passes, just over fails" "bench 2.49 && ! bench 2.51"
# The benchmarks' script runs it in the integration site's CLI, where RunnerSpeed reads the database, before either run,
# on a shared runner alone; its failure stops the script before a benchmark runs.
bs="$work/bench-script"
mkdir -p "$bs/tools/integration/vendor/bin" "$bs/bin"
cp tools/benchmark-integration.sh tools/ports.sh "$bs/tools/"
touch "$bs/tools/integration/vendor/bin/phpunit"
printf '#!/usr/bin/env bash\necho "$*" >> "$BS_LOG"\ncase "$*" in *runner-check.php*) [ -z "${BS_SLOW:-}" ] ;; esac\n' > "$bs/bin/npx"
printf '#!/usr/bin/env bash\nexit 0\n' > "$bs/bin/docker"
chmod +x "$bs/bin/npx" "$bs/bin/docker"
bs_run() { ( cd "$bs" && PATH="$bs/bin:$PATH" BS_LOG="$work/bs.log" CBUILD_DOCKER=true "$@" bash tools/benchmark-integration.sh ) > /dev/null 2>&1; }
: > "$work/bs.log"
bs_run env CBUILD_BENCHMARK_SHARED=1 RUNNER_NAME=GitHub-Actions-9 || true
check "on a shared runner the benchmarks' script checks the runner in the site's CLI first, with its name (D-3778)" "sed -n 1p '$work/bs.log' | grep -F 'CBUILD_RUNNER_CHECK=benchmarks' | grep -F 'RUNNER_NAME=GitHub-Actions-9' | grep -F 'wp eval-file --use-include tools/runner-check.php' > /dev/null && [ \"\$(grep -c 'phpunit' '$work/bs.log')\" = 2 ]"
: > "$work/bs.log"
code=0
bs_run env CBUILD_BENCHMARK_SHARED=1 BS_SLOW=1 || code=$?
check "and a slow runner stops it before any benchmark runs" "[ \"$code\" != 0 ] && ! grep -q phpunit '$work/bs.log'"
: > "$work/bs.log"
bs_run env CBUILD_BENCHMARK_SHARED=0 || true
check "off a shared runner nothing is checked: the budgets hold as set" "! grep -q runner-check '$work/bs.log' && grep -q phpunit '$work/bs.log'"
check "the static job forces the domain's path coverage on main, on tags and on a full manual run, and no pull request's push (D-3741)" "step_of static | grep -F 'CBUILD_COVERAGE_PATH:' | grep -F \"inputs.job == 'all' && inputs.form != 'draft'\" | grep -F \"github.ref == 'refs/heads/main'\" | grep -F \"startsWith(github.ref, 'refs/tags/')\" > /dev/null && ! step_of static | grep -F 'CBUILD_COVERAGE_PATH:' | grep -F pull_request > /dev/null"

# A rerun of a failed shard runs only what failed (D-3744; tools/e2e-shards-selftest.sh holds the script's cases): the
# shard job runs tools/e2e-shard-run.sh, and on a run attempt after the first downloads its own earlier upload, the
# report and last-run.json, into the folder the script reads, which it may lack (a shard that left none runs whole).
check "ci.yml's shard job runs its tests by tools/e2e-shard-run.sh" "step_of e2e | grep -F 'bash tools/e2e-shard-run.sh \"\$PROJECT\" \"\$SHARD\"' > /dev/null"
check "and downloads its earlier attempt's upload only on a rerun, into the folder the script reads" "step_of e2e | grep -B2 -A8 'actions/download-artifact@' | grep -F 'if: github.run_attempt > 1' > /dev/null && step_of e2e | grep -A8 'actions/download-artifact@' | grep -F 'name: unit-\${{ matrix.slug }}--\${{ matrix.project }}-\${{ matrix.shard }}' > /dev/null && step_of e2e | grep -A8 'actions/download-artifact@' | grep -F 'path: tmp/e2e-unit' > /dev/null"
check "which a missing upload does not fail" "step_of e2e | grep -A8 'actions/download-artifact@' | grep -F 'continue-on-error: true' > /dev/null"
check "the download comes before the shard's tests" "step_of e2e | awk '/actions\\/download-artifact@/ && ! d { d = NR } /e2e-shard-run\\.sh/ && ! r { r = NR } END { exit ! ( d && r > d ) }'"
check "the upload carries last-run.json with the report, replacing the earlier attempt's (gate 42)" "step_of e2e | grep -A8 'name: unit-' | grep -F 'overwrite: true' > /dev/null && step_of e2e | grep -F 'path: tmp/e2e-unit' > /dev/null"

if [ "$fail" -ne 0 ]; then
	echo "ci-pick selftest: FAILED"
	exit 1
fi
echo "ci-pick selftest: every case holds."
