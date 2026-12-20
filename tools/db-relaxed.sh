#!/usr/bin/env bash
# The integration site's database told not to flush InnoDB's log to disk at every commit (G5, D-3767):
# innodb_flush_log_at_trx_commit=2 writes the log at each commit and flushes it once a second, so a crash of the server
# could lose the last second, which a test database started for one job never keeps. A global the server takes at
# once, so no restart; the binary log is already off in wp-env's MariaDB. Only for the newest pair's integration
# shards, behind CBUILD_DB_RELAXED=1: the variants' servers keep their defaults, as they exist to catch a server's
# differences. Prints the setting the server then reports.
#
#   bash tools/db-relaxed.sh   the site on CBUILD_TESTS_PORT (tools/ports.sh)
#
# CBUILD_DOCKER stands in for Docker in a self-test.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
read -r -a docker <<< "${CBUILD_DOCKER:-docker}"
site="$("${docker[@]}" ps -q --filter "publish=${CBUILD_TESTS_PORT}" --filter label=com.docker.compose.service=wordpress | sed -n 1p)"
if [ -z "$site" ]; then
	echo "No integration site serves :${CBUILD_TESTS_PORT}: start it first." >&2
	exit 1
fi
project="$("${docker[@]}" inspect "$site" --format '{{index .Config.Labels "com.docker.compose.project"}}')"
db="$("${docker[@]}" ps -q --filter "label=com.docker.compose.project=${project}" --filter label=com.docker.compose.service=mysql | sed -n 1p)"
if [ -z "$db" ]; then
	echo "The integration site's project ${project} has no running mysql service." >&2
	exit 1
fi
# MariaDB's client is mariadb; MySQL's images have mysql alone.
"${docker[@]}" exec "$db" sh -c 'client=mariadb; command -v mariadb > /dev/null || client=mysql; "$client" -uroot -ppassword -N -e "SET GLOBAL innodb_flush_log_at_trx_commit = 2; SELECT @@innodb_flush_log_at_trx_commit"'
