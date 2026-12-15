# A self-test's scaffold, sourced at its top: the repository's root in $root, a scratch folder in $work removed on
# exit, $fail and check() to count each case, and selftest_repo(), which makes the throwaway repository a case runs
# in. Sourced, it runs in the self-test's own shell, so its `cd`, `trap` and variables are the self-test's. The
# self-test clears git's variables itself, before it sources this, where tools/hook-env-selftest.sh reads it (D-1553).
# shellcheck shell=bash
# The self-test reads $root, $fail and $repo, which this sets.
# shellcheck disable=SC2034

cd "$(dirname "$0")/.." || exit 1
root="$PWD"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fail=0

# One case: its name, and the shell test that must hold.
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}

# The throwaway repository, $work/repo on main, entered, committing as the self-test and signing nothing.
selftest_repo() {
	repo="$work/repo"
	git init -q -b main "$repo"
	cd "$repo" || return 1
	git config user.email selftest@example.com
	git config user.name selftest
	git config commit.gpgsign false
}
