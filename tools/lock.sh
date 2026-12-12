#!/usr/bin/env bash
# Sourced, not run: the shell's locks, a lane's (tools/lane.sh, D-918) and a /verify run's (tools/verify.sh, D-567). A
# lock is a directory made with mkdir (macOS has no flock), holding its holder's pid. A lock is stale only when its
# holder is gone, never by its age (D-550).
#
# A stale lock is cleared under a clearer's lock of its own, <lock>.breaking, and only while it still holds the holder
# judged gone, as tests/e2e/support/lock.ts does (#172). Two waiters that both saw one dead holder used to each
# `rm -rf` the lock and make it again: the second removed the first's fresh lock, and both held the lane (B7, D-1525).

# The locks' folder: /tmp, whatever TMPDIR says, since each macOS session, and a sandboxed shell, has a TMPDIR of its
# own, and a lane locked under one was free under another (the 1.9.0 audit's ALL-H2-7, D-2329). CBUILD_LOCK_DIR moves
# it, for the selftests' throwaway folders.
# shellcheck disable=SC2034 # read by the scripts that source this file.
lock_dir="${CBUILD_LOCK_DIR:-/tmp}"

# lock_holder <dir>: the pid its holder wrote, or nothing.
lock_holder() {
	cat "$1/pid" 2> /dev/null || true
}

# lock_clear <dir> <seen>: removes the lock if its holder is still the one judged gone ('' for none written) and is not
# running. Another clearer at work is left to it; one that died at it, its lock a minute old, is taken over. A lock
# with no pid is removed only once it is over a minute old: its maker writes the pid straight after making it, so a
# fresh one is a lock being made, not the pidless one a waiter saw before another waiter cleared that and made its own
# (ALL-N-10, D-2865). A lock left pidless by a maker that died there is so taken over a minute or two late.
lock_clear() {
	local dir="$1" seen="$2" clearing="$1.breaking" now
	if ! mkdir "$clearing" 2> /dev/null; then
		if [ -n "$(find "$clearing" -maxdepth 0 -mmin +1 2> /dev/null)" ]; then
			rm -rf "$clearing"
		fi
		return 0
	fi
	now="$(lock_holder "$dir")"
	if [ "$now" = "$seen" ]; then
		if [ -z "$now" ]; then
			[ -z "$(find "$dir" -maxdepth 0 -mmin +1 2> /dev/null)" ] || rm -rf "$dir"
		elif ! kill -0 "$now" 2> /dev/null; then
			rm -rf "$dir"
		fi
	fi
	rm -rf "$clearing"
}
