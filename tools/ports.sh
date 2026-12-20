#!/usr/bin/env bash
# Sourced, not run: the two wp-env sites' ports, the one place a script reads them. CBUILD_PORT is the browser site's
# (.wp-env.json) and CBUILD_TESTS_PORT the integration site's (.wp-env.tests.json); unset, they are the files' own 8898
# and 8899, so nothing changes in CI or in the first checkout. tools/lane.sh sets both for a second or third checkout's
# pair (8900 and 8901, 8902 and 8903), with their MySQL ports from 8910 (tools/wp-env.sh).
CBUILD_PORT="${CBUILD_PORT:-8898}"
CBUILD_TESTS_PORT="${CBUILD_TESTS_PORT:-8899}"
export CBUILD_PORT CBUILD_TESTS_PORT

# lane_of_port <port>: the lane whose browser site the port is, as tools/lane.sh sets it, or nothing for a port no
# lane's. verify.sh, handback.sh and full-set.sh each kept a copy of the table (the 1.11.0 audit's ALL-I-7, D-3353).
lane_of_port() {
	case "$1" in
		8898) echo 1 ;;
		8900) echo 2 ;;
		8902) echo 3 ;;
		*) ;;
	esac
}

# sites_down: which of the lane's two sites is down, in words, or nothing when both answer (B1, D-1522). verify.sh
# reads it before its site steps, and tools/handback.sh before its own, which fail while it says anything (D-3776).
sites_down() {
	local said=''
	curl -sf "http://localhost:${CBUILD_PORT}/" > /dev/null || said="the browser site on :${CBUILD_PORT}"
	if ! curl -sf "http://localhost:${CBUILD_TESTS_PORT}/" > /dev/null; then
		said="${said:+${said} and }the integration site on :${CBUILD_TESTS_PORT}"
	fi
	printf '%s' "$said"
}

# in_own_lane <script> <args…>: the script made again inside the lane its ports are, unless the run already holds that
# lane or the ports are no lane's, so a bare run on lane 1 holds the lane's lock too (B6, D-567, D-918, D-1525). It
# returns only when the run goes on here.
in_own_lane() {
	local lane
	lane="$(lane_of_port "$CBUILD_PORT")"
	[ -n "$lane" ] || return 0
	case " ${CBUILD_LANES_HELD:-} " in
		*" $lane "*) return 0 ;;
		*) exec bash tools/lane.sh "$lane" --no-wait bash "$@" ;;
	esac
}

# refuse_other_lane_sites [<command…>]: exits 1 when this checkout's sites already run on ports other than this run's,
# which wp-env would move, and says so; given the command, it names the lane the sites run in and that command in it.
# tools/wp-env.sh asks before a start or clean, and tools/handback.sh before its first step, so a wrong lane fails in
# seconds, not after the static steps (D-3695). CBUILD_DOCKER stands in for Docker in the self-tests.
refuse_other_lane_sites() {
	local docker here container published lane
	read -r -a docker <<< "${CBUILD_DOCKER:-docker}"
	here="$(pwd)"
	for container in $("${docker[@]}" ps -q --filter label=com.docker.compose.service=wordpress 2> /dev/null); do
		"${docker[@]}" inspect "$container" --format '{{range .Mounts}}{{println .Source}}{{end}}' | grep -x "$here" > /dev/null || continue
		published="$({ "${docker[@]}" port "$container" 80/tcp 2> /dev/null || true; } | sed -n 's/.*:\([0-9][0-9]*\)$/\1/p' | sed -n 1p)"
		if [ -n "$published" ] && [ "$published" != "$CBUILD_PORT" ] && [ "$published" != "$CBUILD_TESTS_PORT" ]; then
			echo "This checkout's sites already run on :$published, not :$CBUILD_PORT and :$CBUILD_TESTS_PORT. Run it with the lane they were started in, or stop them first." >&2
			lane="$(lane_of_port "$published")"
			if [ "$#" -gt 0 ] && [ -n "$lane" ]; then
				echo "Run: bash tools/lane.sh $lane $*" >&2
			fi
			exit 1
		fi
	done
}

# tests_cli_container: the id of this run's integration site's cli container, found by the port the site publishes
# (CBUILD_TESTS_PORT) and that container's compose project; nothing when the site is not up. CBUILD_DOCKER stands in for
# Docker in the self-tests.
tests_cli_container() {
	local docker site project
	read -r -a docker <<< "${CBUILD_DOCKER:-docker}"
	site="$("${docker[@]}" ps -q --filter "publish=${CBUILD_TESTS_PORT}" --filter label=com.docker.compose.service=wordpress 2> /dev/null | sed -n 1p || true)"
	[ -n "$site" ] || return 0
	project="$("${docker[@]}" inspect "$site" --format '{{index .Config.Labels "com.docker.compose.project"}}' 2> /dev/null || true)"
	[ -n "$project" ] || return 0
	"${docker[@]}" ps -q --filter "label=com.docker.compose.project=${project}" --filter label=com.docker.compose.service=cli 2> /dev/null | sed -n 1p || true
}

# stop_phpunit [<why>]: stops the suite's PHPUnit inside the lane's integration container, the process a stopped client
# leaves running (D-3689): its set_up() goes on truncating tables under the next run. The container has no pkill, so
# pgrep finds the processes and kill stops them. With <why>, the line says why; it prints nothing when none runs.
# D-567's trap in tools/verify.sh and tools/integration.sh's own call this one function.
stop_phpunit() {
	local docker cli pids
	read -r -a docker <<< "${CBUILD_DOCKER:-docker}"
	cli="$(tests_cli_container)"
	[ -n "$cli" ] || return 0
	pids="$("${docker[@]}" exec "$cli" pgrep -f '[t]ools/integration/vendor/bin/phpunit' 2> /dev/null | tr '\n' ' ' || true)"
	[ -n "${pids// /}" ] || return 0
	# shellcheck disable=SC2086 # the pids are words.
	"${docker[@]}" exec "$cli" kill $pids > /dev/null 2>&1 || true
	echo "Stopped PHPUnit (${pids% }) ${1:-left running in the integration container}." >&2
}
