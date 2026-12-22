#!/usr/bin/env bash
# tools/lane.sh's lock (D-918), with no site started: every command runs `sleep`, `true` or a shell line.
# - a second command on a held lane, with --no-wait, refuses at once and names the holder's pid and command;
# - without it, it waits for the holder and then runs;
# - a dead holder's lock is taken over, and a live one's never is, whatever its age;
# - lanes 2 and 3 don't hold each other up;
# - a command already holding a lane runs `lane.sh` on it again without waiting on itself (verify.sh --split);
# - the command's exit code comes back, and the lock goes when it ends, by itself or by a TERM;
# - a TERM that comes before lane.sh has noted the command's PID still ends the command before the lock goes;
# - it holds when run inside a held lane, as /verify runs it;
# - two waiters that both find one dead holder's lock never both take the lane (B7).
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
export TMPDIR="$work"
# The locks' own folder, fixed whatever TMPDIR is, so a sandboxed shell's and a terminal's see each other's (the 1.9.0
# audit's ALL-H2-7, D-2329); here it is the throwaway one, never beside the real lanes'.
export CBUILD_LOCK_DIR="$work"
# Run from inside a held lane, as /verify runs it, its own commands would take that lane as theirs already.
unset CBUILD_LANES_HELD
# Docker answering with no containers: the real lanes' ports may be held by sites this test has nothing to do with,
# and the ports' own check is tools/lane-ports-selftest.sh's (D-2600).
export CBUILD_DOCKER=true
# And no OrbStack machine, whose containers lane.sh also reads (D-4003).
export CBUILD_LANE_ORB=false
holders=()
cleanup() {
	local p
	for p in "${holders[@]:-}"; do kill "$p" 2> /dev/null || true; done
	wait 2> /dev/null || true
	rm -rf "$work"
}
trap cleanup EXIT
held() { [ -d "$work/cbuild-lane-$1.lock" ]; }
until_held() { for _ in $(seq 50); do held "$1" && [ -s "$work/cbuild-lane-$1.lock/pid" ] && return 0; sleep 0.1; done; return 1; }

# A holder on lane 2.
bash tools/lane.sh 2 sleep 4 &
holders+=("$!")
until_held 2 || true
set +e
bash tools/lane.sh 2 --no-wait true > "$work/refused.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
refused=$?
set -e
check "--no-wait on a held lane refuses (exit 75)" '[ "$refused" = 75 ]'
check "the refusal names the holder's pid and command" 'grep -q "$(cat "$work/cbuild-lane-2.lock/pid")" "$work/refused.log" && grep -q "sleep 4" "$work/refused.log"'

# A shell with a TMPDIR of its own, as a sandboxed agent's, still sees the lane held (ALL-H2-7).
mkdir -p "$work/other-tmp"
set +e
TMPDIR="$work/other-tmp" bash tools/lane.sh 2 --no-wait true > "$work/other.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
other=$?
set -e
check "a shell with another TMPDIR sees the lane held (ALL-H2-7)" '[ "$other" = 75 ]'

# Lane 3 is not held by lane 2's holder.
# shellcheck disable=SC2034 # read by check's eval.
started=$SECONDS
bash tools/lane.sh 3 --no-wait true
check "lane 3 runs at once while lane 2 is held" '[ $(( SECONDS - started )) -lt 2 ]'

# Without --no-wait, the second waits and then runs.
# shellcheck disable=SC2034 # read by check's eval.
started=$SECONDS
bash tools/lane.sh 2 bash -c 'echo ran > "$TMPDIR/waited"' 2> "$work/waiting.log"
check "a second command waits for the holder, then runs" '[ -f "$work/waited" ] && [ $(( SECONDS - started )) -ge 2 ]'
check "the waiting command says whom it waits for" 'grep -q "waiting for process" "$work/waiting.log"'
check "the lock goes when its command ends" '! held 2'

# A dead holder's lock is taken over; a live one's is not, however old.
mkdir "$work/cbuild-lane-2.lock"
echo 999999 > "$work/cbuild-lane-2.lock/pid"
check "a dead holder's lock is taken over" 'bash tools/lane.sh 2 --no-wait true'
sleep 30 &
live=$!
holders+=("$live")
mkdir "$work/cbuild-lane-2.lock"
echo "$live" > "$work/cbuild-lane-2.lock/pid"
touch -t 202601010000 "$work/cbuild-lane-2.lock"
set +e
bash tools/lane.sh 2 --no-wait true 2> /dev/null
# shellcheck disable=SC2034 # read by check's eval.
old=$?
set -e
check "a live holder's lock is kept, however old" '[ "$old" = 75 ] && [ "$(cat "$work/cbuild-lane-2.lock/pid")" = "$live" ]'
kill "$live"
wait "$live" 2> /dev/null || true
rm -rf "$work/cbuild-lane-2.lock"

# Re-entry: a command holding lane 2 runs lane.sh 2 again without waiting on itself.
set +e
timeout 10 bash tools/lane.sh 2 bash tools/lane.sh 2 --no-wait true
# shellcheck disable=SC2034 # read by check's eval.
again=$?
set -e
check "a command holding a lane runs lane.sh on it again" '[ "$again" = 0 ]'

# The exit code, and a TERM.
set +e
bash tools/lane.sh 2 bash -c 'exit 7'
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "the command's exit code comes back" '[ "$code" = 7 ]'
# The command writes its own PID and becomes the sleep, so the check reads this run's sleep alone: another tree's
# self-test running beside this one has a `sleep 37` of its own (#223, D-1411). The TERM waits for the PID, so it
# reaches a command that has started.
sleeper="$work/sleeper.pid"
# shellcheck disable=SC2016 # expanded by the inner shell.
bash tools/lane.sh 2 bash -c 'echo "$$" > "$1"; exec sleep 37' lane-selftest "$sleeper" &
stopped=$!
until_held 2 || true
for _ in $(seq 50); do [ -s "$sleeper" ] && break; sleep 0.1; done
kill -TERM "$stopped"
wait "$stopped" 2> /dev/null || true
# shellcheck disable=SC2034 # read by check's eval.
slept="$(cat "$sleeper" 2> /dev/null || true)"
check "a TERM ends the command and frees the lane" '! held 2 && [ -n "$slept" ] && ! kill -0 "$slept" 2> /dev/null'

# A TERM between the command's start and its PID being noted (D-1412): the pause holds lane.sh in that window, and the
# TERM must still end the command, never leave it running with the lane freed.
early="$work/early.pid"
# shellcheck disable=SC2016 # expanded by the inner shell.
CBUILD_LANE_PAUSE=2 bash tools/lane.sh 2 bash -c 'echo "$$" > "$1"; exec sleep 38' lane-selftest "$early" &
stopped=$!
for _ in $(seq 50); do [ -s "$early" ] && break; sleep 0.1; done
kill -TERM "$stopped"
# Ten seconds at most, well short of the sleep's 38: a TERM held and never acted on would otherwise pass by waiting
# the command out.
for _ in $(seq 100); do kill -0 "$stopped" 2> /dev/null || break; sleep 0.1; done
# shellcheck disable=SC2034 # read by check's eval.
started="$(cat "$early" 2> /dev/null || true)"
check "a TERM before the command's PID is noted still ends it, then frees the lane" '! kill -0 "$stopped" 2> /dev/null && ! held 2 && [ -n "$started" ] && ! kill -0 "$started" 2> /dev/null'
# What a failed case left running, this run's own alone.
[ -z "$started" ] || kill "$started" 2> /dev/null || true
wait "$stopped" 2> /dev/null || true

# B7 (D-1525): two waiters that both judge one dead holder gone, the second held in that window until the first has
# taken the lane, never both hold it. Each
# notes its start and end; held one after the other, the notes never interleave.
mkdir "$work/cbuild-lane-2.lock"
echo 999999 > "$work/cbuild-lane-2.lock/pid"
race="$work/race.log"
racers=()
for n in 1 2; do
	# shellcheck disable=SC2016 # expanded by the inner shell.
	CBUILD_LOCK_PAUSE="$n" bash tools/lane.sh 2 bash -c 'echo "start $1" >> "$2"; sleep 3; echo "end $1" >> "$2"' lane-selftest "$n" "$race" 2> /dev/null &
	racers+=("$!")
done
for p in "${racers[@]}"; do wait "$p" 2> /dev/null || true; done
check "two waiters on one dead holder's lock take the lane one after the other (B7)" "awk 'NR % 2 == 1 { if (\$1 != \"start\") bad = 1; who = \$2 } NR % 2 == 0 { if (\$1 != \"end\" || \$2 != who) bad = 1 } END { exit bad || NR != 4 }' '$race'"
check "and the lock goes when both end" '! held 2 && [ ! -d "$work/cbuild-lane-2.lock.breaking" ]'

# ALL-N-10 (D-2865): a lock left with no pid, and two waiters that both judge it so. The first clears it and makes its
# own; the pause holds it there, its pid not yet written, while the second comes to clear "the lock with no pid" it saw.
# That is the first's fresh lock now, and it must be left: never both hold the lane.
mkdir "$work/cbuild-lane-2.lock"
touch -t 202601010000 "$work/cbuild-lane-2.lock"
race="$work/pidless.log"
racers=()
# shellcheck disable=SC2016 # expanded by the inner shell.
CBUILD_LOCK_PAUSE=1 CBUILD_LOCK_PID_PAUSE=4 bash tools/lane.sh 2 bash -c 'echo "start $1" >> "$2"; sleep 3; echo "end $1" >> "$2"' lane-selftest 1 "$race" 2> /dev/null &
racers+=("$!")
# shellcheck disable=SC2016 # expanded by the inner shell.
CBUILD_LOCK_PAUSE=3 bash tools/lane.sh 2 bash -c 'echo "start $1" >> "$2"; sleep 3; echo "end $1" >> "$2"' lane-selftest 2 "$race" 2> /dev/null &
racers+=("$!")
for p in "${racers[@]}"; do wait "$p" 2> /dev/null || true; done
check "an old lock with no pid is taken over, and a fresh one is its maker's: two waiters take the lane one after the other (ALL-N-10)" "awk 'NR % 2 == 1 { if (\$1 != \"start\") bad = 1; who = \$2 } NR % 2 == 0 { if (\$1 != \"end\" || \$2 != who) bad = 1 } END { exit bad || NR != 4 }' '$race'"
check "and the lock goes when both end" '! held 2 && [ ! -d "$work/cbuild-lane-2.lock.breaking" ]'

# The ports are still the lane's.
check "the lane still sets its ports" '[ "$(bash tools/lane.sh 3 bash -c "echo \$CBUILD_PORT \$CBUILD_TESTS_PORT")" = "8902 8903" ]'

[ "$fail" -eq 0 ] && echo "lane.sh: every case holds." || exit 1
