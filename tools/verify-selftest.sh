#!/usr/bin/env bash
# tools/verify.sh's own rules (D-567), without running a gate:
# - the browser step before a commit is the whole run for a change to a builder module the browser map doesn't map to
#   its specs, a template, a stylesheet, the browser tests' support or Playwright's config, and the focused tests for
#   anything else (W5-cov);
# - a second run on one lane's sites refuses while the first still runs, and leaves the first's lock alone;
# - focused.sh --browser-only exits 3 for a change it can't map, so verify.sh runs the whole browser step;
# - run as the handback's fallback (CBUILD_DIFF_BASE), the browser step picks against that base, by hand against HEAD,
#   and a picker that sees nothing where git sees a change runs the whole step (D-3753);
# - --split refuses a tree with changes, and a partner checkout with changes of its own, before any gate (D-570);
# - every quick check runs, side by side, before any long step, and all their failures are reported at once (D-3870).
set -euo pipefail
# A hook's git variables would point its worktree commands at the index of the commit being made (D-1048, D-1553).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
# A handback's fallback /verify runs this self-test with its base and its browser setting set; the runs below would
# read them as their own (D-3766, D-3777).
unset CBUILD_DIFF_BASE CBUILD_VERIFY_BROWSER
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
# Docker answering with no containers: lane.sh's check of its ports (D-2600) would otherwise read the real lanes'
# sites, which this test has nothing to do with.
export CBUILD_DOCKER=true
# And no OrbStack machine, whose containers lane.sh also reads (D-4003).
export CBUILD_LANE_ORB=false

# A browser map of its own, so the cases hold whatever the measured map says (W5-cov): the 3D view and AR map to their
# specs, as nav.ts does to one test by its title; view.ts is a shared root, run whole; bar.ts is in neither list.
export CBUILD_BROWSER_MAP="$work/browser-map.json"
printf '%s\n' '{
	"whole": [ "assets/src/builder/view.ts" ],
	"modules": {
		"assets/src/builder/ar-view.ts": { "tests/e2e/ar-button.spec.ts": "whole" },
		"assets/src/builder/nav.ts": { "tests/e2e/builder-entry.spec.ts": [ "Steps > picks a deck" ] },
		"assets/src/builder/qr-dialog.ts": { "tests/e2e/ar-button.spec.ts": "whole" },
		"assets/src/builder/three-view.ts": { "tests/e2e/3d-drawing.spec.ts": "whole" },
		"assets/src/builder/three/ar/webxr.ts": { "tests/e2e/ar-button.spec.ts": "whole" },
		"assets/src/builder/three/stage.ts": { "tests/e2e/3d-drawing.spec.ts": "whole" }
	}
}' > "$CBUILD_BROWSER_MAP"

for file in assets/src/builder/view.ts assets/src/builder/bar.ts assets/src/builder/fresh.ts assets/src/builder/style.scss tests/e2e/support/lock.ts playwright.config.ts assets/src/admin/form.css; do
	check "a change to $file runs the browser step whole" '[ "$(bash tools/verify.sh --browser src/Plugin.php "$file")" = full ]'
done
# D-3746: a piece partial of the builder's styles whose blocks specs name leaves its pick to focused.sh, which runs those
# specs on every engine; a shared partial and a partial the map doesn't know run the whole step.
for file in assets/src/builder/style/_bar.scss assets/src/builder/style/_cards.scss assets/src/builder/style/_three.scss; do
	check "a change to $file alone runs the focused tests" '[ "$(bash tools/verify.sh --browser "$file")" = focused ]'
done
for file in assets/src/builder/style/_tokens.scss assets/src/builder/style/_page.scss assets/src/builder/style/_unmapped.scss; do
	check "a change to $file runs the browser step whole" '[ "$(bash tools/verify.sh --browser "$file")" = full ]'
done
check "a stylesheet beside a mapped partial runs the browser step whole" '[ "$(bash tools/verify.sh --browser assets/src/builder/style/_bar.scss assets/src/builder/style/_tokens.scss)" = full ]'
# A template leaves its pick to focused.sh, which maps it to the specs of the classes that render it, or runs the whole
# step where nothing places it (D-3733).
for file in templates/builder/card.php templates/admin/check.php templates/emails/graphic.php; do
	check "a change to $file alone runs the focused tests" '[ "$(bash tools/verify.sh --browser "$file")" = focused ]'
done
# The builder's modules the map maps run the focused tests, D-1199's 3D view and AR among them; beside a module it
# doesn't map, the whole step.
for file in assets/src/builder/three/stage.ts assets/src/builder/three/ar/webxr.ts assets/src/builder/ar-view.ts assets/src/builder/three-view.ts assets/src/builder/qr-dialog.ts assets/src/builder/nav.ts; do
	check "a change to $file alone runs the focused tests" '[ "$(bash tools/verify.sh --browser "$file")" = focused ]'
done
# D-2189: /verify holds a lane's translations to the code's strings, with no committed POT or compiled file read, where
# the strict check would fail on a lane's .po-only commit; CI and land-i18n keep the strict one.
check "verify runs the i18n check of the sources, not the strict one" 'grep -qx "step composer i18n:check-sources" tools/verify.sh && ! grep -qx "step composer i18n:check" tools/verify.sh'
i18n_pot="$work/i18n.pot"; i18n_po="$work/creative-skateboard-builder-fr_CA.po"
printf 'msgid ""\nmsgstr ""\n"Content-Type: text/plain; charset=UTF-8\\n"\n\nmsgid "Pick a deck"\nmsgstr ""\n' > "$i18n_pot"
printf 'msgid ""\nmsgstr ""\n"Language: fr_CA\\n"\n"Plural-Forms: nplurals=2; plural=(n > 1);\\n"\n"Content-Type: text/plain; charset=UTF-8\\n"\n\nmsgid "Pick a deck"\nmsgstr "Choisissez une planche"\n' > "$i18n_po"
check "the sources check passes a whole translation with no compiled file beside it" 'CBUILD_I18N_SOURCES=1 php tools/i18n-check.php "$i18n_pot" "$i18n_pot" "$i18n_po" > /dev/null'
check "and the strict check refuses the same tree, for its missing compiled file" '! php tools/i18n-check.php "$i18n_pot" "$i18n_pot" "$i18n_po" > /dev/null 2>&1'
printf '\nmsgid "Pick your trucks"\nmsgstr ""\n' >> "$i18n_pot"
check "the sources check fails a string the code has and the translation lacks" '! CBUILD_I18N_SOURCES=1 php tools/i18n-check.php "$i18n_pot" "$i18n_pot" "$i18n_po" > /dev/null 2>&1'
# The 1.9.0 audit's ALL-H2-6 (D-2328): a string only the scripts use is held to the script JSON its script reads, as
# the .l10n.php is held for the rest.
js_dir="$work/js-i18n"; mkdir -p "$js_dir"
js_pot="$js_dir/i18n.pot"; js_po="$js_dir/creative-skateboard-builder-fr_CA.po"
printf 'msgid ""\nmsgstr ""\n"Content-Type: text/plain; charset=UTF-8\\n"\n\nmsgid "Pick a deck"\nmsgstr ""\n\n#: build/x/index.js:1\nmsgid "Spin"\nmsgstr ""\n' > "$js_pot"
printf 'msgid ""\nmsgstr ""\n"Language: fr_CA\\n"\n"Plural-Forms: nplurals=2; plural=(n > 1);\\n"\n"Content-Type: text/plain; charset=UTF-8\\n"\n\nmsgid "Pick a deck"\nmsgstr "Choisissez une planche"\n\n#: build/x/index.js:1\nmsgid "Spin"\nmsgstr "Tourner"\n' > "$js_po"
printf '<?php\nreturn array( "messages" => array( "Pick a deck" => "Choisissez une planche" ) );\n' > "$js_dir/creative-skateboard-builder-fr_CA.l10n.php"
js_json="$js_dir/creative-skateboard-builder-fr_CA-$(printf '%s' build/x/index.js | md5 -q 2> /dev/null || printf '%s' build/x/index.js | md5sum | cut -d' ' -f1).json"
printf '{"source":"build/x/index.js","locale_data":{"messages":{"":{"domain":"messages"},"Spin":["Faire tourner"]}}}' > "$js_json"
check "the strict check refuses a script's string its JSON translates otherwise (ALL-H2-6)" '! php tools/i18n-check.php "$js_pot" "$js_pot" "$js_po" > "$work/js-i18n.out" 2>&1 && grep -q "\"Spin\" is not compiled" "$work/js-i18n.out"'
rm "$js_json"
check "or that no JSON holds (ALL-H2-6)" '! php tools/i18n-check.php "$js_pot" "$js_pot" "$js_po" > "$work/js-i18n.out" 2>&1 && grep -q "\"Spin\" is not compiled" "$work/js-i18n.out"'
printf '{"source":"build/x/index.js","locale_data":{"messages":{"":{"domain":"messages"},"Spin":["Tourner"]}}}' > "$js_json"
check "and passes it compiled as the translation says (ALL-H2-6)" 'php tools/i18n-check.php "$js_pot" "$js_pot" "$js_po" > "$work/js-i18n.out" 2>&1 || { cat "$work/js-i18n.out"; false; }'
check "two mapped modules run the focused tests" '[ "$(bash tools/verify.sh --browser assets/src/builder/three/stage.ts assets/src/builder/nav.ts)" = focused ]'
check "a mapped module with one the map doesn't map runs the browser step whole" '[ "$(bash tools/verify.sh --browser assets/src/builder/three/stage.ts assets/src/builder/bar.ts)" = full ]'
check "with no map, every builder module runs the browser step whole" '[ "$(CBUILD_BROWSER_MAP="$work/none.json" bash tools/verify.sh --browser assets/src/builder/nav.ts)" = full ]'
for file in src/Admin/Form/Field.php tests/e2e/builder-entry.spec.ts assets/src/admin/build-tab.ts docs/SPEC.md; do
	check "a change to $file alone runs the focused tests" '[ "$(bash tools/verify.sh --browser "$file")" = focused ]'
done

sleep 30 &
holder=$!
servers=()
# shellcheck disable=SC2317,SC2329 # called by the trap.
cleanup() {
	local pid
	for pid in "$holder" ${servers[@]+"${servers[@]}"}; do
		kill "$pid" 2> /dev/null || true
		wait "$pid" 2> /dev/null || true
	done
	rm -rf "$work"
}
trap cleanup EXIT
# The stand-in sites' ports, chosen free for this run: two ports a pair, each pair's second the integration site's. A
# self-test in another tree, run beside this one, serves its own pair, so fixed ports let its site answer where this
# run's must be down (#235, D-1959).
free_pairs() { # <how many>
	python3 - "$1" <<'PY'
import random, socket, sys
taken = set()
while len(taken) < 2 * int(sys.argv[1]):
	port = random.randrange(20000, 60000, 2)
	if port in taken:
		continue
	free = True
	for one in (port, port + 1):
		with socket.socket() as probe:
			try:
				probe.bind(("127.0.0.1", one))
			except OSError:
				free = False
	if free:
		taken.update((port, port + 1))
		print(port)
PY
}
read -r up_port down_port half_port side_port <<< "$(free_pairs 4 | tr '\n' ' ')"
mkdir "$work/cbuild-verify-9990.lock"
echo "$holder" > "$work/cbuild-verify-9990.lock/pid"
set +e
TMPDIR="$work" CBUILD_LOCK_DIR="$work" CBUILD_PORT=9990 bash tools/verify.sh > "$work/second.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "a second run on the same lane refuses" '[ "$code" = 1 ] && grep -q "already running on the sites at :9990 (process $holder)" "$work/second.log"'
check "and leaves the first run's lock" '[ "$(cat "$work/cbuild-verify-9990.lock/pid")" = "$holder" ]'
check "and runs no gate" '! grep -q "^== " "$work/second.log"'

# A tree with a change to composer.json, which focused.sh can't map, and this checkout's focused.sh.
tree="$work/tree"
git worktree add -q --detach "$tree" HEAD
cp tools/focused.sh tools/browser-map.sh "$tree/tools/"
echo ' ' >> "$tree/composer.json"
set +e
( cd "$tree" && bash tools/focused.sh --dry-run --browser-only > "$work/focused.log" 2>&1 )
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
git worktree remove --force "$tree"
check "focused.sh --browser-only exits 3 for a change it can't map" '[ "$code" = 3 ]'

# Two worktrees at a commit holding this checkout's verify.sh, so each starts clean. The commit may be empty: on a
# clean checkout, as in CI, the worktree already holds it.
a="$work/a"
b="$work/b"
git worktree add -q --detach "$a" HEAD
cp tools/verify.sh tools/browser-map.sh tools/lock.sh tools/lane.sh "$a/tools/"
git -C "$a" add tools/verify.sh tools/browser-map.sh tools/lock.sh tools/lane.sh
git -C "$a" -c user.name=selftest -c user.email=selftest@example.com commit -q -a --allow-empty -m "selftest: this checkout's verify.sh" --no-verify
git worktree add -q --detach "$b" "$(git -C "$a" rev-parse HEAD)"
echo ' ' >> "$b/README.md"
set +e
( cd "$a" && TMPDIR="$work" CBUILD_LOCK_DIR="$work" CBUILD_PORT="$side_port" bash tools/verify.sh --full --split 2 "$b" ) > "$work/split-b.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
split_b=$?
echo ' ' >> "$a/README.md"
( cd "$a" && TMPDIR="$work" CBUILD_LOCK_DIR="$work" CBUILD_PORT="$side_port" bash tools/verify.sh --full --split 2 "$b" ) > "$work/split-a.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
split_a=$?
( cd "$a" && bash tools/verify.sh --full --split 2 ) > /dev/null 2>&1
# shellcheck disable=SC2034 # read by check's eval.
split_usage=$?
set -e
git worktree remove --force "$a"
git worktree remove --force "$b"
check "--split refuses a partner checkout with changes of its own" '[ "$split_b" = 1 ] && grep -q "has changes of its own" "$work/split-b.log" && ! grep -q "^== " "$work/split-b.log"'
check "--split refuses a tree with changes" '[ "$split_a" = 1 ] && grep -q "needs a clean tree" "$work/split-a.log"'
check "--split without its lane and checkout is a usage error" '[ "$split_usage" = 2 ]'

# A tree whose gates are stand-ins: each Composer and npm script passes at once, noting its name in CBUILD_STUB_LOG, but
# those named, which print a reason and fail (by printf, so Composer's own line, which quotes the script, never holds the reason's words). Its lock files are its last run's, so nothing is installed, and no site answers on its ports.
stub_tree() { # <dir> <failing script…>
	local dir="$1" fails json
	shift
	fails="$(printf '%s\n' "$@" | jq -R . | jq -sc 'map(select(. != ""))')"
	git worktree add -q --detach "$dir" HEAD
	cp tools/verify.sh tools/browser-map.sh tools/ports.sh tools/lock.sh tools/lane.sh tools/deps-digest.sh tools/run-history.mjs "$dir/tools/"
	for json in composer.json package.json; do
		jq --argjson fails "$fails" '.scripts |= with_entries(.value = (if (.key | IN($fails[])) then "printf \u0027the %s: %s found a fault\\n\u0027 reason \(.key) >&2; exit 1" else "printf \u0027%s\\n\u0027 \(.key) >> \"${CBUILD_STUB_LOG:-/dev/null}\"; printf \u0027%s\\n\u0027 \"${COMPOSER_PROCESS_TIMEOUT-unset}\" >> \"${CBUILD_STUB_TIMEOUT_LOG:-/dev/null}\"" end))' \
			"$dir/$json" > "$dir/$json.new"
		mv "$dir/$json.new" "$dir/$json"
	done
	mkdir -p "$dir/tmp"
	# shellcheck source=tools/deps-digest.sh
	( cd "$dir" && source tools/deps-digest.sh && deps_digest > tmp/verify-locks )
}
stub_run() { # <dir> <log> <verify.sh's arguments…>; echoes the exit code
	local dir="$1" log="$2"
	shift 2
	set +e
	( cd "$dir" && TMPDIR="$work" CBUILD_LOCK_DIR="$work" CBUILD_PORT="${stub_port:-$up_port}" CBUILD_TESTS_PORT="$(( ${stub_port:-$up_port} + 1 ))" bash tools/verify.sh "$@" ) > "$log" 2>&1
	echo $?
	set -e
}
# F1 (D-1520): a failing gate shows its reason, not Composer's "returned with error code 1" alone.
stub_tree "$work/c" lint
# shellcheck disable=SC2034 # read by check's eval.
reason="$(stub_run "$work/c" "$work/reason.log")"
# shellcheck disable=SC2034 # read by check's eval.
history_line="$(tail -n 1 "$work/c/tmp/verify/history.jsonl" 2> /dev/null || true)"
git worktree remove --force "$work/c"
check "a failing gate prints its own reason (F1)" '[ "$reason" = 1 ] && grep -q "the reason: lint found a fault" "$work/reason.log" && grep -q "^FAILED: composer" "$work/reason.log"'
check "the failed run leaves its line in tmp/verify/history.jsonl, the failed step in it (D-3779)" '[ "$(jq -r "[.tool, .exit, any(.steps[]; .name == \"composer lint\" and .status == \"FAILED\")] | map(tostring) | join(\" \")" <<< "$history_line")" = "verify 1 true" ]'

# D-3695: Composer's 30 minutes are a default for a bare `composer`, not a limit on a loaded machine's coverage run, so
# the run lifts it for every step it starts, as CI's runs do (COMPOSER_PROCESS_TIMEOUT=0).
stub_tree "$work/t"
# shellcheck disable=SC2034 # read by check's eval.
timeout_code="$(CBUILD_STUB_TIMEOUT_LOG="$work/timeouts.log" stub_run "$work/t" "$work/timeouts-run.log")"
git worktree remove --force "$work/t"
check "every Composer step runs with Composer's process limit lifted (D-3695)" '[ -s "$work/timeouts.log" ] && ! grep -qvx 0 "$work/timeouts.log"'

# A site that answers on the stand-in tree's ports: Python's file server, the gates' and Composer's scripts being
# stand-ins, so the run reaches its browser step.
serve() { # <port>
	python3 -m http.server "$1" --bind 127.0.0.1 > /dev/null 2>&1 &
	servers+=("$!")
	for _ in $(seq 50); do curl -sf "http://localhost:$1/" > /dev/null && return 0; sleep 0.1; done
	return 1
}
# F5 (D-1521): a gate's failure keeps no traces; an earlier browser run's are not this run's.
stub_tree "$work/d" lint
mkdir -p "$work/d/test-results/old" && echo old > "$work/d/test-results/old/trace.zip"
# shellcheck disable=SC2034 # read by check's eval.
gate="$(stub_run "$work/d" "$work/gate.log")"
# shellcheck disable=SC2034 # read by check's eval.
kept_gate="$(find "$work/d/tmp" -path '*kept-results*' -name trace.zip | wc -l | tr -d ' ')"
git worktree remove --force "$work/d"
check "a gate's failure keeps no browser traces (F5)" '[ "$gate" = 1 ] && [ "$kept_gate" = 0 ] && ! grep -q "Traces kept" "$work/gate.log"'
# F4 (D-1521): a failing focused browser step keeps its traces, as the whole step does.
stub_tree "$work/e"
printf '%s\n' '#!/usr/bin/env bash' 'mkdir -p test-results/new && echo new > test-results/new/trace.zip' 'echo "1 failed"' 'exit 1' > "$work/e/tools/focused.sh"
serve "$up_port"
serve "$(( up_port + 1 ))"
# shellcheck disable=SC2034 # read by check's eval.
focused="$(stub_run "$work/e" "$work/focused-fail.log")"
# shellcheck disable=SC2034 # read by check's eval.
kept_focused="$(find "$work/e/tmp" -path '*kept-results*' -name trace.zip | wc -l | tr -d ' ')"
git worktree remove --force "$work/e"
check "a failing focused browser step keeps its traces (F4)" '[ "$focused" = 1 ] && [ "$kept_focused" = 1 ] && grep -q "Traces kept" "$work/focused-fail.log"'

# D-3753: run as the handback's fallback, a landing's or a lane's, the change is committed: the browser step picks
# against the handback's base (CBUILD_DIFF_BASE), not HEAD, where it saw nothing and ran no test (19 Dec, the import's
# label). This checkout's focused.sh, dry, picks for a committed change to a template; npx is a stand-in that logs.
# The tree sits in a folder beside this checkout's node_modules, which its tools find there and git never sees.
mkdir -p "$work/nm"
ln -s "$root/node_modules" "$work/nm/node_modules"
stub_tree "$work/nm/k"
cp tools/focused.sh "$work/nm/k/tools/focused-real.sh"
printf '%s\n' '#!/usr/bin/env bash' 'exec bash tools/focused-real.sh --dry-run "$@"' > "$work/nm/k/tools/focused.sh"
mkdir -p "$work/bin"
printf '%s\n' '#!/usr/bin/env bash' 'echo "npx $*" >> "$CBUILD_NPX_LOG"' > "$work/bin/npx"
chmod +x "$work/bin/npx"
export CBUILD_NPX_LOG="$work/npx.log"
git -C "$work/nm/k" add -A
git -C "$work/nm/k" -c user.name=selftest -c user.email=selftest@example.com commit -q -m "selftest: stand-in gates" --no-verify
landing_base="$(git -C "$work/nm/k" rev-parse HEAD)"
echo '<!-- a change -->' >> "$work/nm/k/templates/admin/import.php"
git -C "$work/nm/k" -c user.name=selftest -c user.email=selftest@example.com commit -q -a -m "selftest: a template" --no-verify
: > "$CBUILD_NPX_LOG"
# shellcheck disable=SC2034 # read by check's eval.
landing_code="$(CBUILD_DIFF_BASE="$landing_base" PATH="$work/bin:$PATH" stub_run "$work/nm/k" "$work/landing.log")"
check "as the handback's fallback, a committed template's browser tests are picked against its base (D-3753)" '[ "$landing_code" = 0 ] && grep -q "^Focused tests for the changes since $landing_base " "$work/landing.log" && grep -q "^+ npx playwright test .*tests/e2e/import.spec.ts" "$work/landing.log" && ! grep -q "^Nothing changed" "$work/landing.log"'
# shellcheck disable=SC2034 # read by check's eval.
hand_code="$(PATH="$work/bin:$PATH" stub_run "$work/nm/k" "$work/by-hand.log")"
check "by hand on a clean tree, the browser step still reads the change since HEAD, and finds none (D-3753)" '[ "$hand_code" = 0 ] && grep -q "^Focused tests for the changes since HEAD " "$work/by-hand.log" && grep -q "^Nothing changed since HEAD" "$work/by-hand.log"'
echo '<!-- another -->' >> "$work/nm/k/templates/admin/import.php"
# shellcheck disable=SC2034 # read by check's eval.
hand_code="$(PATH="$work/bin:$PATH" stub_run "$work/nm/k" "$work/by-hand-edit.log")"
check "and by hand with the template edited, picks its tests against HEAD (D-3753)" '[ "$hand_code" = 0 ] && grep -q "^Focused tests for the changes since HEAD " "$work/by-hand-edit.log" && grep -q "^+ npx playwright test .*tests/e2e/import.spec.ts" "$work/by-hand-edit.log"'
git -C "$work/nm/k" checkout -q -- templates/admin/import.php
# A picker that says nothing changed where git sees a change against the same base: the whole step runs, never none.
printf '%s\n' '#!/usr/bin/env bash' 'echo "Nothing changed since ${2:-HEAD}."' > "$work/nm/k/tools/focused.sh"
: > "$CBUILD_NPX_LOG"
# shellcheck disable=SC2034 # read by check's eval.
blind_code="$(CBUILD_DIFF_BASE="$landing_base" PATH="$work/bin:$PATH" stub_run "$work/nm/k" "$work/blind.log")"
# D-3777: the handback that hands its browser step to CI's full set runs /verify with CBUILD_VERIFY_BROWSER=ci: every
# step but the browsers, and a line naming where they went.
: > "$work/ci-npx.log"
# shellcheck disable=SC2034 # read by check's eval.
ci_code="$(CBUILD_NPX_LOG="$work/ci-npx.log" CBUILD_VERIFY_BROWSER=ci CBUILD_DIFF_BASE="$landing_base" PATH="$work/bin:$PATH" stub_run "$work/nm/k" "$work/ci-browser.log")"
git worktree remove --force "$work/nm/k"
check "a picker that sees nothing where git sees a change runs the whole browser step (D-3753)" '[ "$blind_code" = 0 ] && grep -qx "npx playwright test --project=chromium-desktop --project=chromium-phone --workers=1 --reporter=line" "$CBUILD_NPX_LOG" && ! grep -q "^VERIFIED (focused" "$work/blind.log"'
check "with CBUILD_VERIFY_BROWSER=ci the browser step runs nothing, and says it is CI's full set's (D-3777)" '[ "$ci_code" = 0 ] && [ ! -s "$work/ci-npx.log" ] && grep -q "^VERIFIED, the browser step left to CI.s full set" "$work/ci-browser.log" && grep -q "plugin-check" "$work/ci-browser.log"'
unset CBUILD_NPX_LOG

# ALL-N-9 (D-2865): --split moves the partner checkout to this commit inside the partner's lane, never before its lock
# is taken. Lane 2 is held here by another command; the run, whose own sites are down, fails and stops its other half,
# which is still waiting for the lane: the partner checkout stands where it stood, under whatever runs in it.
stub_tree "$work/g"
# Every copied tool is committed, new ones too: a tool this checkout adds and has not committed yet (a merge's, as
# deps-digest.sh was lane I's) is no file of HEAD's, so `commit -a` left it untracked, and the run refused a tree with
# changes before its split (D-3370).
git -C "$work/g" add -A
git -C "$work/g" -c user.name=selftest -c user.email=selftest@example.com commit -q -a -m "selftest: stand-in gates" --no-verify
git worktree add -q --detach "$work/h" HEAD
# shellcheck disable=SC2034 # read by check's eval.
partner_was="$(git -C "$work/h" rev-parse HEAD)"
sleep 60 &
lane_holder=$!
servers+=("$lane_holder")
mkdir "$work/cbuild-lane-2.lock"
echo "$lane_holder" > "$work/cbuild-lane-2.lock/pid"
# shellcheck disable=SC2034 # read by check's eval.
split_held="$(stub_port="$down_port" stub_run "$work/g" "$work/split-held.log" --full --split 2 "$work/h")"
# shellcheck disable=SC2034 # read by check's eval.
partner_is="$(git -C "$work/h" rev-parse HEAD)"
kill "$lane_holder" 2> /dev/null || true
wait "$lane_holder" 2> /dev/null || true
rm -rf "$work/cbuild-lane-2.lock"
git worktree remove --force "$work/g"
git worktree remove --force "$work/h"
check "--split leaves the partner checkout where it stands while its lane is held (ALL-N-9)" '[ "$split_held" = 1 ] && grep -q "chromium-phone runs in" "$work/split-held.log" && [ "$partner_is" = "$partner_was" ]'

# B1 (D-1522): --full fails with a site down, naming it; before a commit one site down fails, and both down skip the
# site's steps, saying so. On ports no site answers on.
stub_tree "$work/f"
export CBUILD_STUB_LOG="$work/stub.log"
# shellcheck disable=SC2034 # read by check's eval.
full_down="$(stub_port="$down_port" stub_run "$work/f" "$work/full-down.log" --full)"
check "--full with the sites down fails, naming them (B1)" '[ "$full_down" = 1 ] && grep -q "^FAILED: --full runs on the lane.s two sites, and the browser site on :$down_port and the integration site on :$(( down_port + 1 )) is down" "$work/full-down.log"'
# shellcheck disable=SC2034 # read by check's eval.
both_down="$(stub_port="$down_port" stub_run "$work/f" "$work/both-down.log")"
check "before a commit, both sites down skip their steps, saying so" '[ "$both_down" = 0 ] && grep -q "^VERIFIED, but wp-env is down on :$down_port and :$(( down_port + 1 ))" "$work/both-down.log"'
serve "$down_port"
# shellcheck disable=SC2034 # read by check's eval.
one_down="$(stub_port="$down_port" stub_run "$work/f" "$work/one-down.log")"
check "before a commit, one site down fails, naming it" '[ "$one_down" = 1 ] && grep -q "^FAILED: the integration site on :$(( down_port + 1 )) is down" "$work/one-down.log"'
# B5 (D-1522): the half cleans and starts its sites before its browsers. Its sites never answer here, so it stops
# there, naming them.
: > "$CBUILD_STUB_LOG"
# shellcheck disable=SC2034 # read by check's eval.
half="$(stub_port="$half_port" stub_run "$work/f" "$work/half.log" --half chromium-phone)"
git worktree remove --force "$work/f"
check "--half builds, cleans and starts its sites, then checks them (B5)" '[ "$half" = 1 ] && [ "$(tr "\n" " " < "$CBUILD_STUB_LOG")" = "build env:clean env:start " ] && grep -q "^FAILED: the browser site on :$half_port and the integration site on :$(( half_port + 1 )) is down after its start" "$work/half.log"'
unset CBUILD_STUB_LOG

# B6 (D-1525): a bare run on a lane's ports takes that lane's lock, so it refuses while another command holds the lane,
# naming it, and runs no gate. The lock is this run's TMPDIR's, and lint fails, so a run that went on would stop there.
stub_tree "$work/g" lint
sleep 30 &
servers+=("$!")
mkdir "$work/cbuild-lane-3.lock"
echo "$!" > "$work/cbuild-lane-3.lock/pid"
echo 'npm run upgrade' > "$work/cbuild-lane-3.lock/command"
# shellcheck disable=SC2034 # read by check's eval.
lane_held="$(unset CBUILD_LANES_HELD; stub_port=8902 stub_run "$work/g" "$work/lane-held.log")"
git worktree remove --force "$work/g"
rm -rf "$work/cbuild-lane-3.lock"
check "a bare run on a held lane refuses, naming the holder, and runs no gate (B6)" '[ "$lane_held" = 75 ] && grep -q "lane 3 is held by process .*npm run upgrade" "$work/lane-held.log" && ! grep -q "^== " "$work/lane-held.log"'

# S5 (D-1536): the PHP group and the JavaScript group of static steps run side by side. The lint waits for the types'
# step to begin, which one after the other never comes; and a failure in the JavaScript group fails the run with its
# own reason.
stub_tree "$work/s5"
jq '.scripts.lint = "for i in $(seq 1 100); do [ -f tmp/js-started ] && exit 0; sleep 0.1; done; echo the lint ran alone >&2; exit 1"' "$work/s5/composer.json" > "$work/s5/c.json" && mv "$work/s5/c.json" "$work/s5/composer.json"
jq '.scripts.types = "touch tmp/js-started"' "$work/s5/package.json" > "$work/s5/p.json" && mv "$work/s5/p.json" "$work/s5/package.json"
# shellcheck disable=SC2034 # read by check's eval.
side="$(stub_port="$side_port" stub_run "$work/s5" "$work/side.log")"
check "the static steps' two groups run side by side (S5)" '[ "$side" = 0 ] && grep -q "^VERIFIED, but wp-env is down" "$work/side.log"'
jq '.scripts.check = "printf \"the js: check found a fault\\n\" >&2; exit 1"' "$work/s5/package.json" > "$work/s5/p.json" && mv "$work/s5/p.json" "$work/s5/package.json"
# shellcheck disable=SC2034 # read by check's eval.
js_fail="$(stub_port="$side_port" stub_run "$work/s5" "$work/js-fail.log")"
check "and a failure in the JavaScript group fails the run with its own reason (S5)" '[ "$js_fail" = 1 ] && grep -q "the js: check found a fault" "$work/js-fail.log" && grep -q "^FAILED: npm run check" "$work/js-fail.log" && ! grep -q "^VERIFIED" "$work/js-fail.log"'
git worktree remove --force "$work/s5"

# D-3870: every quick check runs before any long step, side by side, and a red one stops none of the others: the run
# prints each failure's reason, then stops before the unit coverage, the build and the sites. Two red at once are both
# reported, two in the same group among them, with their steps red in the history line, and nothing long runs.
export CBUILD_STUB_LOG="$work/quick.log"
stub_tree "$work/q" arch api:check check
# shellcheck disable=SC2034 # read by check's eval.
quick_red="$(stub_port="$side_port" stub_run "$work/q" "$work/quick-red.log")"
# shellcheck disable=SC2034 # read by check's eval.
quick_history="$(tail -n 1 "$work/q/tmp/verify/history.jsonl" 2> /dev/null || true)"
git worktree remove --force "$work/q"
check "quick checks red at once are all reported, each with its reason (D-3870)" '[ "$quick_red" = 1 ] && grep -q "the reason: arch found a fault" "$work/quick-red.log" && grep -q "the reason: api:check found a fault" "$work/quick-red.log" && grep -q "^FAILED: composer api:check" "$work/quick-red.log" && grep -q "the reason: check found a fault" "$work/quick-red.log" && grep -q "^FAILED: composer arch" "$work/quick-red.log" && grep -q "^FAILED: npm run check" "$work/quick-red.log"'
check "and the other quick checks still ran (D-3870)" '( for s in lint analyse gates types; do grep -qx "$s" "$CBUILD_STUB_LOG" || exit 1; done )'
check "and no long step ran (D-3870)" '! grep -qxE "test:coverage|build|budget" "$CBUILD_STUB_LOG" && ! grep -q "^VERIFIED" "$work/quick-red.log"'
check "and the history line holds the red steps (D-3870)" '[ "$(jq -r "[.steps[] | select(.status == \"FAILED\") | .name] | sort | join(\",\")" <<< "$quick_history")" = "composer api:check,composer arch,npm run check" ]'
# All green: the long steps follow, after every quick check.
: > "$CBUILD_STUB_LOG"
stub_tree "$work/q"
# shellcheck disable=SC2034 # read by check's eval.
quick_green="$(stub_port="$side_port" stub_run "$work/q" "$work/quick-green.log")"
git worktree remove --force "$work/q"
# shellcheck disable=SC2034 # read by check's eval.
first_long="$(grep -nx "test:coverage" "$CBUILD_STUB_LOG" | cut -d: -f1)"
check "all quick checks green go on to the long steps, after every quick one (D-3870)" '[ "$quick_green" = 0 ] && [ -n "$first_long" ] && grep -qx build "$CBUILD_STUB_LOG" && ( for s in lint analyse arch gates api:check types check; do n="$(grep -nx "$s" "$CBUILD_STUB_LOG" | cut -d: -f1)"; [ -n "$n" ] && [ "$n" -lt "$first_long" ] || exit 1; done )'
# npm run check's own parts each run, so two red inside it are both reported, not the first alone.
stub_tree "$work/q"
jq '.scripts.check = "npm run one && npm run two && npm run three"
	| .scripts.one = "printf \"the reason: one found a fault\\n\" >&2; exit 1"
	| .scripts.two = "printf \"the reason: two found a fault\\n\" >&2; exit 1"
	| .scripts.three = "echo three >> \"$CBUILD_STUB_LOG\""' "$work/q/package.json" > "$work/q/p.json" && mv "$work/q/p.json" "$work/q/package.json"
: > "$CBUILD_STUB_LOG"
# shellcheck disable=SC2034 # read by check's eval.
parts_red="$(stub_port="$side_port" stub_run "$work/q" "$work/parts-red.log")"
git worktree remove --force "$work/q"
check "npm run check's parts each run, and two red in it are both reported (D-3870)" '[ "$parts_red" = 1 ] && grep -q "^FAILED: npm run one" "$work/parts-red.log" && grep -q "^FAILED: npm run two" "$work/parts-red.log" && grep -qx three "$CBUILD_STUB_LOG"'
unset CBUILD_STUB_LOG

# B3 (D-1523): integration.sh installs its own toolchain again when tools/integration/composer.lock changed since its
# last install, and not otherwise. Stand-ins for Composer and npx note their calls; the toolchain looks installed.
toolchain="$work/toolchain"
mkdir -p "$toolchain/tools/integration/vendor/bin" "$toolchain/bin"
cp tools/integration.sh tools/integration-install.sh tools/ports.sh "$toolchain/tools/"
cp tools/integration/composer.lock "$toolchain/tools/integration/"
touch "$toolchain/tools/integration/vendor/bin/phpunit"
printf '#!/usr/bin/env bash\necho "composer $*" >> "%s"\n' "$work/toolchain.log" > "$toolchain/bin/composer"
printf '#!/usr/bin/env bash\nexit 0\n' > "$toolchain/bin/npx"
chmod +x "$toolchain/bin/composer" "$toolchain/bin/npx"
toolchain_run() { ( cd "$toolchain" && PATH="$toolchain/bin:$PATH" bash tools/integration.sh ) > /dev/null 2>&1; }
toolchain_run
toolchain_run
echo '{ "changed": true }' >> "$toolchain/tools/integration/composer.lock"
toolchain_run
check "integration.sh installs its toolchain once, then again when its lock changes (B3)" '[ "$(grep -c "install --working-dir=tools/integration" "$work/toolchain.log" 2> /dev/null)" = 2 ]'

# S1 (D-1524): coverage-all.sh reuses the unit report coverage.sh made of this very tree, and runs the unit suite again
# once the tree changes. A stand-in php notes each run of PHPUnit and writes its report; the integration half is a
# stand-in too.
cov="$work/cov"
git init -q "$cov"
mkdir -p "$cov/tools" "$cov/bin"
cp tools/coverage-all.sh tools/coverage-driver.sh "$cov/tools/"
printf '#!/usr/bin/env bash\nexit 0\n' > "$cov/tools/integration.sh"
cat > "$cov/bin/php" << 'STUB'
#!/usr/bin/env bash
case "$*" in
	-m) echo pcov ;;
	-r*) echo 8.5.0 ;;
	*vendor/bin/phpunit*) echo "phpunit" >> "$CBUILD_STUB_LOG"; echo '<coverage/>' > tmp/coverage.xml ;;
esac
exit 0
STUB
chmod +x "$cov/bin/php"
printf 'tmp/\n' > "$cov/.gitignore"
( cd "$cov" && git add -A && git -c user.name=selftest -c user.email=selftest@example.com commit -qm base )
cov_run() { ( cd "$cov" && PATH="$cov/bin:$PATH" CBUILD_STUB_LOG="$work/cov.log" bash tools/coverage-all.sh ) > /dev/null 2>&1; }
# What coverage.sh leaves: the report, and the tree's key.
( cd "$cov" && mkdir -p tmp && echo '<coverage/>' > tmp/coverage.xml && PATH="$cov/bin:$PATH" bash -c 'source tools/coverage-driver.sh; unit_key' > tmp/coverage.key ) || true
cov_run
# shellcheck disable=SC2034 # read by check's eval.
cov_same="$(grep -c phpunit "$work/cov.log" 2> /dev/null || true)"
echo changed > "$cov/changed.txt"
cov_run
check "coverage-all.sh reuses the unit report of the same tree, and runs the suite once the tree changes (S1)" '[ "${cov_same:-0}" = 0 ] && [ "$(grep -c phpunit "$work/cov.log")" = 1 ]'

# A PHPUnit a stopped client left in the lane's integration container (D-3689): ports.sh's stop_phpunit finds it with
# pgrep (the container has no pkill), stops it and says so; a container with none, or no site, prints nothing.
mkdir -p "$work/pu"
cat > "$work/pu/docker" << 'FAKE'
#!/usr/bin/env bash
dir="$(dirname "$0")"
case "$1" in
	ps)
		case "$*" in
			*publish=*) echo site1 ;;
			*service=cli*) echo cli1 ;;
		esac
		;;
	inspect) echo wp-env-fake ;;
	exec)
		shift 2
		if [ "$1" = pgrep ]; then cat "$dir/pids" 2> /dev/null || true; else echo "$*" >> "$dir/killed"; : > "$dir/pids"; fi
		;;
esac
FAKE
chmod +x "$work/pu/docker"
pu() { CBUILD_DOCKER="$work/pu/docker" CBUILD_TESTS_PORT=8901 bash -c 'source tools/ports.sh; stop_phpunit "left over"' 2>&1; }
printf '4242\n4243\n' > "$work/pu/pids"
# shellcheck disable=SC2034 # read by check's eval.
pu_out="$(pu)"
check "a PHPUnit running in the lane's container is stopped, naming its pids (D-3689)" 'grep -qF "Stopped PHPUnit (4242 4243) left over" <<< "$pu_out" && grep -qF "kill 4242 4243" "$work/pu/killed"'
rm -f "$work/pu/killed"
# shellcheck disable=SC2034 # read by check's eval.
pu_out="$(pu)"
check "a container with no PHPUnit prints nothing and stops nothing (D-3689)" '[ -z "$pu_out" ] && [ ! -e "$work/pu/killed" ]'
check "integration.sh stops a leftover before it starts PHPUnit and on a signal (D-3689)" '[ "$(grep -c "stop_phpunit" tools/integration.sh)" = 2 ]'

# D-3737: the local unit runs a person or agent waits on stop at the first defect, the ones that failed last time first;
# the coverage run, CI and the plain `composer test:unit` keep running everything.
# shellcheck disable=SC2034 # read by check's eval below
fast='--order-by=defects,random --stop-on-defect'
check "the pre-commit hook's unit call passes the defects flags (D-3737)" '[ "$(grep -cF -e "composer test:unit -- $fast" .githooks/pre-commit)" = 1 ]'
check "the coverage run, the plain test:unit script and CI's workflow pass neither (D-3737)" '! grep -qE -e "--stop-on-defect|--order-by" tools/coverage.sh tools/coverage-all.sh tools/coverage-driver.sh .github/workflows/ci.yml && grep -qF "\"test:unit\": \"phpunit -c phpunit.xml.dist --testsuite unit --exclude-group benchmark\"," composer.json'

# D-3739: composer check's unit step runs paratest, one process a core and stopping at the first defect (paratest runs
# each file in a worker, so --order-by=defects has no whole-run order to change and is left to the hook's small subset);
# the coverage run, Infection and CI's workflow stay on PHPUnit, since no source covers Xdebug path coverage under it.
check "composer check's unit step runs paratest, and the hook keeps PHPUnit (D-3739)" '[ "$(grep -cF -e "@test:unit:parallel --stop-on-defect" composer.json)" = 1 ] && grep -qE "\"test:unit:parallel\": \"paratest .*--processes=auto" composer.json && ! grep -q paratest .githooks/pre-commit'
check "the coverage scripts, Infection's config and CI's workflow do not use paratest (D-3739)" '! grep -rqi paratest tools/coverage.sh tools/coverage-all.sh tools/coverage-driver.sh .github/workflows/ci.yml infection.json5 infection-domain.json5'

exit "$fail"
