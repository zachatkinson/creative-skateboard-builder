#!/usr/bin/env bash
# Back to .wp-env.json's pins, the newest supported pair (D-004). Run before `wp-env start`. With --start
# (`npm run env:newest -- --start`) it starts both sites on them too, as `env:oldest -- --start` does, and each start
# fails unless its site then runs the pins (tools/wp-env.sh, D-548, D-3526).
set -euo pipefail
cd "$(dirname "$0")/.."
rm -f .wp-env.override.json .wp-env.tests.override.json
if [ "--start" = "${1:-}" ]; then
	echo "The override files are removed. Starting both sites on the pins in .wp-env.json and .wp-env.tests.json."
	bash tools/wp-env.sh start
	exec bash tools/wp-env.sh start --config=.wp-env.tests.json --xdebug=coverage
fi
echo "The override files are removed; the pins in .wp-env.json and .wp-env.tests.json apply. Run npm run env:start, or npm run env:newest -- --start next time."
