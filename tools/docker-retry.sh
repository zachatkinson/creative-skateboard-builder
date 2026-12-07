#!/usr/bin/env bash
# docker_retried: a docker command tried again where Docker itself failed (#263). Exit code 125 is Docker's own, as
# when an image's pull fails, and comes before the container's command runs, so the run can be tried again; any other
# code is the command's own and is not tried again. Up to three tries in all, CBUILD_DOCKER_WAIT seconds apart (5 by
# default). CBUILD_DOCKER stands in for docker in tools/wp-env-retry-selftest.sh.
docker_retried() {
	local tries=0 code
	while :; do
		tries=$((tries + 1))
		code=0
		"${CBUILD_DOCKER:-docker}" "$@" || code=$?
		if [ "$code" != 125 ] || [ "$tries" -ge 3 ]; then
			return "$code"
		fi
		echo "docker: Docker's own failure (exit code 125), try $tries of 3; trying again" >&2
		sleep "${CBUILD_DOCKER_WAIT:-5}"
	done
}
