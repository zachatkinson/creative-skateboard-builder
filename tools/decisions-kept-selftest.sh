#!/usr/bin/env bash
# The self-test of tools/decisions-kept.sh (#314, D-2787): every decision on the wave base is still at HEAD with the same
# heading. Each case is a lane branch in a throwaway repository, checked against main as its wave base.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
cd "$(dirname "$0")/.."
root="$PWD"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fail=0
repo="$work/repo"
git init -q -b main "$repo"
cd "$repo"
git config user.email selftest@example.com
git config user.name selftest
git config commit.gpgsign false
mkdir -p tools docs
cp "$root/tools/decisions-kept.sh" "$root/tools/gate-decisions.php" "$root/tools/decisions-lib.php" tools/
echo base > README
git add -A && git commit -qm "No decisions yet"
git switch -qc no-file
echo lane >> README
git commit -qam "A lane on a base with no decisions"
git switch -q main
decisions() { # the headings' numbers and titles, each as <n>:<title>
	local entry
	printf '# Decisions\n\n## Index\n\n'
	for entry in "$@"; do printf -- '- [D-%s · %s](#d-%s)\n' "${entry%%:*}" "${entry#*:}" "${entry%%:*}"; done
	printf '\n## The decisions\n'
	for entry in "$@"; do printf '\n### D-%s · %s\n\nWhy.\n' "${entry%%:*}" "${entry#*:}"; done
}
lane() { # <branch> <from> <decisions…>: a lane's commit of the file
	local branch="$1" from="$2"
	shift 2
	git switch -qc "$branch" "$from"
	decisions "$@" > docs/DECISIONS.md
	git add -A && git commit -qm "$branch"
	git switch -q main
}
# shellcheck disable=SC2329,SC2317 # run through check's eval
kept() { # <branch>: the run against main, its output in $work/out
	git switch -q "$1"
	local code=0
	bash tools/decisions-kept.sh main > "$work/out" 2>&1 || code=$?
	git switch -q main
	return "$code"
}
# shellcheck disable=SC2329,SC2317 # run through check's eval
kept_against() { # <wave base> <branch>
	git switch -q "$2"
	local code=0
	bash tools/decisions-kept.sh "$1" > "$work/out" 2>&1 || code=$?
	git switch -q main
	return "$code"
}
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; cat "$work/out" 2> /dev/null; fail=1; fi
}

check "a base with no decisions loses none" "kept no-file"
git switch -q main
decisions '1:One' '2:Two' > docs/DECISIONS.md
git add -A && git commit -qm "Two decisions"
fork="$(git rev-parse HEAD)"
lane adds "$fork" '1:One' '2:Two' '3:Three'
lane drops "$fork" '1:One' '3:Three'
lane renames "$fork" '1:One' '2:Two, put otherwise' '3:Three'
# The wave base moves on after the lanes forked: D-4 is the lead's.
decisions '1:One' '2:Two' '4:The lead'"'"'s four' > docs/DECISIONS.md
git commit -qam "The lead's D-4"
lane behind "$fork" '1:One' '2:Two' '3:Three'
lane collides "$fork" '1:One' '2:Two' '4:The lane'"'"'s four'
# A lane that merged the wave base and, settling the merge, kept its own D-4 for the lead's (the A4 lane, 9 Dec).
git switch -qc merged "$fork"
decisions '1:One' '2:Two' '4:The lane'"'"'s four' > docs/DECISIONS.md
git commit -qam "The lane's D-4"
git merge -q -s ours --no-edit main
git switch -q main

check "a lane that keeps every decision and adds one passes" "kept adds && grep -q 'every decision on main is here' '$work/out'"
check "a lane that drops a decision fails, naming it" "! kept drops && grep -q 'D-2, \"D-2 · Two\", is on the wave base and not here' '$work/out'"
check "a lane that renames a decision fails, naming both titles" "! kept renames && grep -q 'D-2 is \"D-2 · Two\" on the wave base and \"D-2 · Two, put otherwise\" here' '$work/out'"
check "a decision the wave base gained after the lane forked is not lost before the lane merges it" "kept behind"
check "a lane that gives the lead's number to its own decision fails before it merges" "! kept collides && grep -q '^D-4 is ' '$work/out'"
check "a lane that merged the wave base and lost the lead's decision fails" "! kept merged && grep -q '^D-4 is ' '$work/out'"
# The decisions one file each (D-3780): a lane that has split the file is held to the single file's headings on its wave
# base, by each file's title, and a lane after the split to the files on its own.
split() { # <branch> <from> <decisions…>: a lane's commit of the decisions as files, with no single file
	local branch="$1" from="$2" entry
	shift 2
	git switch -qc "$branch" "$from"
	git rm -q docs/DECISIONS.md
	mkdir -p docs/decisions
	printf '# Decisions\n\n## Index by area\n\n### Area\n' > docs/DECISIONS.md
	for entry in "$@"; do
		printf -- '---\ndate: 2026-12-19\nrelease: 1.12.0\narea: "Area"\n---\n\n# D-%s · %s\n\nWhy.\n' "${entry%%:*}" "${entry#*:}" > "docs/decisions/D-000${entry%%:*}.md"
	done
	git add -A && git commit -qm "$branch"
	git switch -q main
}
split split-keeps main '1:One' '2:Two' '4:The lead'"'"'s four' '5:Five'
split split-drops main '1:One' '4:The lead'"'"'s four'
split split-renames main '1:One' '2:Two, put otherwise' '4:The lead'"'"'s four'
check "a lane that splits the file and keeps every decision, by each file's title, passes" "kept split-keeps && grep -q 'every decision on main is here' '$work/out'"
check "a split lane that drops a decision's file fails, naming it" "! kept split-drops && grep -q 'D-2, \"D-2 · Two\", is on the wave base and not here' '$work/out'"
check "a split lane that renames a decision's title fails, naming both" "! kept split-renames && grep -q 'D-2 is \"D-2 · Two\" on the wave base and \"D-2 · Two, put otherwise\" here' '$work/out'"
git switch -qc after-split split-keeps
printf -- '---\ndate: 2026-12-19\nrelease: 1.12.0\narea: "Area"\n---\n\n# D-6 · Six\n\nWhy.\n' > docs/decisions/D-0006.md
git add -A && git commit -qm "A lane after the split adds D-6"
git switch -q main
git switch -qc after-split-drops split-keeps
git rm -q docs/decisions/D-0005.md && git commit -qm "A lane after the split drops D-5"
git switch -q main
check "a lane after the split that adds a file keeps the split's decisions" "kept_against split-keeps after-split"
check "a lane after the split that removes a file fails, naming it" "! kept_against split-keeps after-split-drops && grep -q 'D-5, \"D-5 · Five\", is on the wave base and not here' '$work/out'"
# A php that cannot compare the files and says nothing, as tools/gate-decisions.php's exit 2 or a missing php (ALL-J-6,
# D-2864): the lane's drop is then not found, and that must not read as every decision kept.
mkdir -p "$work/bin"
printf '#!/usr/bin/env bash\nexit 2\n' > "$work/bin/php"
chmod +x "$work/bin/php"
git switch -q drops
code=0
PATH="$work/bin:$PATH" bash tools/decisions-kept.sh main > "$work/out" 2>&1 || code=$?
git switch -q main
check "a comparison that could not run fails, and says so, never that every decision is kept (ALL-J-6)" "[ '$code' = 2 ] && grep -q 'could not be compared' '$work/out' && ! grep -q 'every decision' '$work/out'"
git rm -q docs/DECISIONS.md && git commit -qm "No decisions" && git switch -qc after-removal
check "a lane whose wave base has no decisions file passes" "kept after-removal"
git switch -q main
code=0
bash tools/decisions-kept.sh > /dev/null 2>&1 || code=$?
check "with no wave base, it stops with its usage" "[ '$code' = 2 ]"
code=0
bash tools/decisions-kept.sh no-such-ref > /dev/null 2>&1 || code=$?
check "a wave base that is no commit is refused" "[ '$code' = 2 ]"

if [ "$fail" -ne 0 ]; then
	echo "Decisions kept self-test: FAILED"
	exit 1
fi
echo "Decisions kept self-test: every case holds."
