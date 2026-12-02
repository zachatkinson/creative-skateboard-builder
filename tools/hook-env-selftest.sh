#!/usr/bin/env bash
# The self-tests that make a throwaway repository, and the pre-commit hook that runs them, leave the repository that
# runs them alone (D-1048). Git gives a hook GIT_DIR and GIT_INDEX_FILE; a self-test that inherited them ran its own
# git init, commits, branches and config on the checkout being committed, on 1 December 2026. Here each such self-test
# runs with GIT_DIR and GIT_INDEX_FILE pointing at a sacrificial repository, whose refs, HEAD and config must not move,
# and the hook's readers are checked to run without git's variables.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck disable=SC2034 # Read inside the checks, which eval their text.
root="$PWD"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}

victim="$work/victim"
git init -q -b main "$victim"
git -C "$victim" -c user.email=v@example.com -c user.name=v -c commit.gpgsign=false commit -q --allow-empty -m victim
state() { git -C "$victim" for-each-ref --format='%(refname) %(objectname)'; git -C "$victim" symbolic-ref HEAD; git -C "$victim" config --local --list; }
state > "$work/before"

while IFS= read -r selftest; do
	GIT_DIR="$victim/.git" GIT_INDEX_FILE="$victim/.git/index" bash "$selftest" > "$work/out" 2>&1 || true
	state > "$work/after"
	check "$selftest leaves the repository that runs it alone" 'cmp -s "$work/before" "$work/after"'
	cp "$work/before" "$work/after"
done < <(grep -lE '^git init|[[:space:]]git init ' tools/*-selftest.sh | grep -v hook-env-selftest)

# The hook runs each reader without git's variables for the hook (GIT_DIR, GIT_INDEX_FILE and the like).
check 'the hook clears git'"'"'s variables for its readers' 'grep -qE "^[[:space:]]+if ! env -u GIT_DIR -u GIT_INDEX_FILE -u GIT_WORK_TREE -u GIT_PREFIX " "$root/.githooks/pre-commit"'

exit "$fail"
