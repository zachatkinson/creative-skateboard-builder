#!/usr/bin/env bash
# Runs a command in a lane: a checkout's own pair of wp-env sites on its own ports, so a second or third checkout (a git
# worktree) can run the whole /verify, integration suite, Plugin Check and browsers included, beside the first.
#
#   bash tools/lane.sh <1|2|3> [--no-wait] <command…>
#
#   lane   browser site   integration site   their MySQL
#   1      :8898          :8899              Docker's choice, as with no lane at all
#   2      :8900          :8901              :8910 and :8911
#   3      :8902          :8903              :8912 and :8913
#
# The lane sets CBUILD_PORT and CBUILD_TESTS_PORT (tools/ports.sh), which every script, Playwright and Lighthouse read,
# and CBUILD_MYSQL_PORT and CBUILD_TESTS_MYSQL_PORT, which tools/wp-env.sh gives wp-env when it starts the sites.
# Auxiliary ports stay in 8910 to 8919, so 8902 and 8903 are free for lane 3's sites. wp-env names a site by its config
# file's path, so a lane is a checkout: start, use and stop a checkout's sites in one lane (tools/wp-env.sh refuses to
# move them).
#
#   bash tools/lane.sh 2 npm run env:start
#   bash tools/lane.sh 2 composer test:integration -- --filter PictureFilesTest
#   bash tools/lane.sh 2 npx playwright test --project=chromium-desktop
#   bash tools/lane.sh 2 npm run env:stop
set -euo pipefail
usage() {
	echo "Usage: bash tools/lane.sh <1|2|3> [--no-wait] <command…>" >&2
	exit 2
}
[ $# -ge 2 ] || usage
lane="$1"
case "$1" in
	1) CBUILD_PORT=8898 ;;
	2) CBUILD_PORT=8900 CBUILD_MYSQL_PORT=8910 ;;
	3) CBUILD_PORT=8902 CBUILD_MYSQL_PORT=8912 ;;
	*) usage ;;
esac
shift
CBUILD_TESTS_PORT="$(( CBUILD_PORT + 1 ))"
export CBUILD_PORT CBUILD_TESTS_PORT
if [ -n "${CBUILD_MYSQL_PORT:-}" ]; then
	CBUILD_TESTS_MYSQL_PORT="$(( CBUILD_MYSQL_PORT + 1 ))"
	export CBUILD_MYSQL_PORT CBUILD_TESTS_MYSQL_PORT
else
	unset CBUILD_MYSQL_PORT CBUILD_TESTS_MYSQL_PORT
fi

# The lane's lock (D-918). A lane is a pair of ports on this machine, whatever checkout uses it, so its lock is
# machine-wide, beside verify.sh's (D-567): ${CBUILD_LOCK_DIR:-/tmp}/cbuild-lane-<n>.lock, a directory made with mkdir (macOS has no
# flock), holding the holder's pid and command (tools/lock.sh). A second command on a held lane waits, or with --no-wait
# refuses at once and names the holder. A lock is stale only when its pid is gone, never by its age (D-550), and is
# cleared under a clearer's lock, so two waiters that saw one dead holder never both take the lane (B7, D-1525). A
# command that already holds the lane (CBUILD_LANES_HELD) runs inside it without waiting on itself.
wait_for_it=1
if [ "${1:-}" = --no-wait ]; then
	wait_for_it=0
	shift
fi
[ $# -ge 1 ] || usage

case " ${CBUILD_LANES_HELD:-} " in
	*" $lane "*) exec "$@" ;; # already ours: the caller's lock covers it
esac

# shellcheck source=tools/lock.sh
source "$(dirname "$0")/lock.sh"
lock="${lock_dir}/cbuild-lane-${lane}.lock"
said=0
until mkdir "$lock" 2> /dev/null; do
	holder="$(lock_holder "$lock")"
	if [ -n "$holder" ] && kill -0 "$holder" 2> /dev/null; then
		if [ "$wait_for_it" -eq 0 ]; then
			echo "lane ${lane} is held by process ${holder}: $(cat "$lock/command" 2> /dev/null || echo '?'). Wait for it, or run without --no-wait to queue." >&2
			exit 75 # EX_TEMPFAIL
		fi
		if [ "$said" -eq 0 ]; then
			echo "lane ${lane}: waiting for process ${holder} ($(cat "$lock/command" 2> /dev/null || echo '?'))" >&2
			said=1
		fi
		sleep 2
		continue
	fi
	# Its holder is gone, or it is half made (no pid yet): a dead holder's lock is taken over. A half-made lock is
	# left a moment for its maker to finish writing its pid.
	if [ -z "$holder" ]; then
		sleep 1
		[ -n "$(lock_holder "$lock")" ] && continue
	fi
	# Only tools/lane-selftest.sh sets this: it holds two waiters between judging the holder gone and clearing its
	# lock, the window in which both used to take the lane (B7).
	[ -z "${CBUILD_LOCK_PAUSE:-}" ] || sleep "$CBUILD_LOCK_PAUSE"
	lock_clear "$lock" "$holder"
done
echo "$$" > "$lock/pid"
printf '%s\n' "$*" > "$lock/command"
export CBUILD_LANES_HELD="${CBUILD_LANES_HELD:-} $lane"

child=''
stopping=0
# shellcheck disable=SC2329 # called by the traps below.
release() { rm -rf "$lock"; }
# Ends the command, waits for it, and frees the lane.
stop() {
	if [ -n "$child" ]; then
		kill -TERM "$child" 2> /dev/null || true
		wait "$child" 2> /dev/null || true
	fi
	release
	exit 143
}
# A TERM or INT. Bash runs a trap between two commands, so one can come after the command has started and before its
# PID is noted: then the stop is held, and acted on once the PID is (D-1412). Freeing the lane at once would leave the
# command running in a lane that looks free.
# shellcheck disable=SC2329 # called by the traps below.
forward() {
	stopping=1
	[ -z "$child" ] || stop
}
trap forward INT TERM
trap release EXIT
# A stop before the command starts: it never starts.
[ "$stopping" -eq 0 ] || stop
# In the background so a TERM to this script reaches the command and still releases the lane; `<&0` keeps the
# caller's input, which a background command in a script would otherwise lose to /dev/null.
"$@" <&0 &
# Only tools/lane-selftest.sh sets this: it holds the script where a TERM finds the command started and its PID not yet
# noted, so the case for that window hits it every time (D-1412).
[ -z "${CBUILD_LANE_PAUSE:-}" ] || sleep "$CBUILD_LANE_PAUSE"
child=$!
# A stop that came while the PID was not yet noted.
[ "$stopping" -eq 0 ] || stop
set +e
wait "$child"
code=$?
set -e
exit "$code"
