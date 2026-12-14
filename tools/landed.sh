#!/usr/bin/env bash
# Sourced, not run: what the cleanup tools share (D-1047, D-2720 to D-2725). tools/worktree-done.sh, tools/land-done.sh,
# tools/release-tidy.sh and tools/tidy.sh read "landed" the one way, here.

# unlanded <checkout> <rev> <ref>...: the subject of each commit on <rev> that is on none of the refs, one a line. A
# commit counts by its subject, so one that landed as a cherry-pick or through a lane's merge counts as landed. A
# subject more than one landed commit carries, as tools/land-i18n.sh's fixed one, says nothing by itself: such a commit
# counts only when one of them made the very change it makes (CI-5, D-2865).
unlanded() {
	local dir="$1" rev="$2" landed sha subject
	shift 2
	landed="$(git -C "$dir" log "$@" --format=%s)"
	while read -r sha subject; do
		if ! grep -qxF -- "$subject" <<< "$landed"; then
			printf '%s\n' "$subject"
		elif [ "$(grep -cxF -- "$subject" <<< "$landed")" -gt 1 ] && ! same_change "$dir" "$sha" "$subject" "$@"; then
			printf '%s\n' "$subject"
		fi
	done < <(git -C "$dir" log --format='%H %s' "$rev" --not "$@")
}

# same_change <checkout> <commit> <subject> <ref>...: whether a commit on the refs with that subject makes the change
# the commit makes, by git's patch id. A commit with no change of its own, an empty one or a merge, has none to lose.
same_change() {
	local dir="$1" mine theirs sha subject
	mine="$(git -C "$dir" show "$2" | git patch-id --stable | cut -d' ' -f1)"
	[ -n "$mine" ] || return 0
	subject="$3"
	shift 3
	while read -r sha; do
		theirs="$(git -C "$dir" show "$sha" | git patch-id --stable | cut -d' ' -f1)"
		[ "$theirs" != "$mine" ] || return 0
	done < <(git -C "$dir" log "$@" --format='%H %s' | awk -v subject="$subject" '{ sha = $1; sub(/^[^ ]+ /, ""); if ($0 == subject) print sha }')
	return 1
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
