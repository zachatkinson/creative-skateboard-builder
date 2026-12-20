#!/usr/bin/env bash
# tools/sort-failures.sh's cases (D-920), with a stand-in for the reruns, so no browser or site runs:
# - a test that fails on every rerun is real; one that passes on all five alone is load; one that fails once in five
#   is real;
# - a Playwright JSON report and a PHPUnit JUnit file are each read;
# - the exit code is non-zero whenever the report held a failure, load or not, and zero for a clean report;
# - the report it read is left as it was;
# - a PHPUnit data provider's case is run again by its class and method, and a rerun that ran no test fails (ALL-N-4);
# - each row names the open issue labelled flaky that holds its test, by its title, method or file and line, or says
#   there is none, or that GitHub was not asked (TEST-5, D-3203).
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
here="$(cd "$(dirname "$0")" && pwd)"

# The stand-in rerun: its outcome comes from the test's id, a Playwright test's line or a PHPUnit test's name. "always"
# (line 10) fails every time, "alone" (line 20) passes every time, as one that failed only beside other work, and
# "once" (line 30) fails on its third run alone. Any other id fails, so a case left out of this list shows.
cat > "$work/rerun.sh" << 'EOF'
#!/usr/bin/env bash
case "$2" in
	*always* | *:10@*) exit 1 ;;
	*alone* | *:20@*) exit 0 ;;
	*once* | *:30@*)
		count_file="$WORK/once-count"
		count=$(( $(cat "$count_file" 2> /dev/null || echo 0) + 1 ))
		echo "$count" > "$count_file"
		[ "$count" -ne 3 ] ;;
	# A data provider's case (ALL-N-4): PHPUnit runs it by its class and method alone. Given the JUnit name whole, data
	# set and entities and all, its filter matches nothing, and it says so and exits 0, as does a test that is gone.
	CartTest::test_sets) exit 1 ;;
	*test_sets* | *test_gone*) echo 'No tests executed!'; exit 0 ;;
	*) exit 1 ;;
esac
EOF
chmod +x "$work/rerun.sh"

cat > "$work/playwright.json" << 'EOF'
{"suites":[{"title":"builder.spec.ts","file":"builder.spec.ts","specs":[
 {"title":"always","file":"tests/e2e/builder.spec.ts","line":10,"tests":[{"projectName":"chromium-desktop","results":[{"status":"failed","error":{"message":"Error: expect(locator).toBeVisible() failed\nmore"}}]}]},
 {"title":"keeps its picture while picks land","file":"tests/e2e/builder.spec.ts","line":20,"tests":[{"projectName":"firefox-phone","results":[{"status":"timedOut","errors":[{"message":"\u001b[31mTest timeout of 60000ms exceeded.\u001b[39m"}]}]}]},
 {"title":"once","file":"tests/e2e/cart.spec.ts","line":30,"tests":[{"projectName":"webkit-tablet","results":[{"status":"failed","error":{"message":"Error: page closed"}}]}]},
 {"title":"fine","file":"tests/e2e/cart.spec.ts","line":40,"tests":[{"projectName":"chromium-desktop","results":[{"status":"failed"},{"status":"passed"}]}]}
]}]}
EOF
cp "$work/playwright.json" "$work/playwright.before"
cat > "$work/junit.xml" << 'EOF'
<?xml version="1.0" encoding="UTF-8"?>
<testsuites><testsuite name="Integration">
<testcase name="test_always" class="CreativeBranding\SkateboardBuilder\Tests\Integration\CartTest" file="x"><failure type="x">Failed asserting that false is true.
at CartTest.php:12</failure></testcase>
<testcase name="test_alone" class="CreativeBranding\SkateboardBuilder\Tests\Integration\CartTest" file="x"><error type="y" message="Deadlock found"/></testcase>
<testcase name="test_sets with data set &quot;a &amp; b&quot;" class="CreativeBranding\SkateboardBuilder\Tests\Integration\CartTest" file="x"><failure type="x">Failed asserting that 2 is identical to 1.</failure></testcase>
<testcase name="test_sets with data set #1" class="CreativeBranding\SkateboardBuilder\Tests\Integration\CartTest" file="x"><failure type="x">Failed asserting that 3 is identical to 1.</failure></testcase>
<testcase name="test_gone" class="CreativeBranding\SkateboardBuilder\Tests\Integration\CartTest" file="x"><failure type="x">Failed asserting that null is true.</failure></testcase>
<testcase name="test_fine" class="CreativeBranding\SkateboardBuilder\Tests\Integration\CartTest" file="x"/>
</testsuite></testsuites>
EOF
echo '{"suites":[{"specs":[{"file":"a.spec.ts","line":1,"tests":[{"projectName":"chromium-desktop","results":[{"status":"passed"}]}]}]}]}' > "$work/clean.json"
# The open flaky issues, as `gh issue list --label flaky --json number,title,body` gives them: one names a spec's title,
# one a file and line, one a PHPUnit method, and one a line that only starts like the "always" test's.
cat > "$work/issues.json" << 'EOF'
[
 {"number":901,"title":"Flaky: the cart","body":"`tests/e2e/cart.spec.ts:30` failed once in CI."},
 {"number":902,"title":"Flaky: under load","body":"\"keeps its picture while picks land\" timed out beside other work."},
 {"number":903,"title":"Flaky: a deadlock","body":"CartTest::test_alone met a deadlock."},
 {"number":904,"title":"Flaky: builder.spec.ts:100","body":"Not the line 10 test."}
]
EOF

sort_run() { # report, output file; echoes the exit code
	set +e
	WORK="$work" CBUILD_SORT_RERUN="$work/rerun.sh" CBUILD_SORT_ISSUES="${3:-$work/issues.json}" bash "$here/sort-failures.sh" "$1" > "$2" 2>&1
	echo $?
	set -e
}
row() { grep -F "$2" "$1" | cut -f1-3 | tr '\t' ' '; }
issue() { grep -F "$2" "$1" | cut -f4; }

# shellcheck disable=SC2034 # read by check's eval.
code="$(sort_run "$work/playwright.json" "$work/pw.out")"
check "a test that fails every time is real" '[ "$(row "$work/pw.out" ":10@")" = "real FFFFF tests/e2e/builder.spec.ts:10@chromium-desktop" ]'
check "a test that passes five times alone is load" '[ "$(row "$work/pw.out" ":20@")" = "load PPPPP tests/e2e/builder.spec.ts:20@firefox-phone" ]'
check "a test that fails once in five is real" '[ "$(row "$work/pw.out" ":30@")" = "real PPFPP tests/e2e/cart.spec.ts:30@webkit-tablet" ]'
check "a test whose last result passed is not listed" '! grep -q ":40@" "$work/pw.out"'
check "each row keeps the first line of its failure" 'grep -q "Test timeout of 60000ms exceeded." "$work/pw.out" && ! grep -q "more" "$work/pw.out"'
check "a report with a failure exits non-zero, load or not" '[ "$code" = 1 ]'
check "the report is left as it was" 'cmp -s "$work/playwright.json" "$work/playwright.before"'
check "a row names the flaky issue that holds its file and line" '[ "$(issue "$work/pw.out" ":30@")" = "#901" ]'
check "a row names the flaky issue that holds its spec's title" '[ "$(issue "$work/pw.out" ":20@")" = "#902" ]'
check "a line that only starts like the test's is not it, and no issue says there is none" '[ "$(issue "$work/pw.out" ":10@")" = "none: open one labelled flaky" ]'
check "the header names the issue's column" '[[ "$(head -1 "$work/pw.out")" == *"Flaky issue"* ]]'

rm -f "$work/once-count"
# shellcheck disable=SC2034 # read by check's eval.
code="$(sort_run "$work/junit.xml" "$work/junit.out")"
check "JUnit: a failure every time is real" '[ "$(row "$work/junit.out" "test_always")" = "real FFFFF CartTest::test_always" ]'
check "JUnit: an error that passes alone is load" '[ "$(row "$work/junit.out" "test_alone")" = "load PPPPP CartTest::test_alone" ]'
check "JUnit: the failure's first line and the error's message" 'grep -q "Failed asserting that false is true." "$work/junit.out" && grep -q "Deadlock found" "$work/junit.out"'
check "JUnit: a data provider's case is run again by its class and method, once for the method (ALL-N-4)" '[ "$(row "$work/junit.out" "test_sets")" = "real FFFFF CartTest::test_sets" ]'
check "JUnit: its row keeps the data set's name, entities read" 'grep -qF "with data set \"a & b\": Failed asserting that 2 is identical to 1." "$work/junit.out"'
check "JUnit: a rerun that ran no test is a failure, never a pass (ALL-N-4)" '[ "$(row "$work/junit.out" "test_gone")" = "real FFFFF CartTest::test_gone" ]'
check "JUnit: a passing case is not listed" '! grep -q test_fine "$work/junit.out"'
check "JUnit: exits non-zero" '[ "$code" = 1 ]'
check "JUnit: a row names the flaky issue that holds its method" '[ "$(issue "$work/junit.out" "test_alone")" = "#903" ]'

: > "$work/none.json"
rm -f "$work/once-count"
sort_run "$work/playwright.json" "$work/unasked.out" "$work/none.json" > /dev/null
check "where GitHub can't be asked, each row says so" '[ "$(issue "$work/unasked.out" ":30@")" = "unknown: GitHub not asked" ]'

# shellcheck disable=SC2034 # read by check's eval.
code="$(sort_run "$work/clean.json" "$work/clean.out")"
check "a clean report says so and exits zero" '[ "$code" = 0 ] && grep -q "holds no failure" "$work/clean.out"'

[ "$fail" -eq 0 ] && echo "sort-failures.sh: every case holds." || exit 1
