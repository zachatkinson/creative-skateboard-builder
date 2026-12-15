#!/usr/bin/env bash
# The self-tests that make a repository or a worktree, and the pre-commit hook that runs them, leave the repository that
# runs them alone (D-1048). Git gives a hook GIT_DIR and GIT_INDEX_FILE; a self-test that inherited them ran its own
# git init, commits, branches and config on the checkout being committed, on 1 December 2026.
#
# Read, not run (D-1553): each self-test that calls git init, git clone or git worktree clears git's variables with the
# line below before its first such call, and the hook runs each reader without them. Running each such self-test a
# second time under a sacrificial GIT_DIR cost a third of composer gates, and missed the self-tests that add a worktree.
# CBUILD_HOOK_ENV_DIR points the check at another folder of self-tests, as the self-test of this one does.
set -euo pipefail
cd "$(dirname "$0")/.."
root="$PWD"
dir="${CBUILD_HOOK_ENV_DIR:-tools}"
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}
# shellcheck disable=SC2016 # The line is matched as it is written, not expanded.
unset_line='^[[:space:]]*unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES$'
# tools/lib/selftest.sh's selftest_repo runs git init, so a call to it makes a repository as the call itself does.
makes='(^|[[:space:];&|(`])(git([[:space:]]+-C[[:space:]]+[^[:space:]]+)?[[:space:]]+(init|clone|worktree)|selftest_repo)([[:space:]]|$)'
# The line of the first match of a pattern in a file outside its comments, or 0.
first() { awk -v re="$1" '!/^[[:space:]]*#/ && $0 ~ re { print FNR; found = 1; exit } END { if (!found) print 0 }' "$2"; }

count=0
for selftest in "$dir"/*-selftest.sh; do
	[ -f "$selftest" ] || continue
	case "$selftest" in */hook-env-selftest.sh) continue ;; esac
	made="$(first "$makes" "$selftest")"
	[ "$made" -gt 0 ] || continue
	cleared="$(first "$unset_line" "$selftest")"
	count=$((count + 1))
	check "$selftest clears git's variables before its first git init, clone or worktree (line ${made})" "[ ${cleared} -gt 0 ] && [ ${cleared} -lt ${made} ]"
done
check "the self-tests that make a repository or a worktree were found" "[ ${count} -gt 0 ]"

# The hook runs each reader without git's variables for the hook (GIT_DIR, GIT_INDEX_FILE and the like).
if [ -z "${CBUILD_HOOK_ENV_DIR:-}" ]; then
	check 'the hook clears git'"'"'s variables for its readers' 'grep -qE "^[[:space:]]+if ! env -u GIT_DIR -u GIT_INDEX_FILE -u GIT_WORK_TREE -u GIT_PREFIX " "$root/.githooks/pre-commit"'
fi

# The check itself, on self-tests it must refuse and one it must pass.
if [ -z "${CBUILD_HOOK_ENV_DIR:-}" ]; then
	probe="$(mktemp -d)"
	trap 'rm -rf "$probe"' EXIT
	line='unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES'
	# shellcheck disable=SC2329 # Called by check's eval.
	run() { CBUILD_HOOK_ENV_DIR="$probe" bash "$root/tools/hook-env-selftest.sh" > /dev/null 2>&1; }
	printf '#!/usr/bin/env bash\ngit init -q "$1"\n' > "$probe/bare-selftest.sh"
	check 'a self-test that makes a repository and never clears git'"'"'s variables is refused' '! run'
	printf '#!/usr/bin/env bash\ngit -C "$1" worktree add -q x\n%s\n' "$line" > "$probe/bare-selftest.sh"
	check 'and one that clears them only after its first git worktree' '! run'
	printf '#!/usr/bin/env bash\nsource tools/lib/selftest.sh\nselftest_repo\n%s\ngit clone -q "$1" x\n' "$line" > "$probe/bare-selftest.sh"
	check 'and one that makes its repository with tools/lib/selftest.sh'"'"'s selftest_repo before it clears them' '! run'
	printf '#!/usr/bin/env bash\n%s\ngit clone -q "$1" x\n' "$line" > "$probe/bare-selftest.sh"
	check 'and one that clears them first passes' 'run'
fi

exit "$fail"
