#!/usr/bin/env bash
# The handback (W0-2, D-1832): what a lane agent runs on its own work before it reports, so the checks CI's static and
# mutation jobs ran late in milestone 17 (the translators gate, the domain's branch coverage, Infection's and
# StrykerJS's mutants on the changed lines) fail in the lane, not after the landing's push.
#
#   bash tools/lane.sh <1|2|3> bash tools/handback.sh <wave base>
#   bash tools/handback.sh --steps                  the steps, and the commands of CI's jobs it leaves out, with why
#
# The agent pastes the block it prints last. It must say "Handback: green."; a red line is the agent's to fix. The tree
# must be clean: the handback checks a commit. What changed is the difference between HEAD and its merge base with
# <wave base>, and each step runs the command CI runs, on that difference where CI's runs on a pull request's:
#
#   composer check, npm run check, npm run types   always (the types committed are the ones the schemas make)
#   composer test:coverage                          src/Domain or its tests changed: 100 % of its lines and branches
#   composer test:benchmark                         src/ changed
#   composer audit:deps                             a lock file changed
#   composer infection:diff                         src/ changed: Infection on the changed lines, CBUILD_DIFF_BASE set
#                                                   to the merge base (D-1833)
#   bash tools/decisions-kept.sh <wave base>        always: every decision on the wave base still at HEAD, with its
#                                                   title (#314, D-2787)
#   bash tools/workflow-lint.sh                     .github/ changed: actionlint and zizmor, as CI's scope job runs
#                                                   them (CI-3, D-2865)
#   npm run mutate:js -- --diff <merge base>        TypeScript changed: StrykerJS on the changed lines
#   npm run build, then npm run budget              always, then the budget when assets/ changed
#   composer i18n:check                             always: the POT current and the translators gate, in the
#                                                   browser site's container, as CI's check runs it
#   bash tools/focused.sh <merge base>              always, on the lane's sites; where it can't map a change, the
#                                                   full /verify it asks for (bash tools/verify.sh), its browser
#                                                   step against the merge base (CBUILD_DIFF_BASE, D-3753)
#
# The independent steps run side by side in groups, as /verify's static steps do (D-1536, D-3734): the PHP checks, the
# unit coverage, the server's budgets, Infection, the types with the build and the budget after them, npm's checks and
# StrykerJS; the steps that need the build and the sites run after all of them, in order. A red step does not stop the
# others, so one run shows every red line (D-1834). Each step's output is in tmp/handback/, and a red step's last lines are printed above the block. Last,
# an untracked file under tests/ fails it, named: a test removes what it writes (W0-4, D-1835).
# The i18n check and focused.sh need the lane's two sites. While either is down they fail, each saying "the lane's sites
# are down: start them (npm run env:start in this lane)", and run nothing; the run says so before its first step too,
# and a fallback /verify that skipped its site steps for want of them fails the same way (D-3776).
# Run in a lane's ports, it takes the lane's lock as /verify does, and refuses while another command holds it.
# CBUILD_COMPOSER, CBUILD_NPM, CBUILD_FOCUSED, CBUILD_VERIFY and CBUILD_WORKFLOW_LINT stand in for Composer, npm,
# focused.sh, verify.sh and workflow-lint.sh in tools/landing-selftest.sh, which also holds the steps to CI's scope,
# static, js and mutation jobs so the two can't drift.
set -euo pipefail
cd "$(dirname "$0")/.."
# Composer's script limit (composer.json: 1800 s,) stopped a coverage run on a loaded Mac with no test
# failing (16 Dec). The run lifts it, as CI's jobs (their timeout-minutes hold a hang) and a lane's own steps do (D-3695).
export COMPOSER_PROCESS_TIMEOUT=0

# The steps, in order: <group> <command> <when>. The steps of a group run one after another, in this order; every group
# but `after` runs beside the others, and `after` runs last. The groups hold what shares a file under tmp/ or the
# tree: the build follows the types it reads, the budget the build, and PHPUnit's unit runs keep to a group each.
steps() {
	cat <<- 'EOF'
		static	composer check	always
		coverage	composer test:coverage	domain
		server	composer test:benchmark	src
		server	composer audit:deps	locks
		mutants	composer infection:diff	src
		server	bash tools/decisions-kept.sh	always
		server	bash tools/workflow-lint.sh	workflows
		build	npm run types	always
		js	npm run check	always
		jsmutants	npm run mutate:js	ts
		build	npm run build	always
		build	npm run budget	assets
		after	composer i18n:check	site
		after	bash tools/focused.sh	site
	EOF
}
# The commands CI's scope, static, js and mutation jobs run that the handback leaves out, and why.
not_run() {
	cat <<- 'EOF'
		npm ci	The lane's packages are installed already; CI's runner starts with none.
		gitleaks	CI's scope job scans the pull request's commits for secrets with gitleaks' own action, before any other job; the handback pushes nothing, and no gitleaks is pinned for a lane.
		bash tools/ci-code-hash.sh	CI's own choice of what a run skips (D-188); tools/ci-code-hash-selftest.sh in composer gates holds it.
		bash tools/ci-code-passed.sh	The same choice: it asks GitHub for the marker of a run that passed this code.
		bash tools/ci-pick.sh	A manual run's choice of legs (D-1082); tools/ci-pick-selftest.sh in composer gates holds it.
		bash tools/release-fixes-check.sh	A pull request into main's check of its body and milestone (D-3693); a lane has neither, and tools/release-fixes-selftest.sh in composer gates holds it.
		bash tools/visual.sh	Named in the scope job's list of browser parts for CI's browser jobs, which run the full set (D-1660); the handback runs focused.sh.
		npm run test:e2e	The same list: the coverage map's run is a browser job's.
		npm run upgrade:all	The same list: the update from each release is a browser job's, and a release's.
		php -l	CI parses the main file and what it loads on PHP 7.4, the oldest WordPress runs; a lane has PHP 8.5 alone, and the lint's PHPCompatibility run covers the rest.
		composer infection	Main's push mutates everything; a lane runs the pull request's run, composer infection:diff, on its own lines.
		bash tools/release-dry-run.sh	The zip, the SBOMs and the manifest are the release's: CI's mutation job runs them on the landing's pull request.
		bash tools/zip-reproducible.sh	Two builds of the zip from nothing, minutes long: CI's mutation job runs it on the landing's pull request, and a change to the build runs it by hand (D-2645).
	EOF
}

if [ "${1:-}" = --steps ]; then
	steps | awk -F '\t' '{ print "run\t" $2 "\t" $3 }'
	not_run | awk -F '\t' '{ print "not\t" $1 "\t" $2 }'
	exit 0
fi
if [ $# -ne 1 ]; then
	echo "Usage: bash tools/handback.sh <wave base>, in the lane: bash tools/lane.sh <n> bash tools/handback.sh <wave base>" >&2
	exit 2
fi
base="$1"
if ! git rev-parse --verify --quiet "${base}^{commit}" > /dev/null; then
	echo "handback: ${base} is not a commit." >&2
	exit 2
fi
if [ -n "$(git status --porcelain)" ]; then
	echo "handback: the tree has changes. Commit or remove them first: the handback checks a commit." >&2
	git status --short >&2
	exit 1
fi

# shellcheck source=tools/ports.sh
source tools/ports.sh
# The checkout's sites in another lane than this run's: refused now, before any static step (D-3695).
refuse_other_lane_sites bash tools/handback.sh "$@"
# The lane's own lock, as verify.sh takes it (D-567, D-918).
in_own_lane tools/handback.sh "$@"

read -r -a composer <<< "${CBUILD_COMPOSER:-composer}"
read -r -a npm <<< "${CBUILD_NPM:-npm}"
read -r -a focused <<< "${CBUILD_FOCUSED:-bash tools/focused.sh}"
read -r -a verify <<< "${CBUILD_VERIFY:-bash tools/verify.sh}"
read -r -a workflow_lint <<< "${CBUILD_WORKFLOW_LINT:-bash tools/workflow-lint.sh}"

from="$(git merge-base HEAD "$base")"
changed="$(git diff --name-only "$from" HEAD)"
logs=tmp/handback
rm -rf "$logs"
mkdir -p "$logs"

# Whether a step's condition holds for this change; when it doesn't, why, on standard output.
skip_reason() {
	local pattern why
	case "$1" in
		always | site) return 1 ;;
		domain) pattern='^(src/Domain/|tests/Unit/Domain/|phpunit-domain\.xml\.dist$|tools/coverage)' why='nothing in src/Domain or its tests changed' ;;
		src) pattern='^src/' why='nothing in src/ changed' ;;
		locks) pattern='^(composer\.lock|package-lock\.json|tools/integration/composer\.lock)$' why='no lock file changed' ;;
		ts) pattern='^assets/src/.*\.ts$' why='no TypeScript changed' ;;
		assets) pattern='^assets/' why='nothing in assets/ changed' ;;
		workflows) pattern='^\.github/' why='no workflow changed' ;;
	esac
	grep -qE "$pattern" <<< "$changed" && return 1
	echo "$why"
}

# The generated types are the ones the schemas make: making them again changes nothing in the tree.
types_step() {
	"${npm[@]}" run types || return 1
	if [ -n "$(git status --porcelain -- assets/src)" ]; then
		git status --porcelain -- assets/src
		echo "The generated types differ from what the schemas make: run npm run types and commit them."
		return 1
	fi
}
# focused.sh on the lane's sites, and the full /verify where it says a change can't be mapped.
focused_step() {
	local out
	out="$(mktemp)"
	if ! "${focused[@]}" "$from" 2>&1 | tee "$out"; then
		rm -f "$out"
		return 1
	fi
	if grep -q '^Not run: ' "$out"; then
		echo "== focused.sh can't map a change: the full /verify, as it asks"
		# Its browser step against the merge base: the lane's change is committed, and against HEAD it saw none and
		# ran no browser test (D-3753).
		if ! CBUILD_DIFF_BASE="$from" "${verify[@]}" 2>&1 | tee "$out"; then
			rm -f "$out"
			return 1
		fi
		# With both sites down /verify passes, its site steps skipped: owed here, never passed (D-3776).
		if grep -q '^VERIFIED, but wp-env is down' "$out"; then
			rm -f "$out"
			echo "$sites_said"
			return 1
		fi
	fi
	rm -f "$out"
}
# A lane commits only its .po; the landing makes the POT and the compiled files (D-922). So the check reads them made
# in the tree as tools/land-i18n.sh makes them, and languages/ is put back as the commit holds it (D-1837).
i18n_step() {
	local code=0
	"${composer[@]}" i18n:pot && "${composer[@]}" i18n:po && "${composer[@]}" i18n:compile && "${composer[@]}" i18n:check \
		|| code=$?
	git checkout -q -- languages
	git clean -qfd -- languages
	return "$code"
}
command_of() { # <command>: runs it as CI does, on this change
	case "$1" in
		"composer infection:diff") CBUILD_DIFF_BASE="$from" "${composer[@]}" infection:diff ;;
		"composer i18n:check") i18n_step ;;
		"composer "*) "${composer[@]}" "${1#composer }" ;;
		"npm run types") types_step ;;
		"npm run mutate:js") "${npm[@]}" run mutate:js -- --diff "$from" ;;
		"npm run "*) "${npm[@]}" run "${1#npm run }" ;;
		"bash tools/focused.sh") focused_step ;;
		"bash tools/decisions-kept.sh") bash tools/decisions-kept.sh "$base" ;;
		"bash tools/workflow-lint.sh") "${workflow_lint[@]}" ;;
	esac
}
# Runs one step into its log, and writes its result: <status><TAB><command><TAB><note>.
run_step() { # <number> <command> <when>
	local log result why start code took
	log="$(printf '%s/%02d-%s.log' "$logs" "$1" "$(printf '%s' "$2" | tr -cs 'A-Za-z0-9' '-' | sed 's/-$//')")"
	result="$(printf '%s/%02d.result' "$logs" "$1")"
	if why="$(skip_reason "$3")"; then
		printf 'skipped\t%s\t%s\n' "$2" "$why" > "$result"
		return 0
	fi
	# A step that needs the lane's sites, with them down: owed, so red, and nothing run (D-3776).
	if [ "$3" = site ] && [ -n "$down" ]; then
		printf 'FAILED\t%s\t%s\n' "$2" "$sites_said" > "$result"
		return 0
	fi
	echo "== $2"
	start="$(date +%s)"
	code=0
	command_of "$2" > "$log" 2>&1 || code=$?
	took="$(($(date +%s) - start))"
	took="$((took / 60))m$(printf '%02d' $((took % 60)))s"
	if [ "$code" -eq 0 ]; then
		printf 'ok\t%s\t%s\n' "$2" "$took" > "$result"
	else
		printf 'FAILED\t%s\t%s, %s\n' "$2" "$took" "$log" > "$result"
	fi
}
group() { # <group>: its steps, in order
	local n=0 g command when
	while IFS="$(printf '\t')" read -r g command when; do
		n=$((n + 1))
		[ "$g" = "$1" ] || continue
		run_step "$n" "$command" "$when"
	done <<< "$(steps)"
}

# The lane's sites, which the i18n check and focused.sh need (D-3776): said before the first step, and read again before
# those steps, so sites started while the static steps run are used.
sites_said="the lane's sites are down: start them (npm run env:start in this lane)"
down="$(sites_down)"
if [ -n "$down" ]; then
	echo "The lane's sites are down (${down}): the i18n check and focused.sh will fail unless they are started (npm run env:start in this lane) before the static steps end."
fi

started="$(date +%s)"
# Each group but the last in its own background job, as /verify's static steps run (D-1536), and the last group when
# they are done. A group's steps record their own results, so a red one does not stop the others (D-1834).
pids=()
for name in $(steps | cut -f1 | awk '!seen[$0]++ && $0 != "after"'); do
	group "$name" &
	pids+=($!)
done
for pid in "${pids[@]}"; do
	wait "$pid" || true
done
down="$(sites_down)"
group after

# Nothing a step made is left under tests/ (W0-4, D-1835): a test that writes a file removes it, so a run's leftover
# can't reach a commit or hide a test that reads what an earlier one left.
left="$(git status --porcelain --untracked-files=all -- tests | sed -n 's/^?? //p' | tr '\n' ' ' | sed 's/ $//')"
if [ -n "$left" ]; then
	printf 'FAILED\t%s\t%s\n' 'nothing left in tests/' "$left" > "$logs/99.result"
else
	printf 'ok\t%s\t\n' 'nothing left in tests/' > "$logs/99.result"
fi

red=0
for result in "$logs"/*.result; do
	IFS="$(printf '\t')" read -r status command note < "$result"
	[ "$status" = FAILED ] || continue
	red=$((red + 1))
	[ -f "${note#*, }" ] || continue
	echo
	echo "-- ${command}: the last ${CBUILD_HANDBACK_TAIL:-40} lines of ${note#*, }"
	tail -n "${CBUILD_HANDBACK_TAIL:-40}" "${note#*, }"
done
took="$(($(date +%s) - started))"
echo
echo "Handback of $(git rev-parse --abbrev-ref HEAD) at $(git rev-parse --short HEAD), against ${base} (merge base $(git rev-parse --short "$from")), in $((took / 60))m$(printf '%02d' $((took % 60)))s:"
for result in "$logs"/*.result; do
	IFS="$(printf '\t')" read -r status command note < "$result"
	printf '  %-8s %-26s %s\n' "$status" "$command" "$note"
done
if [ "$red" -gt 0 ]; then
	if [ "$red" -eq 1 ]; then failed='1 step failed'; else failed="${red} steps failed"; fi
	echo "Handback: red, ${failed}. Fix each before you report."
	exit 1
fi
echo "Handback: green."
