#!/usr/bin/env bash
# A CI browser shard's sites, one a Playwright worker (G2, D-3766), as Gutenberg's test/e2e/wp-env-instances.sh starts
# several wp-env sites for one job. wp-env names a site by its config file's path, and each site writes its fixture's
# files to the checkout it mounts (tmp/e2e-builder.json and the rest), so each site past the first runs from a copy of
# this checkout beside it, made after the build and the pins, with node_modules linked, on its own pair of ports.
#
#   bash tools/e2e-sites.sh start <count>   this checkout's browser site on CBUILD_PORT, and count - 1 copies' on the
#                                           ports after it (CBUILD_PORT + 2, + 4 …), all started at once through
#                                           tools/wp-env.sh, each checked as it checks; the list, `port:/checkout`
#                                           words, goes to $GITHUB_ENV as CBUILD_E2E_SITES for the steps after, which
#                                           tests/e2e/support/site.ts reads
#   bash tools/e2e-sites.sh each <command…> the command in each listed site's checkout with its port as CBUILD_PORT, or
#                                           in this one alone where CBUILD_E2E_SITES is unset
#
# Only under CI: a lane's ports past its own are another lane's, so a Mac's lane keeps its one site and one worker.
# CBUILD_E2E_COPIES is the folder the copies go in (default: this checkout's parent).
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
here="$(pwd)"

usage() {
	echo "Usage: bash tools/e2e-sites.sh start <count> | each <command…>" >&2
	exit 2
}

# start <count>
start() {
	local count="$1" copies k port root list pids=() logs=() code=0 at
	if ! [[ "$count" =~ ^[1-9][0-9]*$ ]]; then usage; fi
	if [ "$count" -gt 1 ] && [ -z "${CI:-}" ]; then
		echo "More than one browser site runs under CI alone: a lane's next ports are another lane's (D-3766)." >&2
		exit 1
	fi
	copies="${CBUILD_E2E_COPIES:-$(dirname "$here")}"
	list="${CBUILD_PORT}:${here}"
	for ((k = 2; k <= count; k++)); do
		root="${copies}/$(basename "$here")-site-${k}"
		port=$((CBUILD_PORT + 2 * (k - 1)))
		rm -rf "$root"
		mkdir -p "$root"
		# The checkout as built and pinned, without its history, its installs or what its runs left.
		tar -C "$here" --exclude=./.git --exclude=./node_modules --exclude=./tmp --exclude=./test-results -cf - . | tar -C "$root" -xf -
		ln -s "$here/node_modules" "$root/node_modules"
		list="${list} ${port}:${root}"
	done
	k=0
	for word in $list; do
		k=$((k + 1))
		port="${word%%:*}"
		root="${word#*:}"
		logs+=("$(mktemp)")
		(cd "$root" && CBUILD_PORT="$port" CBUILD_TESTS_PORT="$((port + 1))" bash tools/wp-env.sh start) > "${logs[$((k - 1))]}" 2>&1 &
		pids+=("$!")
	done
	for ((at = 0; at < ${#pids[@]}; at++)); do
		if ! wait "${pids[$at]}"; then code=1; fi
		echo "::group::Site $((at + 1)) of ${#pids[@]}"
		cat "${logs[$at]}"
		echo "::endgroup::"
		rm -f "${logs[$at]}"
	done
	if [ "$code" -ne 0 ]; then
		echo "A browser site did not start: its log is above." >&2
		exit "$code"
	fi
	echo "CBUILD_E2E_SITES=${list}"
	if [ -n "${GITHUB_ENV:-}" ]; then
		echo "CBUILD_E2E_SITES=${list}" >> "$GITHUB_ENV"
	fi
}

# each <command…>
each() {
	local list="${CBUILD_E2E_SITES:-${CBUILD_PORT}:${here}}" word
	for word in $list; do
		(cd "${word#*:}" && CBUILD_PORT="${word%%:*}" CBUILD_TESTS_PORT="$((${word%%:*} + 1))" "$@")
	done
}

case "${1:-}" in
	start)
		[ "$#" -eq 2 ] || usage
		start "$2"
		;;
	each)
		[ "$#" -ge 2 ] || usage
		shift
		each "$@"
		;;
	*) usage ;;
esac
