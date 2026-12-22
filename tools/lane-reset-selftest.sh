#!/usr/bin/env bash
# `bash tools/lane.sh <n> reset` (pipeline item 3, D-2601), with wp-env answered by a fake (CBUILD_WP_ENV_COMMAND) and
# no site started. tests/Integration/LaneResetTest.php holds what tools/lane-reset.php does on a site.
# - it runs tools/lane-reset.php with `wp eval-file` on the lane's browser site and on its integration site;
# - inside the lane's lock and with the lane's ports, so no command of the lane runs while it empties the sites;
# - a site that fails fails the reset, named, and the other site is still reset;
# - a command that only starts with the word is not the reset.
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
export CBUILD_LOCK_DIR="$work"
export CBUILD_DOCKER=true
# And no OrbStack machine, whose containers lane.sh also reads (D-4003).
export CBUILD_LANE_ORB=false
unset CBUILD_LANES_HELD
# The fake notes each call with the port it ran under and whether the lane's lock was held, and fails a site's call when
# $work/fail-<site> exists.
cat > "$work/wp-env" << 'FAKE'
#!/usr/bin/env bash
site=browser
case " $* " in *" --config=.wp-env.tests.json "*) site=integration ;; esac
held=free
[ -s "$CBUILD_LOCK_DIR/cbuild-lane-2.lock/pid" ] && held=held
echo "$site $CBUILD_PORT $held $*" >> "$CBUILD_LOCK_DIR/calls"
[ ! -e "$CBUILD_LOCK_DIR/fail-$site" ]
FAKE
chmod +x "$work/wp-env"
export CBUILD_WP_ENV_COMMAND="$work/wp-env"
calls="$work/calls"

set +e
bash tools/lane.sh 2 reset > "$work/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "a reset ends well" '[ "$code" = 0 ]'
check "it runs the reset on the browser site" 'grep -q "^browser 8900 held run cli -- wp eval-file wp-content/plugins/creative-skateboard-builder/tools/lane-reset.php$" "$calls" 2> /dev/null'
check "and on the integration site" 'grep -q "^integration 8900 held run cli --config=.wp-env.tests.json -- wp eval-file wp-content/plugins/creative-skateboard-builder/tools/lane-reset.php$" "$calls" 2> /dev/null'
check "and on nothing else" '[ "$(wc -l < "$calls" | tr -d " ")" = 2 ]'
check "and frees the lane after" '[ ! -d "$work/cbuild-lane-2.lock" ]'

rm -f "$calls"
touch "$work/fail-browser"
set +e
bash tools/lane.sh 2 reset > "$work/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "a site that fails fails the reset" '[ "$code" != 0 ]'
check "and is named" 'grep -q "browser site" "$work/out"'
check "and the other site is still reset" 'grep -q "^integration " "$calls" 2> /dev/null'
rm -f "$work/fail-browser"

rm -f "$calls"
bash tools/lane.sh 2 bash -c 'echo "reset was not asked for"' > "$work/out" 2>&1
check "a command that is not the reset runs as it is" '[ ! -e "$calls" ] && grep -q "not asked" "$work/out"'

[ "$fail" -eq 0 ] && echo "lane.sh reset: every case holds." || exit 1
