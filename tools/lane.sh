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
#   bash tools/lane.sh 2 reset          (the sites' leftover graphics and rate counts emptied, tools/lane-reset.sh)
set -euo pipefail
usage() {
	echo "Usage: bash tools/lane.sh <1|2|3> [--no-wait] <command…|reset>" >&2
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
# `lane.sh <n> reset`: the lane's sites emptied of the graphics and rate counts the suites pile up (D-2601), in the lane
# like any command.
if [ $# -eq 1 ] && [ "$1" = reset ]; then
	set -- bash "$(dirname "$0")/lane-reset.sh"
fi

case " ${CBUILD_LANES_HELD:-} " in
	*" $lane "*) exec "$@" ;; # already ours: the caller's lock covers it
esac

# The lane's ports in other hands (pipeline item 1, D-2600). A checkout's sites left up after its work landed hold the
# lane's ports with no lock at all, and the next checkout's start failed on "port is already allocated", or someone
# stopped them with a bare `docker stop`. So a command is refused while a container publishes one of the lane's ports
# (its two sites', and its MySQL's where the lane sets them) and is not this checkout's own site. The refusal names the
# checkout those sites mount, read from the container's plugin folder, and its own stop; a checkout that is gone is
# named with a stop by its compose project. It is asked before waiting on the lock, so a command never queues behind a
# lane another checkout's sites hold, and again once the lock is taken, for sites started while it waited. Docker
# not answering is taken as no containers. CBUILD_DOCKER is tools/lane-ports-selftest.sh's fake.
checkout="$(cd "$(dirname "$0")/.." && pwd -P)"
lane_ports=("$CBUILD_PORT" "$CBUILD_TESTS_PORT")
[ -z "${CBUILD_MYSQL_PORT:-}" ] || lane_ports+=("$CBUILD_MYSQL_PORT" "$CBUILD_TESTS_MYSQL_PORT")
plugin_folder=/var/www/html/wp-content/plugins/creative-skateboard-builder
# Docker's answer is split on |, which no name, project or port holds; a tab would collapse an empty project.
# held_elsewhere: says why, and succeeds, when another checkout's container, or no checkout's, holds one of the ports.
held_elsewhere() {
	local rows port id name project ports ids mount real seen=' ' held=1
	rows="$("${CBUILD_DOCKER:-docker}" ps --format '{{.ID}}|{{.Names}}|{{.Label "com.docker.compose.project"}}|{{.Ports}}' 2> /dev/null)" || return 1
	for port in "${lane_ports[@]}"; do
		while IFS='|' read -r id name project ports; do
			[ -n "$id" ] || continue
			case "$ports" in *":${port}->"*) ;; *) continue ;; esac
			case "$seen" in *" ${project:-$id} "*) continue ;; esac
			seen="${seen}${project:-$id} "
			mount=''
			if [ -n "$project" ]; then
				ids="$(awk -F'|' -v p="$project" '$3 == p { print $1 }' <<< "$rows")"
				# shellcheck disable=SC2086 # one container ID a word.
				mount="$("${CBUILD_DOCKER:-docker}" inspect --format "{{range .Mounts}}{{if eq .Destination \"${plugin_folder}\"}}{{println .Source}}{{end}}{{end}}" $ids 2> /dev/null | sed -n '/./{p;q;}')" || true
			fi
			if [ -z "$mount" ]; then
				echo "lane ${lane}: :${port} is held by container ${name}, which is no checkout's site. Stop it, or free the port, before using this lane." >&2
				held=0
				continue
			fi
			real="$(cd "$mount" 2> /dev/null && pwd -P || true)"
			[ "$real" != "$checkout" ] || continue
			if [ -n "$real" ]; then
				echo "lane ${lane}: :${port} is held by the sites of another checkout, ${real}. Stop them from there: (cd ${real} && bash tools/lane.sh ${lane} npm run env:stop)" >&2
			else
				echo "lane ${lane}: :${port} is held by the sites of ${mount}, a checkout that is gone. Stop its containers: docker stop \$(docker ps -q --filter label=com.docker.compose.project=${project})" >&2
			fi
			held=0
		done <<< "$rows"
	done
	return "$held"
}
# The lane's ports in one of OrbStack's Linux machines (D-4003). A machine's container that publishes a port is
# forwarded to this Mac's localhost ahead of the Mac's own container on that port, so a Linux lane's sites left up (from
# tools/linux-lane.sh) answered every Mac run in the same lane, which tested that machine's tree, not its checkout, for
# 14 hours. So a command is refused, naming the machine and its containers, while a running machine's container
# publishes one of the lane's ports, unless the command is tools/linux-lane.sh's own run in that machine
# (CBUILD_LINUX_LANE_RUN, the machine's name). No orb, or a machine not answering, is taken as no containers.
# CBUILD_LANE_ORB stands in for OrbStack's orb in the self-tests.
held_in_linux() {
	local orb machine rows port name ports names held=1
	read -r -a orb <<< "${CBUILD_LANE_ORB:-orb}"
	command -v "${orb[0]}" > /dev/null 2>&1 || return 1
	for machine in $("${orb[@]}" list -r -q 2> /dev/null || true); do
		[ "$machine" != "${CBUILD_LINUX_LANE_RUN:-}" ] || continue
		rows="$("${orb[@]}" run -m "$machine" docker ps --format '{{.Names}}|{{.Ports}}' 2> /dev/null)" || continue
		names=''
		for port in "${lane_ports[@]}"; do
			while IFS='|' read -r name ports; do
				[ -n "$name" ] || continue
				case "$ports" in *":${port}->"*) ;; *) continue ;; esac
				case " $names " in *" $name "*) ;; *) names="${names:+$names }$name" ;; esac
			done <<< "$rows"
		done
		[ -n "$names" ] || continue
		echo "lane ${lane}: OrbStack's Linux machine ${machine} holds the lane's ports with ${names}, which answer on this Mac ahead of its own sites. Stop them: orb run -m ${machine} docker stop ${names}" >&2
		held=0
	done
	return "$held"
}
if held_elsewhere; then exit 69; fi # EX_UNAVAILABLE
if held_in_linux; then exit 69; fi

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
# Only tools/lane-selftest.sh sets this: it holds the script between making its lock and writing its pid, the window in
# which a waiter that had seen an older lock with no pid used to remove this one (ALL-N-10).
[ -z "${CBUILD_LOCK_PID_PAUSE:-}" ] || sleep "$CBUILD_LOCK_PID_PAUSE"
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
# Sites another checkout started while this command waited for the lock.
if held_elsewhere || held_in_linux; then exit 69; fi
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
