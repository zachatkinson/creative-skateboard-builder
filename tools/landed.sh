#!/usr/bin/env bash
# Sourced, not run: what the cleanup tools share (D-1047, D-2720 to D-2725). tools/worktree-done.sh, tools/land-done.sh,
# tools/release-tidy.sh and tools/tidy.sh read "landed" the one way, here.

# unlanded <checkout> <rev> <ref>...: the subject of each commit on <rev> that is on none of the refs, one a line. A
# commit counts by its subject, so one that landed as a cherry-pick or through a lane's merge counts as landed.
unlanded() {
	local dir="$1" rev="$2" landed
	shift 2
	landed="$(git -C "$dir" log "$@" --format=%s)"
	git -C "$dir" log --format=%s "$rev" --not "$@" | while IFS= read -r subject; do
		grep -qxF -- "$subject" <<< "$landed" || printf '%s\n' "$subject"
	done
}

# clear_acls <folder>: on macOS, every ACL under the folder removed, so nothing in it refuses to be deleted. Firefox's
# scratch home (CFFIXED_USER_HOME, tmp/firefox-home-*) gets "group:everyone deny delete" on Library and Downloads, which
# stopped `git worktree remove` and `rm -rf` alike. Linux's chmod has no -N, and sets no such ACL.
clear_acls() {
	if [ "$(uname -s)" = Darwin ] && [ -e "$1" ]; then
		chmod -RN "$1" 2> /dev/null || true
	fi
}

# main_checkout <checkout>: the main checkout's path, the first of `git worktree list`.
main_checkout() {
	git -C "$1" worktree list --porcelain | sed -n '1s/^worktree //p'
}
