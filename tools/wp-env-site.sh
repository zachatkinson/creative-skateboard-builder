#!/usr/bin/env bash
# Sourced, not run: finds this project's integration site among the wp-env containers and sets `network` (its Docker
# network), `database` (its database's name), `project` (its Compose project) and `cli` (its WP-CLI container, or
# nothing where none runs), for the servers a matrix leg adds beside it (tools/matrix-db.sh, tools/object-cache.sh) and
# what a start adds to its cli container (tools/imagick-coders.sh, tools/pcov.sh), which each used to find the site
# again with this loop (ALL-J-4, D-2867). The integration site (.wp-env.tests.json) is the wordpress container that
# mounts this folder and serves CBUILD_TESTS_PORT (tools/ports.sh, :8899 unless a lane sets it); the browser site mounts
# it too, and other projects' wp-env containers, or another checkout's lane, may be running beside them.
# shellcheck source=tools/ports.sh
source "$(dirname "${BASH_SOURCE[0]}")/ports.sh"
here="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
network=""
database=""
project=""
for container in $(docker ps -q --filter label=com.docker.compose.service=wordpress --filter "publish=$CBUILD_TESTS_PORT"); do
	if docker inspect "$container" --format '{{range .Mounts}}{{println .Source}}{{end}}' | grep -x "$here" >/dev/null; then
		network="$(docker inspect "$container" --format '{{range $name, $_ := .NetworkSettings.Networks}}{{println $name}}{{end}}' | head -n 1)"
		database="$(docker exec "$container" printenv WORDPRESS_DB_NAME)"
		project="$(docker inspect "$container" --format '{{index .Config.Labels "com.docker.compose.project"}}')"
	fi
done
if [ -z "$network" ] || [ -z "$database" ]; then
	echo "The integration site was not found: run npm run env:start first." >&2
	exit 1
fi
# shellcheck disable=SC2034 # read by the scripts that source this file.
cli="$(docker ps -q --filter "label=com.docker.compose.project=$project" --filter label=com.docker.compose.service=cli | sed -n 1p)"
