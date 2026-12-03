#!/usr/bin/env bash
# The site scripts' own promises that need no site (D-1527, D-1528), each with stand-ins for docker, npx, npm, composer
# or WordPress:
# - tools/object-cache.sh names its Redis server after the lane's integration port, so one lane's `up` or `down` never
#   removes another's, and the drop-in still reaches it as cbuild-redis (B4);
# - tools/upgrade/loaded.php's records from many requests at once all land (F7);
# - tools/plugin-check.sh removes its copy when the check fails (F9);
# - tools/upgrade/upload.mjs keeps the page's picture and HTML when the upload screen fails (F8);
# - tools/build-zip.sh prints the build's own errors when it fails (F9), builds nothing under CBUILD_BUILT=1 and makes
#   the zip once per tree (S6);
# - tools/visual.sh builds when run on its own, and tools/verify.sh says it has built (B8);
# - the update's measure of a queue run is made to happen, with no other runner (#232);
# - Playwright's config makes no Firefox home folder in $TMPDIR (F10).
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
unset CBUILD_PORT CBUILD_TESTS_PORT CBUILD_LANES_HELD CBUILD_BUILT
cd "$(dirname "$0")/.."
root="$PWD"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}

# B4: a stand-in docker that answers as the lane's integration site would, and notes the rest.
oc="$work/oc"
mkdir -p "$oc/tools" "$oc/bin"
cp tools/object-cache.sh tools/wp-env-site.sh tools/ports.sh "$oc/tools/"
cat > "$oc/bin/docker" << 'STUB'
#!/usr/bin/env bash
case "$1 $2" in
	'ps -q') echo site ;;
	'inspect site')
		case "$*" in
			*Mounts*) pwd ;;
			*) echo "net-${CBUILD_TESTS_PORT}" ;;
		esac
		;;
	'exec site') echo wordpress ;;
	exec\ *) echo PONG ;;
	*) echo "$*" >> "$OC_LOG" ;;
esac
STUB
printf '#!/usr/bin/env bash\nexit 0\n' > "$oc/bin/npx"
chmod +x "$oc/bin/docker" "$oc/bin/npx"
oc_run() { ( cd "$oc" && PATH="$oc/bin:$PATH" OC_LOG="$work/oc.log" CBUILD_TESTS_PORT="$1" bash tools/object-cache.sh "$2" ) > /dev/null 2>&1; }
oc_run 8901 up
oc_run 8903 down
check "object-cache.sh starts lane 2's server under its own name, on its network, as cbuild-redis (B4)" "grep -q -- '^run -d --name cbuild-redis-8901 --network net-8901 --network-alias cbuild-redis ' '$work/oc.log'"
check "and lane 3's down removes lane 3's server alone (B4)" "grep -qx 'rm -f cbuild-redis-8903' '$work/oc.log' && ! grep -q 'rm -f cbuild-redis-8901\$' <(sed -n '2,\$p' '$work/oc.log') && ! grep -qx 'rm -f cbuild-redis' '$work/oc.log'"

# F7: forty requests record at once, each with a class of its own, through loaded.php with WordPress's few calls stood in.
lp="$work/lp"
mkdir -p "$lp/creative-skateboard-builder/tmp/upgrade"
echo 1.6.0 > "$lp/creative-skateboard-builder/tmp/upgrade/loaded-from.txt"
printf '<?php\n/* Version: 1.6.0 */\n' > "$lp/main.php"
cat > "$lp/request.php" << 'PHP'
<?php
define( 'ABSPATH', __DIR__ );
define( 'WP_PLUGIN_DIR', __DIR__ );
define( 'CBUILD_VERSION', '1.6.0' );
define( 'CBUILD_FILE', __DIR__ . '/main.php' );
function add_filter( ...$args ) {}
function add_action( ...$args ) {}
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function get_file_data( $file, $headers ) { return array( 'version' => '1.6.0' ); }
require $argv[1];
eval( 'namespace CreativeBranding\SkateboardBuilder; final class Request' . (int) $argv[2] . ' {}' );
cbuild_loaded_record( 'queue' );
PHP
for n in $(seq 1 40); do
	php "$lp/request.php" "$root/tools/upgrade/loaded.php" "$n" &
done
wait
# shellcheck disable=SC2034 # read by check's eval.
recorded="$(php -r 'echo count( (array) json_decode( (string) file_get_contents( $argv[1] ), true ) );' "$lp/creative-skateboard-builder/tmp/upgrade/loaded-queue.json")"
check "loaded.php keeps every one of forty requests' classes recorded at once (F7)" '[ "$recorded" = 40 ]'

# F9: Plugin Check fails, and the copy still goes.
pc="$work/pc"
mkdir -p "$pc/tools" "$pc/bin"
cp tools/plugin-check.sh "$pc/tools/"
printf '#!/usr/bin/env bash\necho tmp/creative-skateboard-builder-1.0.0.zip\n' > "$pc/tools/build-zip.sh"
cat > "$pc/bin/npx" << 'STUB'
#!/usr/bin/env bash
echo "$*" >> "$PC_LOG"
case "$*" in *'plugin check'*) echo 'Error: the check could not run.'; exit 1 ;; esac
exit 0
STUB
chmod +x "$pc/bin/npx"
set +e
( cd "$pc" && PATH="$pc/bin:$PATH" PC_LOG="$work/pc.log" bash tools/plugin-check.sh ) > "$work/pc.out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "plugin-check.sh fails with Plugin Check's answer, and removes its copy all the same (F9)" "[ \"\$code\" != 0 ] && grep -q 'the check could not run' '$work/pc.out' && tail -n 1 '$work/pc.log' | grep -q 'rm -rf wp-content/plugins/cbuild-check'"

# F8: the login form never comes, and what the browser had is kept: the site is an empty folder served on a port of its
# own, whose login page is a 404.
up="$work/up"
mkdir -p "$up/site"
python3 -m http.server 9989 --bind 127.0.0.1 --directory "$up/site" > /dev/null 2>&1 &
server=$!
for _ in $(seq 1 50); do curl -sf http://127.0.0.1:9989/ > /dev/null && break; sleep 0.1; done
set +e
( cd "$up" && CBUILD_UPLOAD_TIMEOUT=2000 node "$root/tools/upgrade/upload.mjs" "$up/none.zip" http://127.0.0.1:9989 ) > "$up/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
kill "$server" 2> /dev/null || true
wait "$server" 2> /dev/null || true
check "upload.mjs keeps the failed page's picture and HTML, and still fails (F8)" "[ \"\$code\" != 0 ] && [ -s '$up/tmp/upgrade/upload-failure.png' ] && grep -q 'File not found' '$up/tmp/upgrade/upload-failure.html' && grep -q 'upload-failure.png' '$up/out'"

# F9 and S6: build-zip.sh in a throwaway repository, with stand-ins for npm and composer.
bz="$work/bz"
git init -q -b main "$bz"
mkdir -p "$bz/tools" "$bz/bin" "$bz/src" "$bz/build"
cp tools/build-zip.sh "$bz/tools/"
printf '<?php\n/**\n * Version: 1.0.0\n */\ndefine( '"'"'CBUILD_VERSION'"'"', '"'"'1.0.0'"'"' );\n' > "$bz/creative-skateboard-builder.php"
printf 'Stable tag: 1.0.0\n' > "$bz/readme.txt"
printf '{ "version": "1.0.0" }\n' > "$bz/package.json"
printf '{}\n' > "$bz/composer.json"
printf '{}\n' > "$bz/composer.lock"
printf 'tmp\nbin\n' > "$bz/.distignore"
printf 'tmp/\nbin/\nbuild/\n' > "$bz/.gitignore"
echo 'built' > "$bz/build/index.js"
cat > "$bz/bin/npm" << 'STUB'
#!/usr/bin/env bash
echo "npm $*" >> "$BZ_LOG"
if [ -n "${BZ_BUILD_FAILS:-}" ]; then echo 'ERROR in ./assets/src/builder/view.ts 12:4'; exit 1; fi
STUB
printf '#!/usr/bin/env bash\necho "composer $*" >> "$BZ_LOG"\n' > "$bz/bin/composer"
chmod +x "$bz/bin/npm" "$bz/bin/composer"
( cd "$bz" && git add -A && git -c user.name=selftest -c user.email=selftest@example.com commit -qm base )
bz_run() { ( cd "$bz" && PATH="$bz/bin:$PATH" BZ_LOG="$work/bz.log" bash tools/build-zip.sh ) > "$work/bz.out" 2>&1; }
set +e
BZ_BUILD_FAILS=1 bz_run
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "build-zip.sh prints the build's own error when the build fails (F9)" "[ \"\$code\" != 0 ] && grep -q 'ERROR in ./assets/src/builder/view.ts' '$work/bz.out'"
: > "$work/bz.log"
check "under CBUILD_BUILT=1 it makes the zip with no build (S6)" "CBUILD_BUILT=1 bz_run && [ -s '$bz/tmp/creative-skateboard-builder-1.0.0.zip' ] && ! grep -q '^npm' '$work/bz.log'"
: > "$work/bz.log"
check "a second call on the same tree reuses the zip (S6)" "CBUILD_BUILT=1 bz_run && [ ! -s '$work/bz.log' ] && grep -qx 'tmp/creative-skateboard-builder-1.0.0.zip' '$work/bz.out'"
echo 'changed' > "$bz/build/index.js"
check "and a changed build makes it again (S6)" "CBUILD_BUILT=1 bz_run && grep -q '^composer install' '$work/bz.log'"
: > "$work/bz.log"
echo 'more' >> "$bz/readme.txt"
check "as does a changed file (S6)" "CBUILD_BUILT=1 bz_run && grep -q '^composer install' '$work/bz.log'"

# B8 and S6: visual.sh, run on its own, builds before anything else; verify.sh says it has built, straight after its build.
vs="$work/vs"
mkdir -p "$vs/tools" "$vs/bin"
cp tools/visual.sh tools/ports.sh "$vs/tools/"
ln -s "$root/node_modules" "$vs/node_modules"
printf '#!/usr/bin/env bash\necho "npm $*" >> "%s"\nexit 1\n' "$work/vs.log" > "$vs/bin/npm"
chmod +x "$vs/bin/npm"
set +e
( cd "$vs" && PATH="$vs/bin:$PATH" CBUILD_VISUAL_KEEP_SITE=1 WP_BASE_URL=http://127.0.0.1:9 bash tools/visual.sh ) > /dev/null 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "visual.sh run on its own builds first, and a failed build stops it (B8)" "[ \"\$code\" != 0 ] && grep -qx 'npm run build' '$work/vs.log'"
check "verify.sh says it has built, straight after its build step (S6, B8)" "awk '/^step npm run build\$/ { b = NR } /^export CBUILD_BUILT=1\$/ && b && NR - b <= 4 { ok = 1 } END { exit !ok }' tools/verify.sh"

# #232: the update's measure of a queue run never depends on which runner takes its jobs. The quiet queue, under
# WordPress's few calls stood in, turns off the async runner and WP-Cron and handles the probe job; and upgrade.sh puts
# it in place, runs the old release's jobs and the probe by ID through WP-CLI, takes it away and checks the queue kind,
# all before the update's upload.
qq="$work/qq"
mkdir -p "$qq"
cat > "$qq/load.php" << 'PHP'
<?php
define( 'ABSPATH', __DIR__ );
$GLOBALS['cbuild_hooks'] = array();
function add_filter( $hook, $callback, $priority = 10 ) { $GLOBALS['cbuild_hooks'][ $hook ][] = $callback; }
function add_action( $hook, $callback, $priority = 10 ) { add_filter( $hook, $callback, $priority ); }
function __return_false() { return false; }
function __return_null() { return null; }
require $argv[1];
$async = true;
foreach ( $GLOBALS['cbuild_hooks']['action_scheduler_allow_async_request_runner'] ?? array() as $callback ) {
	$async = $callback( $async );
}
echo ( false === $async ? 'async off' : 'async on' ), ' ', ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'cron off' : 'cron on' ), ' ', ( isset( $GLOBALS['cbuild_hooks']['cbuild_upgrade_probe'] ) ? 'probe handled' : 'probe unhandled' ), "\n";
PHP
# shellcheck disable=SC2034 # read by check's eval.
quiet="$(php "$qq/load.php" "$root/tools/upgrade/quiet-queue.php" 2> /dev/null || true)"
check "the quiet queue stops the async runner and WP-Cron, and handles the probe job (#232)" '[ "$quiet" = "async off cron off probe handled" ]'
check "upgrade.sh quiets the queue, runs the jobs and the probe by ID, restores it and checks the queue kind, before the update (#232)" "awk '
	/cp .*quiet-queue\\.php wp-content\\/mu-plugins/ && !q { q = NR }
	/as_enqueue_async_action\\( \"cbuild_upgrade_probe\"/ && !p { p = NR }
	/wp action-scheduler action run .*\"\\\$probe\"/ && !r { r = NR }
	/rm -f wp-content\\/mu-plugins\\/cbuild-quiet-queue\\.php/ && !x { x = NR }
	/\\[ -s tmp\\/upgrade\\/loaded-queue\\.json \\]/ && !k { k = NR }
	/node tools\\/upgrade\\/upload\\.mjs/ && !u { u = NR }
	END { exit !(q && q < p && p < r && r < x && x < k && k < u) }' tools/upgrade.sh"

# F10: a load of the config, a Chromium-only listing (whose specs may not load without a site), makes no folder in
# $TMPDIR.
tmpdir="$work/tmpdir"
mkdir -p "$tmpdir"
TMPDIR="$tmpdir" CBUILD_PORT=8902 npx playwright test --list --project=chromium-desktop > "$work/list.out" 2>&1 || true
# shellcheck disable=SC2034 # read by check's eval.
made="$(find "$tmpdir" -maxdepth 1 -name 'cbuild-firefox-home-*' | wc -l | tr -d ' ')"
check "Playwright's config makes no Firefox home in \$TMPDIR (F10)" '[ "$made" = 0 ] && grep -q "Listing tests" "$work/list.out"'

if [ "$fail" -ne 0 ]; then
	echo "site-tools selftest: FAILED"
	exit 1
fi
echo "site-tools selftest: every case holds."
