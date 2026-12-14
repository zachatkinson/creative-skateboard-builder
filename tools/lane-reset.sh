#!/usr/bin/env bash
# `bash tools/lane.sh <n> reset` (pipeline item 3, D-2601): empties the lane's sites of what the suites pile up on a
# long-lived lane, between groups, so no spec has to know a lane's age. On each of the lane's two sites it runs
# tools/lane-reset.php, which deletes the shoppers' graphics no order holds and the rate counts and other time-held
# transients. lane.sh runs it inside the lane's lock, with the lane's ports.
#
# A site that fails fails the reset, named, after the other site has been tried. CBUILD_WP_ENV_COMMAND is wp-env, as in
# tools/wp-env.sh; tools/lane-reset-selftest.sh puts a fake there.
set -euo pipefail
cd "$(dirname "$0")/.."
read -r -a wp_env <<< "${CBUILD_WP_ENV_COMMAND:-npx wp-env}"
status=0
for site in browser integration; do
	config=()
	port="$CBUILD_PORT"
	if [ "$site" = integration ]; then
		config=(--config=.wp-env.tests.json)
		port="$CBUILD_TESTS_PORT"
	fi
	if ! "${wp_env[@]}" run cli ${config[@]+"${config[@]}"} -- wp eval-file wp-content/plugins/creative-skateboard-builder/tools/lane-reset.php; then
		echo "lane reset: the ${site} site (:${port}) was not reset." >&2
		status=1
	fi
done
exit "$status"
