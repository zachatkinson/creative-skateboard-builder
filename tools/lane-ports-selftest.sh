#!/usr/bin/env bash
# tools/lane.sh's port check (pipeline item 1, D-2600), with Docker answered by a fake (CBUILD_DOCKER) and no site
# started: a lane whose ports another checkout's containers publish is refused, lock or no lock.
# - a lane's browser, integration or MySQL port held by another checkout's sites refuses the command, which never runs,
#   and the refusal names that checkout and its own stop command;
# - it refuses at once while that checkout's command holds the lane's lock, rather than waiting for it;
# - a checkout that is gone is named with a stop by its containers' project;
# - a container that is no checkout's site is named;
# - a container in one of OrbStack's running Linux machines on the lane's ports refuses it, naming the machine, its
#   containers and their stop, unless the command is tools/linux-lane.sh's own run in that machine (D-4003);
# - the checkout's own sites, another lane's ports, a port that only ends in the lane's, and no Docker at all let it run.
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
here="$(pwd -P)"
export CBUILD_LOCK_DIR="$work"
unset CBUILD_LANES_HELD
holders=()
cleanup() {
	local p
	for p in "${holders[@]:-}"; do kill "$p" 2> /dev/null || true; done
	wait 2> /dev/null || true
	rm -rf "$work"
}
trap cleanup EXIT

# The fake: `ps` prints $work/docker/ps (ID, name, compose project and ports, split on |, as lane.sh asks for them);
# `inspect` prints each container's plugin mount from $work/docker/mount-<id>.
mkdir -p "$work/docker" "$work/other-checkout"
other="$(cd "$work/other-checkout" && pwd -P)"
cat > "$work/docker/docker" << 'FAKE'
#!/usr/bin/env bash
dir="$(dirname "$0")"
case "$1" in
	ps) cat "$dir/ps" 2> /dev/null || true ;;
	inspect)
		shift
		while [ $# -gt 0 ]; do
			case "$1" in
				--format | -f) shift ;;
				*) cat "$dir/mount-$1" 2> /dev/null || true ;;
			esac
			shift
		done
		;;
	*) exit 1 ;;
esac
FAKE
chmod +x "$work/docker/docker"
export CBUILD_DOCKER="$work/docker/docker"
bar='|'
# The fake orb (D-4003): `list` prints $work/orb/machines, and `run -m <machine> docker ps` that machine's
# $work/orb/ps-<machine> (name and ports, split on |). No machine until a case writes one.
mkdir -p "$work/orb"
cat > "$work/orb/orb" << 'FAKE'
#!/usr/bin/env bash
dir="$(dirname "$0")"
case "$1" in
	list) cat "$dir/machines" 2> /dev/null || true ;;
	run) cat "$dir/ps-$3" 2> /dev/null || true ;;
	*) exit 1 ;;
esac
FAKE
chmod +x "$work/orb/orb"
export CBUILD_LANE_ORB="$work/orb/orb"
# site <project> <checkout> <web port> <tests port> <mysql port>: a checkout's pair of sites, as wp-env names them.
site() {
	{
		echo "${1}w${bar}${1}-wordpress-1${bar}${1}${bar}0.0.0.0:${3}->80/tcp, [::]:${3}->80/tcp"
		echo "${1}c${bar}${1}-cli-1${bar}${1}${bar}"
		echo "${1}t${bar}${1}-tests-wordpress-1${bar}${1}${bar}0.0.0.0:${4}->80/tcp"
		[ -z "$5" ] || echo "${1}m${bar}${1}-mysql-1${bar}${1}${bar}0.0.0.0:${5}->3306/tcp"
	} >> "$work/docker/ps"
	echo "$2" > "$work/docker/mount-${1}w"
	echo "$2" > "$work/docker/mount-${1}c"
	echo "$2" > "$work/docker/mount-${1}t"
}
reset_docker() { rm -f "$work/docker/ps" "$work/docker"/mount-*; }
ran="$work/ran"
# run <lane> [args…]: lane.sh with a command that notes it ran; the exit code in $code, stderr in $work/err.
run() {
	rm -f "$ran"
	set +e
	bash tools/lane.sh "$@" bash -c 'touch "$1"' lane-ports-selftest "$ran" 2> "$work/err"
	# shellcheck disable=SC2034 # read by check's eval.
	code=$?
	set -e
}

# Another checkout's sites on lane 2's ports, with no lock: refused, named, its stop given.
site wp-env-other-1a2b "$other" 8900 8901 8910
run 2
check "another checkout's sites on the lane's ports refuse the command (exit 69)" '[ "$code" = 69 ] && [ ! -e "$ran" ]'
check "the refusal names that checkout" 'grep -qF "$other" "$work/err"'
check "and points to its own stop" 'grep -qF "cd $other && bash tools/lane.sh 2 npm run env:stop" "$work/err"'
check "and frees the lane's lock" '[ ! -d "$work/cbuild-lane-2.lock" ]'

# The same with that checkout's command holding the lane's lock: refused at once, not after waiting.
sleep 30 &
live=$!
holders+=("$live")
mkdir "$work/cbuild-lane-2.lock"
echo "$live" > "$work/cbuild-lane-2.lock/pid"
echo "npx playwright test" > "$work/cbuild-lane-2.lock/command"
# shellcheck disable=SC2034 # read by check's eval.
started=$SECONDS
run 2
check "with the lane's lock held, it refuses at once rather than wait" '[ "$code" = 69 ] && [ $(( SECONDS - started )) -lt 5 ] && grep -qF "$other" "$work/err"'
check "and leaves the holder's lock alone" '[ "$(cat "$work/cbuild-lane-2.lock/pid")" = "$live" ]'
kill "$live" 2> /dev/null || true
wait "$live" 2> /dev/null || true
rm -rf "$work/cbuild-lane-2.lock"

# Only the integration site's port, or only MySQL's.
reset_docker
site wp-env-other-1a2b "$other" 18900 8901 ''
run 2
check "the integration site's port alone refuses it" '[ "$code" = 69 ] && grep -qF ":8901" "$work/err"'
reset_docker
echo "dbm${bar}wp-env-other-1a2b-mysql-1${bar}wp-env-other-1a2b${bar}0.0.0.0:8911->3306/tcp" > "$work/docker/ps"
echo "dbw${bar}wp-env-other-1a2b-wordpress-1${bar}wp-env-other-1a2b${bar}" >> "$work/docker/ps"
echo "$other" > "$work/docker/mount-dbw"
run 2
check "a MySQL port alone refuses it, named by its site's checkout" '[ "$code" = 69 ] && grep -qF "$other" "$work/err"'

# A checkout that is gone: named, and stopped by its project.
reset_docker
site wp-env-gone-9f9f "$work/removed-worktree" 8902 8903 8912
run 3
check "a gone checkout's sites refuse it" '[ "$code" = 69 ] && grep -qF "$work/removed-worktree" "$work/err"'
check "and it is stopped by its containers' project" 'grep -qF "label=com.docker.compose.project=wp-env-gone-9f9f" "$work/err"'

# A container that is no checkout's site.
reset_docker
echo "x1${bar}somebody-else${bar}${bar}0.0.0.0:8898->8080/tcp" > "$work/docker/ps"
run 1
check "a container that is no checkout's site refuses it, by name" '[ "$code" = 69 ] && grep -qF "somebody-else" "$work/err"'

# OrbStack's Linux machines (D-4003): a running machine's container on the lane's ports answers on the Mac ahead of the
# Mac's own sites, so it refuses the command, named with the machine and its stop, unless the command is
# tools/linux-lane.sh's own run in that machine.
reset_docker
printf 'cbuild-ci\ncbuild-ci-arm64\n' > "$work/orb/machines"
echo "wp-env-lane2-ab12-wordpress-1${bar}0.0.0.0:8900->80/tcp, [::]:8900->80/tcp" > "$work/orb/ps-cbuild-ci"
echo "wp-env-lane2-ab12-mysql-1${bar}0.0.0.0:8910->3306/tcp" >> "$work/orb/ps-cbuild-ci"
run 2
check "a Linux machine's sites on the lane's ports refuse the command (exit 69)" '[ "$code" = 69 ] && [ ! -e "$ran" ]'
check "the refusal names the machine and each of its containers" 'grep -qF "machine cbuild-ci holds" "$work/err" && grep -qF "wp-env-lane2-ab12-wordpress-1" "$work/err" && grep -qF "wp-env-lane2-ab12-mysql-1" "$work/err"'
check "and gives their stop" 'grep -qF "orb run -m cbuild-ci docker stop wp-env-lane2-ab12-wordpress-1 wp-env-lane2-ab12-mysql-1" "$work/err"'
CBUILD_LINUX_LANE_RUN=cbuild-ci run 2
check "the Linux lane's own run in that machine lets it run" '[ "$code" = 0 ] && [ -e "$ran" ]'
CBUILD_LINUX_LANE_RUN=cbuild-ci-arm64 run 2
check "a run in another machine is still refused" '[ "$code" = 69 ] && grep -qF "machine cbuild-ci holds" "$work/err"'
run 3
check "a Linux machine's sites on another lane's ports let it run" '[ "$code" = 0 ] && [ -e "$ran" ]'
CBUILD_LANE_ORB=/no/such/orb run 2
check "no orb lets it run" '[ "$code" = 0 ] && [ -e "$ran" ]'
rm -f "$work/orb/machines" "$work/orb"/ps-*

# What lets it run.
reset_docker
site wp-env-this-0000 "$here" 8900 8901 8910
run 2
check "this checkout's own sites let it run" '[ "$code" = 0 ] && [ -e "$ran" ]'
reset_docker
site wp-env-other-1a2b "$other" 8900 8901 8910
run 3
check "another lane's ports let it run" '[ "$code" = 0 ] && [ -e "$ran" ]'
reset_docker
site wp-env-other-1a2b "$other" 18898 18899 ''
run 1
check "a port that only ends in the lane's lets it run" '[ "$code" = 0 ] && [ -e "$ran" ]'
reset_docker
site wp-env-other-1a2b "$other" 8900 8901 8910
CBUILD_DOCKER=false run 2
check "no Docker answering lets it run" '[ "$code" = 0 ] && [ -e "$ran" ]'

# The 1.11.0 audit's ALL-I-7 (D-3353): tools/ports.sh's lane_of_port, which verify.sh, handback.sh and full-set.sh read,
# is lane.sh's table backwards, so the two cannot drift apart.
: > "$work/docker/ps"
for n in 1 2 3; do
	check "lane_of_port names lane $n from the port lane.sh gives it (ALL-I-7)" \
		"[ \"\$(bash tools/lane.sh $n bash -c 'source tools/ports.sh; lane_of_port \"\$CBUILD_PORT\"' 2> /dev/null)\" = $n ]"
done
check "and nothing for a port no lane's (ALL-I-7)" "[ -z \"\$(bash -c 'source tools/ports.sh; lane_of_port 8899')\" ]"

[ "$fail" -eq 0 ] && echo "lane.sh's ports: every case holds." || exit 1
