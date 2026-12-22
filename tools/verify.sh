#!/usr/bin/env bash
# /verify's steps (.claude/skills/verify/SKILL.md), in order, stopping at the first failure (D-567): first every quick
# check side by side, each reporting its own failure, then the long steps (D-3870).
#
#   bash tools/verify.sh [--full]                    before a commit; --full to reproduce a CI failure (D-1660)
#   bash tools/lane.sh 2 bash tools/verify.sh        a second checkout's sites (tools/lane.sh)
#   bash tools/verify.sh --browser <file…>           prints "full" or "focused" for those changed files, runs nothing
#   bash tools/verify.sh --full --split <lane> <checkout>
#                                                    --full, with chromium-phone run by another lane's checkout
#
# The browser step: before a commit, the browser tests that cover what changed since HEAD (tools/focused.sh
# --browser-only), or since CBUILD_DIFF_BASE where it is set: the handback sets it to its merge base when it runs this
# as its fallback, as a landing's or a lane's change is committed and HEAD holds it (D-3753); with --full,
# chromium-desktop and chromium-phone whole. The whole run is chosen before a commit too when a change is where
# picking tests is least sure: a builder module the browser map doesn't map to its specs (W5-cov), a template, a stylesheet, the browser tests' support files or Playwright's config, or anything focused.sh
# can't map, or a plan that would cost more than the whole step (D-1530). CI runs every project on every push, and a
# merge waits for it green, so nothing reaches main unchecked by the whole browser suite (D-1660).
#
# CBUILD_VERIFY_BROWSER=ci, which the handback sets where it hands the browser step to CI's full set on the lane's
# branch (D-3777), ends the run before its browser step, saying so; --full ignores it.
#
# --full ends with the update from the previous release (`npm run upgrade`) on this lane's browser site, after the
# browser step (D-880): a class that release's container builds from these files is checked by the unit suite with no
# site (tests/Unit/PreviousContainerTest.php), and the update itself by CI's newest leg on every push (D-1660).
#
# --full's browser step starts with the fresh-lane check (tools/fresh-lane.sh, D-1084): this lane's sites cleaned and
# started again, and the browser tests the push touches run on them once, so a test that leans on what an earlier run
# left fails here, not first on CI's new sites (D-1024). The whole browser step then runs on those fresh sites.
#
# --split (D-570) halves a push's browser step: the other lane's checkout, which must be clean, is moved to this
# commit (a worktree of the same repository), installs and builds as this run does, cleans and starts its own sites,
# and runs chromium-phone on them, while this run takes the other steps and chromium-desktop. The run passes only if both halves do. This tree
# must be clean too: the other checkout can only stand on a commit. Its log is tmp/split-<lane>.log.
#
# One run a lane: a second run on the same sites refuses, as two suites in one test database break each other (27
# November 2026: a stopped run's PHPUnit, still running in the container, failed the next run's coverage). Stopped with
# Ctrl-C or a signal, the run stops its own processes and the integration suite inside the container.
#
# It runs in bash: under zsh, set -e in a subshell let a run print VERIFIED past a failed gate (`verify-runs-in-bash`).
set -uo pipefail
cd "$(dirname "$0")/.." || exit 1
# Composer's script limit (composer.json: 1800 s) stopped a coverage run on a loaded Mac with no test failing (16 Dec).
# The run lifts it, as CI's jobs do (their timeout-minutes hold a hang) and a lane's own steps do (D-3695).
export COMPOSER_PROCESS_TIMEOUT=0
# shellcheck source=tools/ports.sh
source tools/ports.sh

# shellcheck source=tools/browser-map.sh
source tools/browser-map.sh

# The changed files that make a commit's browser step the whole run.
whole_browser='^(assets/src/builder/|tests/e2e/support/|playwright\.config\.ts$)|\.(s?css)$'

# A builder module the browser map maps to its specs (tools/browser-map.json, W5-cov), or one that inherits its mapped
# importers' (D-1473), leaves the whole run to focused.sh's pick, D-1199's 3D view and AR among them. A shared root, a module the map runs whole or doesn't know,
# the styles and the tests' support still run the whole step. A template leaves its pick to focused.sh, which maps it
# to the classes that render it and runs whole only where nothing places it (D-3733). A piece partial of the builder's
# styles that specs name by its blocks does the same, on every engine; a shared partial, style.scss or an unmapped one
# runs the whole step (tools/style-map.json, D-3746).
browser_for() {
	local file
	for file in "$@"; do
		case "$file" in
			assets/src/builder/*.ts)
				{ [ -n "$(browser_map_specs "$file")" ] || [ -n "$(browser_map_inherited "$file")" ]; } && continue ;;
			assets/src/builder/style/_*.scss)
				[ -n "$(node tools/style-map.mjs specs "$file" 2> /dev/null || true)" ] && continue ;;
		esac
		if printf '%s\n' "$file" | grep -E "$whole_browser" > /dev/null; then
			echo full
			return 0
		fi
	done
	echo focused
}

usage() {
	echo "Usage: bash tools/verify.sh [--full [--split <lane> <checkout>]] | --browser <file…>" >&2
	exit 2
}
full=0
half=''
split_lane=''
split_dir=''
case "${1:-}" in
	'') ;;
	--full)
		full=1
		if [ "${2:-}" = --split ]; then
			[ $# -eq 4 ] || usage
			split_lane="$3"
			split_dir="$4"
		elif [ $# -ne 1 ]; then
			usage
		fi
		;;
	# The other half of a split run: packages, the build and one browser project, on this checkout's sites made fresh.
	--half)
		[ $# -eq 2 ] || usage
		half="$2"
		;;
	--browser)
		shift
		browser_for "$@"
		exit 0
		;;
	*) usage ;;
esac
# The base the browser step reads the change from (D-3753): HEAD, the working tree's change, unless the handback gives
# its merge base. Checked now, before any gate, not first at the browser step.
diff_base="${CBUILD_DIFF_BASE:-HEAD}"
if ! git rev-parse --verify --quiet "${diff_base}^{commit}" > /dev/null; then
	echo "FAILED: CBUILD_DIFF_BASE ${diff_base} is not a commit." >&2
	exit 2
fi
if [ -n "$split_dir" ]; then
	if [ -n "$(git status --porcelain)" ]; then
		echo "FAILED: --split needs a clean tree: the other checkout can only stand on a commit. Commit, or run --full alone." >&2
		exit 1
	fi
	if [ ! -d "$split_dir" ] || [ -n "$(git -C "$split_dir" status --porcelain)" ]; then
		echo "FAILED: --split's checkout ${split_dir} is missing or has changes of its own." >&2
		exit 1
	fi
fi

# The lane's own lock, as tools/lane.sh takes it, when the ports are a lane's: a bare run on lane 1 used to hold none, so
# `bash tools/lane.sh 1 npm run upgrade`, fresh-lane.sh or visual.sh could clean its sites under it (B6, D-1525). The
# run is made again inside the lane, which refuses at once while another command holds it, naming that command.
in_own_lane tools/verify.sh "$@"

# shellcheck source=tools/lock.sh
source tools/lock.sh
lock="${lock_dir}/cbuild-verify-${CBUILD_PORT}.lock"
tries=0
until mkdir "$lock" 2> /dev/null; do
	holder="$(lock_holder "$lock")"
	if [ -n "$holder" ] && kill -0 "$holder" 2> /dev/null; then
		echo "FAILED: /verify is already running on the sites at :${CBUILD_PORT} (process ${holder}). Wait for it, or stop it." >&2
		exit 1
	fi
	# Its holder is gone: a run killed with no chance to clean up. A half-made lock is left a moment for its maker to
	# write its pid; a dead holder's is cleared under a clearer's lock, never from under a run that took it since (B7).
	if [ -z "$holder" ]; then
		sleep 1
		[ -n "$(lock_holder "$lock")" ] && continue
	fi
	lock_clear "$lock" "$holder"
	tries=$((tries + 1))
	if [ "$tries" -ge 10 ]; then
		echo "FAILED: the lock ${lock} could not be taken." >&2
		exit 1
	fi
done
echo "$$" > "$lock/pid"
stopped=0
# The run's line in tmp/verify/history.jsonl (D-3779): every exit leaves one, a failure's too.
record_history() { # <exit code>
	node tools/run-history.mjs verify "$logs/steps.tsv" "$run_started" "$(date +%s)" "$1" 2> /dev/null || true
}
finish() {
	local code=$?
	[ -z "${run_started:-}" ] || record_history "$code"
	if [ "$stopped" -eq 1 ]; then
		# Its own processes, then the suite inside the container, which outlives the docker exec that started it.
		# The quick jobs' own commands first (S5, D-3870): they are the jobs' children, not this shell's.
		for group in ${php_pid:-} ${gates_pid:-} ${js_pid:-}; do pkill -TERM -P "$group" 2> /dev/null || true; done
		pkill -TERM -P "$$" 2> /dev/null || true
		stop_phpunit "that the stopped run left in the lane's integration container"
	fi
	if [ -n "${other:-}" ] && kill -0 "$other" 2> /dev/null; then
		# The other half has its own lock and trap: told to stop, it cleans up its own sites.
		kill -TERM "$other" 2> /dev/null || true
		wait "$other" 2> /dev/null || true
	fi
	rm -rf "$lock"
}
trap finish EXIT
trap 'stopped=1; echo "Stopped."; exit 130' INT TERM

# Each step's output, whole, in tmp/verify/<n>-<its words>.log (D-1520). A step runs quietly into its log and, when it
# fails, the log's last lines are printed above the FAILED line with the log's path, so no step hides its reason:
# `composer -q` printed only "Script … returned with error code 1" for a failing gate (F1). The long steps (the
# integration suite, Plugin Check, the browsers, the update) also show their output as they run (shown).
logs=tmp/verify
log_of() { # the next step's log, from its words; the caller counts the step
	printf '%s/%02d-%s.log' "$logs" "$((steps + 1))" "$(printf '%s' "$*" | tr -cs 'A-Za-z0-9' '-' | cut -c1-60 | sed 's/^-//; s/-$//')"
}
# A browser step's traces, kept: the next Playwright run clears test-results. Only a browser step's (F5, D-1521): what
# test-results holds when a gate fails is an earlier run's.
keep_traces() {
	local keep
	if [ -d test-results ] && [ -n "$(ls -A test-results 2> /dev/null)" ]; then
		keep="tmp/kept-results/$(date -u +%Y%m%dT%H%M%S)"
		mkdir -p "$keep" && cp -R test-results/. "$keep/" && echo "Traces kept in $keep"
	fi
}
failed() { # <log> <the step's words> [browser]
	echo "-- the last ${CBUILD_VERIFY_TAIL:-80} lines of $1:"
	tail -n "${CBUILD_VERIFY_TAIL:-80}" "$1"
	echo "FAILED: $2 (its whole output: $1)"
	[ "${3:-}" != browser ] || keep_traces
	exit 1
}
# Each step's status and seconds, for the run's history line (D-3779).
noted() { # <words> <ok|FAILED> <start> <log>
	printf '%s\t%s\t%s\t%s\n' "$1" "$2" "$(($(date +%s) - $3))" "$4" >> "$logs/steps.tsv"
}
step() {
	local log start
	log="$(log_of "$@")"
	steps=$((steps + 1))
	echo "== $*"
	start="$(date +%s)"
	if "$@" > "$log" 2>&1; then
		noted "$*" ok "$start" "$log"
	else
		noted "$*" FAILED "$start" "$log"
		failed "$log" "$*"
	fi
}
shown() {
	local log code start
	log="$(log_of "$@")"
	steps=$((steps + 1))
	echo "== $*"
	start="$(date +%s)"
	"$@" 2>&1 | tee "$log"
	code="${PIPESTATUS[0]}"
	if [ "$code" -eq 0 ]; then noted "$*" ok "$start" "$log"; else noted "$*" FAILED "$start" "$log"; fi
	[ "$code" -eq 0 ] || failed "$log" "$*" "${kind:-}"
}
# A browser step: shown, and its traces kept when it fails.
browser() {
	kind=browser shown "$@"
}

mkdir -p tmp
# The logs of the last run go; the history of every run stays (D-3779).
mkdir -p "$logs"
find "$logs" -mindepth 1 -maxdepth 1 ! -name history.jsonl -exec rm -rf {} +
run_started="$(date +%s)"
steps=0
other=''
if [ -n "$split_dir" ]; then
	# The partner checkout is moved to this commit inside its own lane, once that lane's lock is held: moved before,
	# it changed the files under a run still going in that lane (ALL-N-9, D-2865). A move that fails fails that half,
	# and so this run, with its reason in the half's log.
	# shellcheck disable=SC2016 # expanded by the inner shell, in the partner's lane.
	( cd "$split_dir" && exec bash tools/lane.sh "$split_lane" bash -c 'git checkout -q --detach "$1" || { echo "FAILED: --split could not move this checkout to $1"; exit 1; }; exec bash tools/verify.sh --half chromium-phone' split "$(git rev-parse HEAD)" ) > "tmp/split-${split_lane}.log" 2>&1 &
	other=$!
	echo "chromium-phone runs in ${split_dir}, lane ${split_lane} (tmp/split-${split_lane}.log)."
fi

# The packages, reinstalled when a lock file changed since this checkout's last run: a checkout moved to another
# branch keeps its old vendor/ and node_modules/, and the gates would run on the wrong versions.
# shellcheck source=tools/deps-digest.sh
source tools/deps-digest.sh
locks="$(deps_digest)"
mark=tmp/verify-locks
if [ "$(cat "$mark" 2> /dev/null)" != "$locks" ]; then
	step composer install --no-interaction
	step npm ci
	echo "$locks" > "$mark"
fi

if [ -n "$half" ]; then
	step npm run build
	# The half's sites are cleaned and started again before its browsers, as the fresh-lane check does this run's
	# (D-1084), so neither half of the push's browser step leans on what an earlier run left (B5, D-1522). Through the
	# lane's own scripts (tools/wp-env.sh), never a plain wp-env clean, which would clean another lane's.
	step npm run env:clean
	step npm run env:start
	down="$(sites_down)"
	[ -z "$down" ] || { echo "FAILED: ${down} is down after its start"; exit 1; }
	browser npx playwright test "--project=${half}" --workers=1 --reporter=line
	echo "VERIFIED (${half})"
	exit 0
fi

# The generated types as the tree holds them, committed or not.
types_digest() {
	find assets/src/types -type f -print0 | sort -z | xargs -0 shasum -a 256 | shasum -a 256
}

# The quick checks (D-3870): every static check but the unit coverage, before any long step. They need no site, and
# none reads another's output, so they run side by side in three jobs (the PHP checks, the gates, the JavaScript), each
# in its own order into its own logs (S5, D-1536). A red one stops none of the others: once all are done, the run prints
# each failure's tail and stops, so one run shows every quick fault, and the long steps (the unit coverage, the build
# and the budget, the sites' steps) start only when all are green. npm run check runs as its parts, each a step, so a
# red part stops none after it; its script, read from package.json, stays the one list of them.
# The jobs' logs are numbered from 0, 10 and 20, so no two share a number.
failures="$logs/quick-failures.tsv"
quick() { # <the step's words…>: a step that, when red, is noted for the report and stops nothing
	local log start
	log="$(log_of "$@")"
	steps=$((steps + 1))
	echo "== $*"
	start="$(date +%s)"
	if "$@" > "$log" 2>&1; then
		noted "$*" ok "$start" "$log"
	else
		noted "$*" FAILED "$start" "$log"
		printf '%s\t%s\n' "$log" "$*" >> "$failures"
		# Said at once, so a red lint is seen in seconds while the gates still run; its tail follows at the end.
		echo "RED: $* (its whole output: ${log}; the other quick checks go on)"
		return 1
	fi
}
# npm run check's parts, when its script is a chain of `npm run <script>`; otherwise the script whole.
check_parts() {
	local script line chain='^npm run [A-Za-z0-9:_-]+( && npm run [A-Za-z0-9:_-]+)*$'
	script="$(jq -r '.scripts.check // ""' package.json)"
	if ! [[ "$script" =~ $chain ]]; then
		echo check
		return 0
	fi
	while IFS= read -r line; do
		echo "${line#npm run }"
	done <<< "${script// && /$'\n'}"
}
php_quick() {
	local red=0
	quick composer lint || red=1
	quick composer analyse || red=1
	quick composer arch || red=1
	quick composer api:check || red=1
	return "$red"
}
gates_quick() {
	steps=$((steps + 10))
	quick composer gates
}
js_quick() {
	local red=0 part
	steps=$((steps + 20))
	# The types must be what the schemas make: regenerating them changes nothing in the tree. Before a commit the tree
	# may hold a schema's change with its types made; in CI, on a clean checkout, this is the same as against the commit.
	types_before="$(types_digest)"
	quick npm run types || red=1
	if [ "$(types_digest)" != "$types_before" ]; then
		steps=$((steps + 1))
		{
			git status --porcelain -- assets/src/types
			echo "The generated types differ from what the schemas make: run npm run types"
		} > "$logs/$(printf '%02d' "$steps")-types-differ.log"
		printf '%s\t%s\n' "$logs/$(printf '%02d' "$steps")-types-differ.log" "the generated types differ from what the schemas make" >> "$failures"
		red=1
	fi
	for part in $(check_parts); do
		quick npm run "$part" || red=1
	done
	return "$red"
}
php_quick &
php_pid=$!
gates_quick &
gates_pid=$!
js_quick &
js_pid=$!
quick_red=0
for job in "$php_pid" "$gates_pid" "$js_pid"; do
	wait "$job" || quick_red=1
done
if [ "$quick_red" -eq 1 ] || [ -s "$failures" ]; then
	while IFS="$(printf '\t')" read -r log words; do
		echo "-- the last ${CBUILD_VERIFY_TAIL:-80} lines of ${log}:"
		tail -n "${CBUILD_VERIFY_TAIL:-80}" "$log"
		echo "FAILED: ${words} (its whole output: ${log})"
	done < "$failures"
	echo "FAILED: the quick checks above are red, so no long step ran (D-3870)"
	exit 1
fi
steps=$((steps + 40))
step composer test:coverage
step npm run build
# This tree's build, from here on: build-zip.sh (Plugin Check's zip and the update's), fresh-lane.sh and visual.sh build
# again only without it (S6, B8, D-1528).
export CBUILD_BUILT=1
step npm run budget

# With --full both sites must be up: it reproduces CI's run (D-880, D-1660), and without them it would skip the
# integration suite, i18n, Plugin Check, the fresh lane, the browsers and the update. Before a commit, both down skips
# those steps, saying so; one down is a lane half started, and fails (B1, D-1522).
down="$(sites_down)"
if [ -n "$down" ]; then
	if [ "$full" -eq 1 ]; then
		echo "FAILED: --full runs on the lane's two sites, and ${down} is down. Start them (npm run env:start, in this lane)."
		exit 1
	fi
	case "$down" in
		*" and "*)
			echo "VERIFIED, but wp-env is down on :${CBUILD_PORT} and :${CBUILD_TESTS_PORT}: the integration suite, i18n, Plugin Check and the browsers were skipped"
			exit 0
			;;
	esac
	echo "FAILED: ${down} is down and the other is up. Start it (npm run env:start, in this lane)."
	exit 1
fi
shown env CBUILD_COVERAGE_DRIVER=pcov composer test:coverage:all
# The translations against the code's own strings (D-2189). The committed POT and compiled files are the landing's
# (tools/land-i18n.sh) and CI's strict composer i18n:check: a lane commits only its .po (D-922), so they lag here.
step composer i18n:check-sources
shown npm run plugin-check
# The handback that hands its browser step to CI's full set on the lane's branch (D-3777) runs every step but this one.
if [ "${CBUILD_VERIFY_BROWSER:-}" = ci ] && [ "$full" -eq 0 ]; then
	echo "VERIFIED, the browser step left to CI's full set on the branch, which the handback reads (CBUILD_VERIFY_BROWSER=ci)"
	exit 0
fi
if [ "$full" -eq 1 ]; then
	browser bash tools/fresh-lane.sh
fi

whole=(npx playwright test --project=chromium-desktop --project=chromium-phone --workers=1 --reporter=line)
if [ -n "$other" ]; then
	browser npx playwright test --project=chromium-desktop --workers=1 --reporter=line
	wait "$other"
	code=$?
	tail -n 4 "tmp/split-${split_lane}.log"
	if [ "$code" -ne 0 ]; then
		echo "FAILED: chromium-phone in ${split_dir} (tmp/split-${split_lane}.log)"
		exit 1
	fi
	shown npm run upgrade
	echo "VERIFIED (full, split with lane ${split_lane})"
	exit 0
fi
changed="$( { git diff --name-only "$diff_base"; git ls-files --others --exclude-standard; } | sort -u)"
if [ "$full" -eq 1 ]; then
	browser "${whole[@]}"
	shown npm run upgrade
	echo "VERIFIED (full)"
	exit 0
fi
# shellcheck disable=SC2086 # one word a path, none with spaces
if [ "$(browser_for $changed)" = full ]; then
	echo "The browser step runs whole: a change is in a builder module the browser map doesn't map, a stylesheet or the tests' support."
	browser "${whole[@]}"
	echo "VERIFIED (full)"
	exit 0
fi
log="$(log_of bash tools/focused.sh --browser-only "$diff_base")"
steps=$((steps + 1))
echo "== bash tools/focused.sh --browser-only ${diff_base}"
bash tools/focused.sh --browser-only "$diff_base" 2>&1 | tee "$log"
code="${PIPESTATUS[0]}"
# A picker that saw nothing where git sees a change against the same base ran no test for it: the whole step runs, so
# a changed tree never passes with no browser test (D-3753).
if [ "$code" -eq 0 ] && [ -n "$changed" ] && grep -q '^Nothing changed since ' "$log"; then
	code=blind
fi
case "$code" in
	0) echo "VERIFIED (focused browser step; CI runs the whole set on the push, D-1660)" ;;
	3)
		echo "The browser step runs whole: focused.sh can't map a change."
		browser "${whole[@]}"
		echo "VERIFIED (full)"
		;;
	blind)
		echo "The browser step runs whole: focused.sh saw no change since ${diff_base}, where git sees one."
		browser "${whole[@]}"
		echo "VERIFIED (full)"
		;;
	# Its traces too, as a whole step's are (F4, D-1521).
	*) failed "$log" "the focused browser tests (bash tools/focused.sh --browser-only)" browser ;;
esac
