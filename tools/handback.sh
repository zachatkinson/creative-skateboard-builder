#!/usr/bin/env bash
# The handback (W0-2, D-1832): what a lane agent runs on its own work before it reports, so the checks CI's static and
# mutation jobs ran late in milestone 17 (the translators gate, the domain's branch coverage, Infection's and
# StrykerJS's mutants on the changed lines) fail in the lane, not after the landing's push.
#
#   bash tools/lane.sh <1|2|3> bash tools/handback.sh <wave base> [--ci-run <id>]
#   bash tools/handback.sh --steps                  the steps, and the commands of CI's jobs it leaves out, with why
#
# The agent pastes the block it prints last. It must say "Handback: green."; a red line is the agent's to fix. The tree
# must be clean: the handback checks a commit. What changed is the difference between HEAD and its merge base with
# <wave base>, and each step runs the command CI runs, on that difference where CI's runs on a pull request's:
#
#   composer check, npm run check, npm run types   always (the types committed are the ones the schemas make)
#                                                   (composer check's gates read the tests with PHPStan, gate 56, D-4020)
#   composer test:coverage                          src/Domain or its tests changed: 100 % of its lines and branches
#                                                   (its path step picked against the merge base, CBUILD_DIFF_BASE set)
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
#   CI's full set                                   the browser step, where a lane can't run it (D-3777): a change
#                                                   to the browser tests' shared support (tests/e2e/support,
#                                                   mu-plugins or fixtures, playwright.config.ts), or a plan
#                                                   focused.sh would run whole (its dry run, --browser-only, exits 3
#                                                   or names no spec). focused.sh then runs with --integration-only
#                                                   and /verify with CBUILD_VERIFY_BROWSER=ci, and this step prints
#                                                   `gh workflow run ci.yml --ref <branch> -f job=all` and fails
#                                                   until given that run's ID (--ci-run <id>). It passes on the
#                                                   run's success at HEAD with the passed-code marker of HEAD's code
#                                                   (a full run, D-3223), or on one red only at CI's strict i18n
#                                                   check, which a lane's .po-only tree fails by design (D-922)
#
# The independent steps run side by side in groups, as /verify's static steps do (D-1536, D-3734): the PHP checks, the
# unit coverage, the server's budgets, Infection, the types with the build and the budget after them, npm's checks and
# StrykerJS; the steps that need the build and the sites run after all of them, in order. A red step does not stop the
# others, so one run shows every red line (D-1834). Each step's output is in tmp/handback/, and a red step's last lines are printed above the block. Last,
# an untracked file under tests/ fails it, named: a test removes what it writes (W0-4, D-1835).
# The i18n check and focused.sh need the lane's two sites. While either is down they fail, each saying "the lane's sites
# are down: start them (npm run env:start in this lane)", and run nothing; the run says so before its first step too,
# and a fallback /verify that skipped its site steps for want of them fails the same way (D-3776). Given a full CI run
# that passed at HEAD (--ci-run), the two take it as their site: it ran the whole integration suite, the browsers and
# the i18n check, so they pass naming it and run nothing here (D-3777).
# Run in a lane's ports, it takes the lane's lock as /verify does, and refuses while another command holds it.
# CBUILD_COMPOSER, CBUILD_NPM, CBUILD_FOCUSED, CBUILD_VERIFY, CBUILD_WORKFLOW_LINT and CBUILD_GH stand in for Composer,
# npm, focused.sh, verify.sh, workflow-lint.sh and gh in tools/landing-selftest.sh, which also holds the steps to CI's scope,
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
		after	CI's full set	ci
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
usage="Usage: bash tools/handback.sh <wave base> [--ci-run <id>], in the lane: bash tools/lane.sh <n> bash tools/handback.sh <wave base> [--ci-run <id>]"
ci_run=''
if [ $# -eq 3 ] && [ "$2" = --ci-run ] && [ -n "$3" ]; then
	ci_run="$3"
elif [ $# -ne 1 ]; then
	echo "$usage" >&2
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
# The copy gates the i18n check runs on the POT it makes (D-3990); a stand-in in tools/landing-selftest.sh.
read -r -a gates <<< "${CBUILD_GATES:-bash tools/gates.sh}"
read -r -a npm <<< "${CBUILD_NPM:-npm}"
read -r -a focused <<< "${CBUILD_FOCUSED:-bash tools/focused.sh}"
read -r -a verify <<< "${CBUILD_VERIFY:-bash tools/verify.sh}"
read -r -a workflow_lint <<< "${CBUILD_WORKFLOW_LINT:-bash tools/workflow-lint.sh}"
read -r -a gh <<< "${CBUILD_GH:-gh}"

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
		ci)
			[ -z "$browser_why" ] && [ -z "$ci_run" ] || return 1
			echo "the browser step runs on the lane's sites (focused.sh)"
			return 0 ;;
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
	local out only=()
	out="$(mktemp)"
	# The browser step handed to CI's full set (D-3777): the integration tests alone here.
	[ -z "$browser_why" ] || only=(--integration-only)
	if ! "${focused[@]}" ${only[@]+"${only[@]}"} "$from" 2>&1 | tee "$out"; then
		rm -f "$out"
		return 1
	fi
	if grep -q '^Not run: ' "$out"; then
		echo "== focused.sh can't map a change: the full /verify, as it asks"
		# Its browser step against the merge base: the lane's change is committed, and against HEAD it saw none and
		# ran no browser test (D-3753).
		if ! CBUILD_DIFF_BASE="$from" CBUILD_VERIFY_BROWSER="${browser_why:+ci}" "${verify[@]}" 2>&1 | tee "$out"; then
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
# in the tree as tools/land-i18n.sh makes them, with the copy gates 8 and 8b on them as the landing runs them (D-3990),
# and languages/ is put back as the commit holds it (D-1837). First, each string the code gives the text domain has its
# translation in every .po, read with no site (gate 55, D-3991), which composer check's gates also run.
i18n_step() {
	local code=0
	php tools/i18n-strings.php && "${composer[@]}" i18n:pot && "${composer[@]}" i18n:po && "${composer[@]}" i18n:compile && "${composer[@]}" i18n:check \
		&& CBUILD_GATES_ONLY='8 8b' "${gates[@]}" || code=$?
	git checkout -q -- languages
	git clean -qfd -- languages
	return "$code"
}
# The browser step's reason to be CI's full set, or nothing where the lane runs it (D-3777): a change to the browser
# tests' shared support, which every spec reads, or a plan focused.sh would run whole, which its dry run says by exiting
# 3 (a change it can't map, or a plan past the whole step) or by a Playwright command that names no spec.
browser_reason() {
	local support plan whole code=0
	support="$(grep -E '^(tests/e2e/(support|mu-plugins|fixtures)/|playwright\.config\.ts$)' <<< "$changed" | sed -n 1p || true)"
	if [ -n "$support" ]; then
		echo "the change touches the browser tests' shared support (${support}), which every spec reads"
		return 0
	fi
	plan="$("${focused[@]}" --dry-run --browser-only "$from" 2>&1)" || code=$?
	whole="$(grep -E '^\+ npx playwright test' <<< "$plan" | grep -v 'tests/e2e/' || true)"
	if [ "$code" -eq 3 ] || [ -n "$whole" ]; then
		echo "focused.sh's browser plan is the whole browser step, longer than a lane can run"
	fi
}
# The CI run given (--ci-run), read once: "green" for a full run's success at HEAD, "browsers" for a full run at HEAD red
# only at CI's strict i18n check, which a lane's .po-only tree fails by design (D-922), or why it counts for nothing.
# Since D-3865 a lane's run is green at its i18n check; the exemption stays harmless, for a run made before it.
# A read of GitHub's API, tried again on a 5xx answer, three times more at most, CBUILD_GH_WAIT seconds apart (default
# 10): its answer to a run of 74 jobs was 502 in turn (29 Dec), and two green handbacks failed on it (D-4167).
gh_read() {
	local out try
	for try in 1 2 3 4; do
		if out="$("${gh[@]}" "$@" 2>&1)"; then
			printf '%s\n' "$out"
			return 0
		fi
		grep -qE 'HTTP 5[0-9]{2}' <<< "$out" && [ "$try" -lt 4 ] || break
		sleep "${CBUILD_GH_WAIT:-10}"
	done
	printf '%s\n' "$out"
	return 1
}
ci_read() {
	local run jobs head status conclusion code artifacts failed
	if ! run="$(gh_read run view "$ci_run" --json headSha,status,conclusion,workflowName)"; then
		echo "gh could not read run ${ci_run}: ${run}"
		return 0
	fi
	# Its jobs 25 a page: `gh run view --json jobs` asks for 100, which GitHub answered with 502 every time for a run of
	# 74 jobs with a job run again (52485779743, 29 Dec), where 25 a page is read (D-4167).
	if ! jobs="$(gh_read api --paginate "repos/{owner}/{repo}/actions/runs/${ci_run}/jobs?per_page=25" \
		--jq '.jobs[] | {name, conclusion, steps: [(.steps // [])[] | {name, conclusion}]}')"; then
		echo "gh could not read run ${ci_run}'s jobs: ${jobs}"
		return 0
	fi
	run="$(jq -c --slurpfile jobs <(printf '%s\n' "$jobs") '. + {jobs: $jobs}' <<< "$run")"
	head="$(git rev-parse HEAD)"
	if [ "$(jq -r .workflowName <<< "$run")" != CI ]; then
		echo "run ${ci_run} is not ci.yml's: give the ID of a run of CI"
	elif [ "$(jq -r .headSha <<< "$run")" != "$head" ]; then
		echo "run ${ci_run} ran on $(jq -r '.headSha[0:9]' <<< "$run"), not HEAD ${head:0:9}: push HEAD and run it again (gh workflow run ci.yml --ref ${branch} -f job=all)"
	elif status="$(jq -r .status <<< "$run")" && [ "$status" != completed ]; then
		echo "run ${ci_run} is still ${status}: wait for it (gh run watch ${ci_run}), then hand back again"
	else
		code="$(bash tools/ci-code-hash.sh)"
		artifacts="$(gh_read api "repos/{owner}/{repo}/actions/runs/${ci_run}/artifacts?per_page=100" --jq '.artifacts[].name' || true)"
		conclusion="$(jq -r '.conclusion // ""' <<< "$run")"
		failed="$(jq -r '[.jobs[] | select(.conclusion == "failure" or .conclusion == "cancelled" or .conclusion == "timed_out") | .name] | join(", ")' <<< "$run")"
		if ! grep -qxF "passed-code-${code}" <<< "$artifacts"; then
			echo "run ${ci_run} is not CI's full set (no passed-code-${code} marker): run gh workflow run ci.yml --ref ${branch} -f job=all, with no part or form"
		elif [ "$conclusion" = success ]; then
			echo green
		# A browser group's check (e2e-merge) mirrors the update job in its first step, so it is red with it; its
		# other steps, the shards' own check, still count.
		elif [ -z "$(jq -r '.jobs[] | . as $j | select(.conclusion == "failure" or .conclusion == "cancelled" or .conclusion == "timed_out")
			| if ($j.name | startswith("Plugin Check, the zip and the update")) then
				(.steps[] | select(.conclusion == "failure" and .name != "The i18n check (the POT current, the translations complete)") | .name)
				elif ($j.name | startswith("Plugin Check, the zip, browser")) then
				(.steps[] | select(.conclusion == "failure" and .name != "Plugin Check, the zip and the update passed") | .name)
				else .name end' <<< "$run")" ] && [ -n "$failed" ]; then
			echo browsers
		else
			echo "run ${ci_run} ended ${conclusion}: ${failed:-no job named}"
		fi
	fi
}
# Whether the CI run given ran a site step at HEAD (D-3777): a green full run ran the whole integration suite, every
# browser project and the i18n check. One red at its i18n check ran no i18n check worth the name, nor what followed it
# in that job, Plugin Check among it, which /verify's fallback runs: the lane's sites run both then.
ci_covers() { # <command>
	[ "$ci_verdict" = green ]
}
ci_step() {
	if [ -z "$ci_run" ]; then
		echo "The browser step is CI's full set on this branch: ${browser_why}."
		echo "Push the branch, then run: gh workflow run ci.yml --ref ${branch} -f job=all"
		echo "Once it has finished, hand back with its ID: bash tools/handback.sh ${base} --ci-run <id>"
		return 1
	fi
	case "$ci_verdict" in
		green) echo "CI run ${ci_run} passed CI's full set at HEAD." ;;
		browsers) echo "CI run ${ci_run} passed CI's full set at HEAD but CI's strict i18n check, which a lane's .po-only tree fails (D-922); the handback's own i18n check holds the strings." ;;
		*)
			echo "$ci_verdict"
			return 1
			;;
	esac
}
command_of() { # <command>: runs it as CI does, on this change
	case "$1" in
		"composer infection:diff") CBUILD_DIFF_BASE="$from" "${composer[@]}" infection:diff ;;
		"composer test:coverage") CBUILD_DIFF_BASE="$from" "${composer[@]}" test:coverage ;;
		"composer i18n:check") i18n_step ;;
		"composer "*) "${composer[@]}" "${1#composer }" ;;
		"npm run types") types_step ;;
		"npm run mutate:js") "${npm[@]}" run mutate:js -- --diff "$from" ;;
		"npm run "*) "${npm[@]}" run "${1#npm run }" ;;
		"bash tools/focused.sh") focused_step ;;
		"bash tools/decisions-kept.sh") bash tools/decisions-kept.sh "$base" ;;
		"bash tools/workflow-lint.sh") "${workflow_lint[@]}" ;;
		"CI's full set") ci_step ;;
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
	# A step a green full CI run at HEAD ran: its site was CI's (D-3777).
	if [ "$3" = site ] && ci_covers "$2"; then
		printf 'ok\t%s\t%s\n' "$2" "CI run ${ci_run} ran it at HEAD" > "$result"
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
	# No standard input: group() reads the step list there, and a step that reads it (a Playwright or wp-env run under
	# /verify) took the steps after it, CI's among them, so a red run handed back green.
	command_of "$2" < /dev/null > "$log" 2>&1 || code=$?
	took="$(($(date +%s) - start))"
	took="$((took / 60))m$(printf '%02d' $((took % 60)))s"
	printf '%s\t%s\t%s\t%s\n' "$2" "$([ "$code" -eq 0 ] && echo ok || echo FAILED)" "$(($(date +%s) - start))" "$log" \
		> "$(printf '%s/%02d.tsv' "$logs" "$1")"
	if [ "$code" -eq 0 ] && [ "$3" = ci ]; then
		# CI's step names the run it read, not its own few seconds.
		printf 'ok\t%s\t%s\n' "$2" "$(tail -n 1 "$log")" > "$result"
	elif [ "$code" -eq 0 ]; then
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

branch="$(git rev-parse --abbrev-ref HEAD)"
browser_why="$(browser_reason)"
ci_verdict=''
[ -z "$ci_run" ] || ci_verdict="$(ci_read)"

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
# The run's line in tmp/verify/history.jsonl (D-3779): each step's status and seconds, and the tests its logs count.
for result in "$logs"/*.result; do
	tsv="${result%.result}.tsv"
	if [ -f "$tsv" ]; then
		cat "$tsv"
	else
		IFS="$(printf '\t')" read -r status command _ < "$result"
		printf '%s\t%s\t0\t\n' "$command" "$status"
	fi
done > "$logs/steps.tsv"
node tools/run-history.mjs handback "$logs/steps.tsv" "$started" "$(date +%s)" "$([ "$red" -gt 0 ] && echo 1 || echo 0)" 2> /dev/null || true
if [ "$red" -gt 0 ]; then
	if [ "$red" -eq 1 ]; then failed='1 step failed'; else failed="${red} steps failed"; fi
	echo "Handback: red, ${failed}. Fix each before you report."
else
	echo "Handback: green."
fi
# The lane agent fills this in before it pastes the block: the landing's notes carry each lane's cost (D-3779).
echo "Tokens: <fill in: the tokens this lane has used>"
[ "$red" -eq 0 ] || exit 1
