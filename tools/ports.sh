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
