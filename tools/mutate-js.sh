#!/usr/bin/env bash
# StrykerJS on the plugin's TypeScript at 98 % (docs/AUDIT.md: Mutation testing): the builder's and the admin's
# scripts (D-086, D-670). With no file to mutate, the run is skipped.
#
#   npm run mutate:js                           every file: main's run, and a release's
#   npm run mutate:js -- --incremental          the last run's results reused for the code and tests that did not
#                                               change (tmp/stryker/incremental.json), for a lane before landing (D-465)
#   npm run mutate:js -- --diff <base-ref>      only the lines changed since <base-ref>'s merge base with HEAD, the
#                                               working tree and new files included: CI's pull request run, as
#                                               composer infection:diff is Infection's (D-1081)
#
# --diff hands StrykerJS each changed hunk as a mutation range (`--mutate file:first-last`), and a new file whole; a
# change that only removes lines has nothing to mutate. The 98 % floor applies to the mutants in those lines. With no
# TypeScript line changed it runs nothing and passes, as Infection's --ignore-msi-with-no-mutations does. Other
# arguments pass through to StrykerJS. CBUILD_STRYKER stands in for StrykerJS in tools/mutate-js-selftest.sh.
set -euo pipefail
cd "$(dirname "$0")/.."
if [ -z "$(find assets/src -name '*.ts' ! -name '*.d.ts' -print -quit 2>/dev/null)" ]; then
	echo "assets/src has no TypeScript yet; the StrykerJS run is skipped."
	exit 0
fi
# Vitest's GitHub reporter writes a job summary each time it runs, and Stryker runs it once per mutant: a run left a
# report of "failures" per killed mutant on the summary page (issue #31). Stryker's own report is the one to read.
unset GITHUB_STEP_SUMMARY
read -r -a stryker <<< "${CBUILD_STRYKER:-npx stryker}"

mutate=()
if [ "${1:-}" = --diff ]; then
	base="${2:-}"
	if [ -z "$base" ]; then
		echo "Usage: bash tools/mutate-js.sh [--diff <base-ref>] [StrykerJS's options…]" >&2
		exit 2
	fi
	shift 2
	if ! git rev-parse --verify --quiet "${base}^{commit}" > /dev/null; then
		echo "mutate-js: ${base} is not a commit." >&2
		exit 2
	fi
	from="$(git merge-base "$base" HEAD)"
	ranges=()
	# Each hunk's new lines, from `@@ -a,b +c,d @@`: c to c+d-1, where d is 1 when it is left out and 0 for a removal.
	while IFS= read -r range; do
		[ -n "$range" ] && ranges+=("$range")
	done <<< "$(git diff -U0 --no-renames --diff-filter=AM "$from" -- 'assets/src/*.ts' ':(exclude)assets/src/*.d.ts' | awk '
		/^\+\+\+ b\// { file = substr($0, 7); next }
		/^@@ / {
			split($3, at, ",")
			first = substr(at[1], 2) + 0
			count = (at[2] == "") ? 1 : at[2] + 0
			if (count > 0) print file ":" first "-" (first + count - 1)
		}')"
	while IFS= read -r file; do
		[ -n "$file" ] && ranges+=("$file")
	done <<< "$(git ls-files --others --exclude-standard -- 'assets/src/*.ts' ':(exclude)assets/src/*.d.ts')"
	if [ "${#ranges[@]}" -eq 0 ]; then
		# A test, the browser tests' support a test imports, or the sandbox's own list can still break StrykerJS's
		# initial run, which only a whole run would then see (CI run 50947182885: a new test imported a file the
		# sandbox leaves out). Where one changed, the initial run is made alone.
		read_by_tests="$(git diff --name-only "$from" -- tests/js tests/e2e/support stryker.config.mjs vitest.config.mts)$(git ls-files --others --exclude-standard -- tests/js tests/e2e/support)"
		if [ -n "$read_by_tests" ]; then
			echo "No TypeScript line changed since ${base}, but the tests or the sandbox did: StrykerJS's initial run alone."
			exec "${stryker[@]}" run stryker.config.mjs --dryRunOnly "$@"
		fi
		echo "No TypeScript line changed since ${base}: StrykerJS has nothing to mutate, and passes."
		exit 0
	fi
	files="$(printf '%s\n' "${ranges[@]}" | sed 's/:[0-9]*-[0-9]*$//' | sort -u | wc -l | tr -d ' ')"
	echo "StrykerJS on the lines changed since ${base}: ${#ranges[@]} range(s) in ${files} file(s)."
	mutate=(--mutate "$(IFS=,; echo "${ranges[*]}")")
fi
exec "${stryker[@]}" run stryker.config.mjs ${mutate[@]+"${mutate[@]}"} "$@"
