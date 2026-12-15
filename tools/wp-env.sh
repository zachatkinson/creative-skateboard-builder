#!/usr/bin/env bash
# wp-env with this checkout's ports (tools/ports.sh): `npm run env:start`, `env:stop` and `env:clean` run through it.
# wp-env takes a port from WP_ENV_PORT before the config file, and both sites are a config's own environment, so each
# call is given the port of the site its config names: CBUILD_TESTS_PORT with --config=.wp-env.tests.json, CBUILD_PORT
# otherwise, and its MySQL port when the lane sets one (CBUILD_TESTS_MYSQL_PORT or CBUILD_MYSQL_PORT, as WP_ENV_MYSQL_PORT).
# Unset, those are the files' own ports and the call is plain `npx wp-env`.
#
# A start or clean that would move this checkout's running sites to other ports is refused: wp-env names a site by its
# config file's path, so lane 2 run in a checkout that already runs as lane 1 would restart that checkout's sites.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
port="$CBUILD_PORT"
mysql="${CBUILD_MYSQL_PORT:-}"
site=()
config=.wp-env.json
for arg in "$@"; do
	case "$arg" in
		--config=.wp-env.tests.json | --config=./.wp-env.tests.json)
			port="$CBUILD_TESTS_PORT"
			mysql="${CBUILD_TESTS_MYSQL_PORT:-}"
			site=(--config=.wp-env.tests.json)
			config=.wp-env.tests.json
			;;
	esac
done
# A lane's MySQL port (tools/lane.sh); without one, Docker picks it, as wp-env does.
if [ -n "$mysql" ]; then
	export WP_ENV_MYSQL_PORT="$mysql"
fi
case "${1:-}" in
	start | clean | reset)
		here="$(pwd)"
		for container in $(docker ps -q --filter label=com.docker.compose.service=wordpress 2>/dev/null); do
			if docker inspect "$container" --format '{{range .Mounts}}{{println .Source}}{{end}}' | grep -x "$here" >/dev/null; then
				published="$({ docker port "$container" 80/tcp 2>/dev/null || true; } | sed -n 's/.*:\([0-9][0-9]*\)$/\1/p' | sed -n 1p)"
				if [ -n "$published" ] && [ "$published" != "$CBUILD_PORT" ] && [ "$published" != "$CBUILD_TESTS_PORT" ]; then
					echo "This checkout's sites already run on :$published, not :$CBUILD_PORT and :$CBUILD_TESTS_PORT. Run it with the lane they were started in, or stop them first." >&2
					exit 1
				fi
			fi
		done
		;;
esac
read -r -a wp_env <<< "${CBUILD_WP_ENV_COMMAND:-npx wp-env}"

# pin <pattern>: the version a URL in the site's pins names, from its override where `npm run env:oldest` or the canary
# wrote one. A pre-release is read whole (11.4.0-beta.1), as the canary's override names WooCommerce's (D-2861).
pin() {
	local file="${config%.json}.override.json"
	if ! [ -f "$file" ] || ! grep -q "$1" "$file"; then
		file="$config"
	fi
	sed -n "s#.*${1}\\([0-9][0-9.]*[0-9]\\(-[0-9A-Za-z.]*\\)\\{0,1\\}\\)\\.zip.*#\\1#p" "$file" | sed -n 1p
}

# trunk: the branch the site's override names as WordPress, where it names one in place of a release's zip, as the
# weekly canary's does (WordPress/WordPress#master, tools/wp-env-canary.sh). Nothing otherwise.
trunk() {
	local file="${config%.json}.override.json"
	[ -f "$file" ] || return 0
	sed -n 's/.*"core"[[:space:]]*:[[:space:]]*"\(WordPress\/WordPress#[^"]*\)".*/\1/p' "$file" | sed -n 1p
}

# running <command…>: the version a WP-CLI command prints in the site, the last line that is one, a pre-release's
# included (7.3-alpha-61234, 11.4.0-beta.1). Straight after a fresh
# start the site can print none for a moment, so an empty answer is asked again, up to three times in all, waiting
# CBUILD_WP_ENV_READ_WAIT seconds between (5; the self-test's 0) (D-1088). When the third answer is still empty, what the
# last try printed, stderr included, goes to stderr, so "no version" comes with WP-CLI's reason (F6, D-1526).
running() {
	local tries=0 said="" out
	out="$(mktemp)"
	while [ "$tries" -lt 3 ]; do
		"${wp_env[@]}" run cli ${site[@]+"${site[@]}"} "$@" > "$out" 2>&1 || true
		said="$(tr -d '\r' < "$out" | grep -E '^[0-9]+(\.[0-9]+)+(-[0-9A-Za-z.-]+)?$' | tail -n 1 || true)"
		if [ -n "$said" ]; then break; fi
		tries=$(( tries + 1 ))
		if [ "$tries" -lt 3 ]; then sleep "${CBUILD_WP_ENV_READ_WAIT:-5}"; fi
	done
	if [ -z "$said" ]; then
		echo "WP-CLI's last answer to '$*', with no version in it:" >&2
		tr -d '\r' < "$out" | grep -v '^ℹ\|^✔' | tail -n 20 | sed 's/^/   /' >&2
	fi
	rm -f "$out"
	echo "$said"
}

# After a start, the site's WordPress and WooCommerce must be its pins (D-548): in milestone 14 a start straight after
# `npm run env:oldest` left the running site on the newest pair, and the oldest leg's tests ran on 7.1.5.
versions() {
	local want have branch fail=0
	have="$(running wp core version)"
	branch="$(trunk)"
	if [ -n "$branch" ]; then
		# The canary (ALL-N-1, D-2861): a branch has no number to hold the site to, and trunk is always a pre-release
		# (7.3-alpha-61234, then -beta and -RC), so a release's number means the override was not used.
		case "$have" in
			*-alpha* | *-beta* | *-RC*) ;;
			*)
				echo "The site runs WordPress ${have:-of no version}, not a pre-release, which the override's ${branch} is. Run npm run env:start again, or env:clean then start." >&2
				fail=1
				;;
		esac
	else
		want="$(pin 'wordpress-')"
		if [ "$want" != "$have" ]; then
			echo "The site runs WordPress ${have:-of no version}, not ${want}, the pin in force. Run npm run env:start again, or env:clean then start." >&2
			fail=1
		fi
	fi
	want="$(pin 'woocommerce\.')"
	have="$(running wp plugin get woocommerce --field=version)"
	if [ "$want" != "$have" ]; then
		echo "The site runs WooCommerce ${have:-of no version}, not ${want}, the pin in force. Run npm run env:start again, or env:clean then start." >&2
		fail=1
	fi
	return "$fail"
}
# After a start, the site's database is brought up to its WordPress, and a start whose database is still behind fails
# (#283, D-2602). wp-env's start never runs `wp core update-db`: lanes cleaned and started on WordPress 7.2 came up at
# its db version 61833 against 64486, every wp-admin page stopped at "Database Update Required", and the admin's browser
# tests waited out their timeouts while the front end worked. The check reads the database's version and the one
# WordPress's files want, as `upgrade.php` compares them.
database() {
	"${wp_env[@]}" run cli ${site[@]+"${site[@]}"} wp core update-db > /dev/null 2>&1 || true
	local said have want
	# shellcheck disable=SC2016 # PHP's variable, for WP-CLI. The line end is the answer's own: without it, wp-env's next
	# line ("✔ Ran …") joins it and no version is read.
	said="$(running wp eval 'global $wp_db_version; echo (int) get_option( "db_version" ) . "." . (int) $wp_db_version . "\n";')"
	have="${said%%.*}"
	want="${said#*.}"
	if [ -z "$said" ] || [ "$have" != "$want" ]; then
		echo "The site's database is at ${have:-no version}, and WordPress wants ${want:-a version WP-CLI did not say}: wp core update-db did not bring it up. Run it in the site and read what it says." >&2
		return 1
	fi
}
# Both checks, each saying what it found.
started() {
	local fail=0
	database || fail=1
	versions || fail=1
	return "$fail"
}
# Under CI, a start that fails on a download is tried again: wp-env fetches WordPress and the pinned plugins from
# wordpress.org on each job's first start, and twenty jobs at once from GitHub's addresses meet its rate limit and
# timeouts (#179, D-565). Since the browser shards (D-1479) some forty jobs start a site at once, and each pulls its
# images from Docker Hub, whose token and registry calls time out the same way ("TLS handshake timeout", run
# 47176763975) or meet its pull limit, or a socket closes before the download connects (run 48376585627). Three tries in all, 20 then 60 s apart. Any other failure, our own, fails at once.
if [ "start" = "${1:-}" ] && [ -n "${CI:-}" ]; then
	read -r -a waits <<< "${CBUILD_WP_ENV_WAITS:-20 60}"
	log="$(mktemp)"
	trap 'rm -f "$log"' EXIT
	try=1
	while true; do
		set +e
		WP_ENV_PORT="$port" "${wp_env[@]}" "$@" 2>&1 | tee "$log"
		code="${PIPESTATUS[0]}"
		set -e
		if [ "$code" = 0 ]; then
			started
			exit $?
		fi
		if [ "$try" -ge 3 ] || ! grep -Eq 'RequestError|HTTPError: Response code (429|5[0-9][0-9])|ETIMEDOUT|ECONNRESET|ERR_SOCKET_CLOSED_BEFORE_CONNECTION|EAI_AGAIN|TLS handshake timeout|toomanyrequests|i/o timeout' "$log"; then
			exit "$code"
		fi
		wait="${waits[$((try - 1))]:-60}"
		echo "wp-env's start: a download failed; trying again in ${wait} s (try $((try + 1)) of 3)." >&2
		sleep "$wait"
		try=$((try + 1))
	done
fi
if [ "start" = "${1:-}" ]; then
	WP_ENV_PORT="$port" "${wp_env[@]}" "$@"
	started
	exit $?
fi
WP_ENV_PORT="$port" exec "${wp_env[@]}" "$@"
