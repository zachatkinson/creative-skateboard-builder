#!/usr/bin/env bash
# tools/wp-env.sh's start, with a stand-in for wp-env (CBUILD_WP_ENV_COMMAND) and no wait (CBUILD_WP_ENV_WAITS), in a
# copy of the script and its configs so no override file is written into this checkout.
# The retry of a start that fails on a download (#179, D-565):
# - under CI, a 429 or a timeout, wordpress.org's or Docker Hub's (D-1479), is tried again, up to three tries in all, and a start that then succeeds succeeds;
# - three download failures fail;
# - a failure that is no download's (our own) is not tried again;
# - outside CI nothing is tried again.
# The versions check after a start (D-548):
# - the site's WordPress and WooCommerce are the config's pins, or the override's where `npm run env:oldest` wrote one,
#   for the browser site and the integration site, and `npm run env:oldest -- --start` starts both, as
#   `npm run env:newest -- --start` does on the pins (D-3526);
# - either version off its pin fails the start, naming both.
# The zip lifecycle's runs on PHP 7.4 (#263): a docker run that Docker itself fails, with exit code 125 as a failed pull
# gives, is tried again, up to three tries in all; one the command fails is not; the lifecycle runs WP-CLI through it.
# An empty answer from WP-CLI comes with its reason (F2, F3, F6, D-1526): wp-env.sh's versions, e2e-site.sh's site
# address and upgrade.sh's calls each print what WP-CLI said on stderr, never only "no version", a wrong lane or ''.
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
tree="$work/tree"
mkdir -p "$tree/tools"
mkdir -p "$tree/tools/upgrade"
cp tools/wp-env.sh tools/ports.sh tools/wp-env-oldest.sh tools/wp-env-newest.sh tools/wp-env-canary.sh tools/e2e-site.sh "$tree/tools/"
cp tools/upgrade/wp.sh "$tree/tools/upgrade/"
[ -f tools/docker-retry.sh ] && cp tools/docker-retry.sh "$tree/tools/"
cp .wp-env.json .wp-env.tests.json "$tree/"
core="$(sed -n 's#.*wordpress-\([0-9.]*\)\.zip.*#\1#p' .wp-env.json)"
woo="$(sed -n 's#.*woocommerce\.\([0-9.]*\)\.zip.*#\1#p' .wp-env.json)"

# The stand-in answers `run cli … wp core version` and `… wp plugin get woocommerce` with FAKE_CORE and FAKE_WOO, and
# a start with the next line of its script, exiting with its code and counting its starts.
cat > "$work/fake.sh" <<'EOF'
#!/usr/bin/env bash
if [ "run" = "$1" ]; then
	echo "ℹ Starting '$*' on the cli container."
	# FAKE_ERR: WP-CLI fails to boot, saying why on stderr only.
	if [ -n "${FAKE_ERR:-}" ]; then echo "$FAKE_ERR" >&2; exit 1; fi
	case "$*" in
		*"core update-db"*)
			echo "$*" >> "$FAKE_DIR/updates"
			[ -n "${FAKE_DB_STUCK:-}" ] || touch "$FAKE_DIR/updated"
			;;
		# The database's version and the one WordPress's files want: FAKE_DB_OLD's site is behind until updated. Printed
		# as `wp eval` prints an echo: a line end only where the PHP writes one, or wp-env's next line meets it.
		*"wp_db_version"*)
			if [ -n "${FAKE_DB_OLD:-}" ] && [ ! -e "$FAKE_DIR/updated" ]; then printf 61833.64486; else printf 64486.64486; fi
			case "$*" in *'\n'*) echo ;; esac
			;;
		*"core version"*) echo "$FAKE_CORE" ;;
		*"plugin get woocommerce"*)
			# FAKE_WOO_LATE: the first ask prints no version, as on a site started fresh (D-1088).
			asks=$(( $(cat "$FAKE_DIR/asks" 2>/dev/null || echo 0) + 1 ))
			echo "$asks" > "$FAKE_DIR/asks"
			if [ -z "${FAKE_WOO_LATE:-}" ] || [ "$asks" -gt 1 ]; then echo "$FAKE_WOO"; fi
			;;
	esac
	echo "✔ Ran in 1s."
	exit 0
fi
n=$(( $(cat "$FAKE_DIR/runs" 2>/dev/null || echo 0) + 1 ))
echo "$n" > "$FAKE_DIR/runs"
line="$(sed -n "${n}p" "$FAKE_DIR/script")"
echo "${line#* }"
exit "${line%% *}"
EOF
chmod +x "$work/fake.sh"

# run <name> <CI value> <script lines...>: the wrapper's exit code in $code, its starts of the stand-in in $runs. The
# site's versions are FAKE_CORE and FAKE_WOO, the pins unless a case sets them; START_ARGS are the start's own.
run() {
	local name="$1" ci="$2"
	shift 2
	rm -f "$work/runs" "$work/asks" "$work/updates" "$work/updated"
	printf '%s\n' "$@" > "$work/script"
	set +e
	# shellcheck disable=SC2086 # START_ARGS is words.
	CI="$ci" FAKE_DIR="$work" CBUILD_WP_ENV_COMMAND="$work/fake.sh" CBUILD_WP_ENV_WAITS="0 0" CBUILD_WP_ENV_READ_WAIT=0 \
		FAKE_CORE="${FAKE_CORE:-$core}" FAKE_WOO="${FAKE_WOO:-$woo}" \
		bash "$tree/tools/wp-env.sh" start ${START_ARGS:-} > "$work/$name.log" 2>&1
	# shellcheck disable=SC2034 # read by check's eval.
	code=$?
	set -e
	# shellcheck disable=SC2034 # read by check's eval.
	runs="$(cat "$work/runs")"
}

run 429 true '1 HTTPError: Response code 429 (Too Many Requests)' '0 Done!'
check "a 429 is tried again, and the start then succeeds" '[ "$code" = 0 ] && [ "$runs" = 2 ]'

run timeout true '1 RequestError' "1 AggregateError [ETIMEDOUT]: connect" '0 Done!'
check "a timeout is tried again, up to the third try" '[ "$code" = 0 ] && [ "$runs" = 3 ]'

run pull true '1 Error response from daemon: failed to resolve reference "docker.io/library/mariadb:lts": failed to authorize: failed to fetch oauth token: Post "https://auth.docker.io/token": net/http: TLS handshake timeout' '0 Done!'
check "an image pull that times out at Docker Hub is tried again (D-1479)" '[ "$code" = 0 ] && [ "$runs" = 2 ]'
run blob true '1 ✖ Could not pull `mariadb:lts` (mysql), and it is not available locally. Check that "mariadbVersion" is a published MariaDB version, such as "10.11" or "lts".\nunknown: failed to copy: httpReadSeeker: failed open: unexpected status from GET request to https://registry-1.docker.io/v2/library/mariadb/blobs/sha256:aebea292' '0 Done!'
check "an image layer Docker Hub fails to serve is tried again (run 50451700235)" '[ "$code" = 0 ] && [ "$runs" = 2 ]'
run token true '1 Error response from daemon: unknown: failed to resolve reference "docker.io/library/mariadb:lts": failed to authorize: failed to fetch oauth token: unexpected status from POST request to https://auth.docker.io/token: 502 Bad Gateway' '0 Done!'
check "a token Docker Hub answers with a 502 is tried again (run 50577879647)" '[ "$code" = 0 ] && [ "$runs" = 2 ]'
run manifest true '1 Error response from daemon: unknown: failed to resolve reference "docker.io/library/mariadb:lts": unexpected status from HEAD request to https://registry-1.docker.io/v2/library/mariadb/manifests/lts: 502 Bad Gateway' '0 Done!'
check "a manifest Docker Hub answers with a 502 is tried again (run 50577879647)" '[ "$code" = 0 ] && [ "$runs" = 2 ]'

run socket true '1 Error [ERR_SOCKET_CLOSED_BEFORE_CONNECTION]: Socket closed before the connection was established' '0 Done!'
check "a socket closed before its download connected is tried again (run 48376585627's integration shard 2)" '[ "$code" = 0 ] && [ "$runs" = 2 ]'

run thrice true '1 HTTPError: Response code 503 (Service Unavailable)' '1 HTTPError: Response code 502 (Bad Gateway)' '1 RequestError' '0 Done!'
check "three download failures fail, with no fourth try" '[ "$code" != 0 ] && [ "$runs" = 3 ]'

run ours true '1 Error: the plugin could not be activated' '0 Done!'
check "a failure of our own is not tried again" '[ "$code" != 0 ] && [ "$runs" = 1 ]'

FAKE_WOO_LATE=1 run late '' '0 Done!'
check "a version that reads nothing straight after a start is read again (D-1088)" '[ "$code" = 0 ]'

run local '' '1 HTTPError: Response code 429 (Too Many Requests)' '0 Done!'
check "outside CI nothing is tried again" '[ "$code" != 0 ] && [ "$runs" = 1 ]'

check "the log says why it tries again" 'grep -q "download failed; trying again" "$work/429.log"'

run pinned '' '0 Done!'
check "a start on the pins succeeds" '[ "$code" = 0 ]'

check "a start brings the site's database up to its WordPress (#283)" 'grep -q "^run cli wp core update-db$" "$work/updates" 2> /dev/null && [ "$(wc -l < "$work/updates" | tr -d " ")" = 1 ]'

FAKE_DB_OLD=1 run behind '' '0 Done!'
check "a site whose database is behind its WordPress is updated, and the start succeeds (#283)" '[ "$code" = 0 ] && [ -e "$work/updated" ]'

FAKE_DB_OLD=1 FAKE_DB_STUCK=1 run stuck '' '0 Done!'
check "a database the update leaves behind fails the start, naming both versions (#283)" '[ "$code" != 0 ] && grep -q "database is at 61833, and WordPress wants 64486" "$work/stuck.log"'

FAKE_DB_OLD=1 START_ARGS=--config=.wp-env.tests.json run testsdb '' '0 Done!'
check "the integration site's start updates its own database (#283)" '[ "$code" = 0 ] && grep -q "^run cli --config=.wp-env.tests.json wp core update-db$" "$work/updates"'

# #270: WP-CLI's own PHP runs under the site's memory limit from its first line, before WordPress or wp-config.php is
# read: wp-env's configure step loads WordPress, with WooCommerce active, before it writes WP_MEMORY_LIMIT.
# shellcheck disable=SC2034 # read by check's eval.
limit="$(jq -r '.config.WP_MEMORY_LIMIT' .wp-env.json)"
check "both sites set one memory limit (#270)" '[ -n "$limit" ] && [ "$limit" != null ] && [ "$(jq -r ".config.WP_MEMORY_LIMIT" .wp-env.tests.json)" = "$limit" ]'
check "both sites put the project's wp-cli.yml at WordPress's root (#270)" '[ "$(jq -r ".mappings[\"wp-cli.yml\"]" .wp-env.json)" = ./tools/wp-cli/wp-cli.yml ] && [ "$(jq -r ".mappings[\"wp-cli.yml\"]" .wp-env.tests.json)" = ./tools/wp-cli/wp-cli.yml ]'
check "which keeps wp-env's own mod_rewrite and loads the memory file first (#270)" 'grep -q "^  - mod_rewrite$" tools/wp-cli/wp-cli.yml 2> /dev/null && grep -q "^  - wp-content/plugins/creative-skateboard-builder/tools/wp-cli/memory.php$" tools/wp-cli/wp-cli.yml'
check "a WP-CLI at PHP's 128M runs at the site's limit (#270)" '[ "$(php -n -d memory_limit=128M -r "require \"tools/wp-cli/memory.php\"; echo ini_get(\"memory_limit\");" 2> /dev/null)" = "$limit" ]'
check "one given more is never lowered (#270)" '[ "$(php -n -d memory_limit=512M -r "require \"tools/wp-cli/memory.php\"; echo ini_get(\"memory_limit\");" 2> /dev/null)" = 512M ] && [ "$(php -n -d memory_limit=-1 -r "require \"tools/wp-cli/memory.php\"; echo ini_get(\"memory_limit\");" 2> /dev/null)" = -1 ]'

FAKE_CORE=7.0.8 run core '' '0 Done!'
check "a WordPress off its pin fails the start" '[ "$code" != 0 ] && grep -q "WordPress 7.0.8, not $core" "$work/core.log"'

FAKE_WOO=11.2.0 START_ARGS=--config=.wp-env.tests.json run woo '' '0 Done!'
check "a WooCommerce off its pin fails the integration site's start" '[ "$code" != 0 ] && grep -q "WooCommerce 11.2.0, not $woo" "$work/woo.log"'

bash "$tree/tools/wp-env-oldest.sh" > /dev/null
run stale '' '0 Done!'
check "after env:oldest, the newest pair fails, as M14's stale run did" '[ "$code" != 0 ] && grep -q "WordPress $core, not 7.0.8" "$work/stale.log"'

FAKE_CORE=7.0.8 FAKE_WOO=11.2.0 START_ARGS=--config=.wp-env.tests.json run oldest '' '0 Done!'
check "after env:oldest, the oldest pair passes on the integration site" '[ "$code" = 0 ]'

rm -f "$work/runs"
printf '0 Done!\n0 Done!\n' > "$work/script"
set +e
FAKE_DIR="$work" CBUILD_WP_ENV_COMMAND="$work/fake.sh" FAKE_CORE=7.0.8 FAKE_WOO=11.2.0 CI='' \
	bash "$tree/tools/wp-env-oldest.sh" --start > "$work/both.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
# shellcheck disable=SC2034 # read by check's eval.
runs="$(cat "$work/runs")"
check "env:oldest --start starts both sites and checks each" '[ "$code" = 0 ] && [ "$runs" = 2 ]'

# The final lane of 1.11.0 (D-3526): env:newest -- --start removed the override files and started nothing, so the
# integration site stayed on the oldest pair until an env:start. It starts both sites on the pins, and each is checked.
rm -f "$work/runs"
printf '0 Done!\n0 Done!\n' > "$work/script"
set +e
FAKE_DIR="$work" CBUILD_WP_ENV_COMMAND="$work/fake.sh" FAKE_CORE="$core" FAKE_WOO="$woo" CI='' \
	bash "$tree/tools/wp-env-newest.sh" --start > "$work/newest.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
# shellcheck disable=SC2034 # read by check's eval.
runs="$(cat "$work/runs" 2> /dev/null || echo 0)"
check "env:newest --start removes the override files and starts both sites on the pins, checking each" '[ "$code" = 0 ] && [ "$runs" = 2 ] && [ ! -e "$tree/.wp-env.override.json" ] && [ ! -e "$tree/.wp-env.tests.override.json" ]'

# The canary's override (ALL-N-1, D-2861): WordPress trunk, which is a pre-release whatever its number, and
# WooCommerce's pre-release as the override writes it. CBUILD_CANARY_WC stands for WordPress.org's answer.
bash "$tree/tools/wp-env-newest.sh" > /dev/null
FAKE_CORE=7.3-alpha-61234 run prerelease '' '0 Done!'
check "off the canary, a pre-release of WordPress fails the start, named" '[ "$code" != 0 ] && grep -q "WordPress 7.3-alpha-61234, not $core" "$work/prerelease.log"'

CBUILD_CANARY_WC=11.4.0-beta.1 bash "$tree/tools/wp-env-canary.sh" > /dev/null
FAKE_CORE=7.3-alpha-61234 FAKE_WOO=11.4.0-beta.1 run canary '' '0 Done!'
check "with the canary's override, WordPress trunk and WooCommerce's pre-release pass (ALL-N-1)" '[ "$code" = 0 ]'

FAKE_CORE=7.3-RC2 FAKE_WOO=11.4.0-beta.1 START_ARGS=--config=.wp-env.tests.json run candidate '' '0 Done!'
check "a release candidate of trunk passes on the integration site" '[ "$code" = 0 ]'

FAKE_CORE="$core" FAKE_WOO=11.4.0-beta.1 run nottrunk '' '0 Done!'
check "with the canary's override, a release of WordPress fails the start: the site is not on trunk" '[ "$code" != 0 ] && grep -q "WordPress $core, not a pre-release, which the override.s WordPress/WordPress#master is" "$work/nottrunk.log"'

FAKE_CORE=7.3-alpha-61234 run notbeta '' '0 Done!'
check "with the canary's override, a WooCommerce off the override's fails the start" '[ "$code" != 0 ] && grep -q "WooCommerce $woo, not 11.4.0-beta.1" "$work/notbeta.log"'
bash "$tree/tools/wp-env-newest.sh" > /dev/null

# F6: no version, and WP-CLI's reason with it.
FAKE_ERR='Error: Error establishing a database connection.' run noversion '' '0 Done!'
check "a version WP-CLI can't read fails with WP-CLI's reason (F6)" '[ "$code" != 0 ] && grep -q "WordPress of no version" "$work/noversion.log" && grep -q "Error establishing a database connection" "$work/noversion.log"'

# F3 and F2: a stand-in npx whose WP-CLI fails to boot, saying why on stderr only.
mkdir -p "$work/bin"
printf '#!/usr/bin/env bash\necho "ℹ Starting on the cli container."\necho "Error: Error establishing a database connection." >&2\nexit 1\n' > "$work/bin/npx"
chmod +x "$work/bin/npx"
set +e
( cd "$tree" && PATH="$work/bin:$PATH" CBUILD_PORT=8898 bash tools/e2e-site.sh ) > "$work/home.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "e2e-site.sh says WP-CLI gave no address, and why, not that the lane is wrong (F3)" '[ "$code" = 1 ] && grep -q "WP-CLI gave no address" "$work/home.log" && grep -q "Error establishing a database connection" "$work/home.log" && ! grep -q "run the tests in the lane" "$work/home.log"'
set +e
# shellcheck disable=SC2016 # expanded by the inner shell.
( cd "$tree" && PATH="$work/bin:$PATH" bash -c 'set -euo pipefail; source tools/upgrade/wp.sh; claims="$(wp eval "echo 1;" | tail -n 1)"; case "$claims" in "" | *[!0-9]*) said_nothing "the queue'"'"'s batches could not be counted: '"'"'$claims'"'"'" ;; esac' ) > "$work/upgrade.log" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "upgrade.sh's empty answer names the WP-CLI call, its exit code and its stderr (F2, #229)" '[ "$code" = 1 ] && grep -q "the last WP-CLI call: wp eval echo 1; (exit 1)" "$work/upgrade.log" && grep -q "Error establishing a database connection" "$work/upgrade.log" && grep -q "could not be counted" "$work/upgrade.log"'

# #263: a stand-in docker that exits with the next code of its script, counting its runs.
printf '#!/usr/bin/env bash\nn=$(( $(cat "$FAKE_DIR/docker-runs" 2>/dev/null || echo 0) + 1 ))\necho "$n" > "$FAKE_DIR/docker-runs"\nexit "$(sed -n "${n}p" "$FAKE_DIR/docker-script")"\n' > "$work/docker"
chmod +x "$work/docker"
docker_run() {
	rm -f "$work/docker-runs"
	printf '%s\n' "$@" > "$work/docker-script"
	set +e
	( cd "$tree" && FAKE_DIR="$work" CBUILD_DOCKER="$work/docker" CBUILD_DOCKER_WAIT=0 bash -c 'source tools/docker-retry.sh && docker_retried run --rm wordpress:cli-php7.4 wp eval "echo 1;"' ) > "$work/docker.log" 2>&1
	# shellcheck disable=SC2034 # read by check's eval.
	code=$?
	set -e
	# shellcheck disable=SC2034 # read by check's eval.
	runs="$(cat "$work/docker-runs" 2>/dev/null || echo 0)"
}
docker_run 125 0
check "a docker run Docker fails with 125, as a failed pull, is tried again, and then succeeds (#263)" '[ "$code" = 0 ] && [ "$runs" = 2 ] && grep -q "trying again" "$work/docker.log"'
docker_run 125 125 125 0
check "three 125s fail with 125, with no fourth try" '[ "$code" = 125 ] && [ "$runs" = 3 ]'
docker_run 1 0
check "a failure of the command's own is not tried again" '[ "$code" = 1 ] && [ "$runs" = 1 ]'
check "the zip lifecycle runs WP-CLI on PHP 7.4 through the retry" 'grep -q "^source tools/docker-retry.sh" tools/zip-lifecycle.sh && grep -q "docker_retried run --rm" tools/zip-lifecycle.sh'

# #229: WP-CLI's own deprecation after the answer. PHP prints it as "\nDeprecated: …\n", so quiet() left "0\n\n\n"
# and `tail -n 1` read ''. The line it empties, and the blank line PHP put before it, go with it; one cut out of the
# middle of a line leaves the line.
# shellcheck disable=SC2034 # read by check's eval.
dep='Deprecated: Using null as an array offset is deprecated, use an empty string instead in phar:///usr/local/bin/wp/vendor/wp-cli/php-cli-tools/lib/cli/Colors.php on line 95'
# shellcheck disable=SC1091 # the copy's helpers, sourced for quiet().
source "$tree/tools/upgrade/wp.sh"
check "a deprecation on the line after the answer leaves the answer last (#229)" '[ "$(printf "0\n%s\n" "$dep" | quiet | tail -n 1)" = 0 ]'
check "PHP's blank line before the deprecation goes with it (#229)" '[ "$(printf "0\n\n%s\n" "$dep" | quiet | tail -n 1)" = 0 ]'
check "PHP's own shape, PHP Deprecated, before the answer leaves the answer alone (#229)" '[ "$(printf "\nPHP %s\n7\n" "$dep" | quiet)" = 7 ]'
check "a deprecation cut from the middle of a line leaves the line (#229)" '[ "$(printf "a%s b\n" "$dep" | quiet)" = "a b" ]'
check "a blank line of the answer's own is kept (#229)" '[ "$(printf "a\n\nb\n" | quiet | wc -l | tr -d " ")" = 3 ]'

# CI run 52799504375's update job: wp-env lost its connection to wordpress.org before WP-CLI ran (D-575's reason), and
# upgrade.sh read the queue's empty answer as a fault. A stand-in npx drops the connection on the runs FAKE_DROPS
# names, then answers 7. wp() tries such a call again, three tries in all, and nothing else (D-4255).
cat > "$work/bin/npx" <<'NPX'
#!/usr/bin/env bash
n=$(( $(cat "$FAKE_DIR/npx-runs" 2>/dev/null || echo 0) + 1 ))
echo "$n" > "$FAKE_DIR/npx-runs"
if [ "$n" -le "${FAKE_DROPS:-0}" ]; then
	echo "Error [ERR_SOCKET_CLOSED_BEFORE_CONNECTION]: Socket closed before the connection was established" >&2
	exit 1
fi
if [ -n "${FAKE_OWN:-}" ]; then echo "Error: Error establishing a database connection." >&2; exit 1; fi
echo 7
NPX
chmod +x "$work/bin/npx"
wp_run() {
	rm -f "$work/npx-runs"
	# shellcheck disable=SC2034 # read by check's eval.
	said="$( cd "$tree" && FAKE_DIR="$work" PATH="$work/bin:$PATH" CBUILD_WP_WAIT=0 bash -c 'source tools/upgrade/wp.sh; wp eval "echo 7;" | tail -n 1' 2> "$work/wp-run.log" )"
	# shellcheck disable=SC2034 # read by check's eval.
	runs="$(cat "$work/npx-runs" 2>/dev/null || echo 0)"
}
FAKE_DROPS=1 wp_run
check "a WP-CLI call wp-env lost its connection for is tried again, and its answer read (D-4255)" '[ "$said" = 7 ] && [ "$runs" = 2 ]'
FAKE_DROPS=3 wp_run
check "three lost connections answer nothing, with no fourth try" '[ -z "$said" ] && [ "$runs" = 3 ]'
FAKE_OWN=1 wp_run
check "a failure of WP-CLI's own is not tried again" '[ -z "$said" ] && [ "$runs" = 1 ]'

exit "$fail"
