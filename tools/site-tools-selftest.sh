#!/usr/bin/env bash
# The site scripts' own promises that need no site (D-1527, D-1528), each with stand-ins for docker, npx, npm, composer
# or WordPress:
# - tools/object-cache.sh names its Redis server after the lane's integration port, so one lane's `up` or `down` never
#   removes another's, and the drop-in still reaches it as cbuild-redis (B4);
# - tools/upgrade/loaded.php's records from many requests at once all land (F7);
# - tools/plugin-check.sh removes its copy when the check fails (F9);
# - tools/upgrade/upload.mjs keeps the page's picture and HTML when the upload screen fails (F8), on a wait of its own
#   for the picture, and says why it was not kept when that wait runs out (#275);
# - tools/build-zip.sh prints the build's own errors when it fails (F9), builds nothing under CBUILD_BUILT=1 and makes
#   the zip once per tree (S6), from the files git tracks or does not ignore, and build/ (ALL-J-3, D-2866);
# - tools/visual.sh builds when run on its own, and tools/verify.sh says it has built (B8);
# - the update's measure of a queue run is made to happen, with no other runner (#232);
# - the update's measure opens the old release's admin screens as its admin, and records what they load as admin
#   requests (B11);
# - Playwright's config makes no Firefox home folder in $TMPDIR (F10);
# - tools/full-set.sh splits the release's project set over the lanes given, runs each lane's share in its checkout at
#   this commit, and fails with the failed lane's reason (G1);
# - tools/integration-shards.php weighs each class from the shards' JUnit reports, and writes nothing from a part run
#   (S9);
# - tools/opcache-revalidate.sh makes each of the lane's own sites check its PHP files on every request (D-3465);
# - tools/plugin-version.sh reads this tree's version and schema, and a schema constant with or without its type
#   (D-3474).
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
unset CBUILD_PORT CBUILD_TESTS_PORT CBUILD_LANES_HELD CBUILD_BUILT
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
# Docker answering with no containers: lane.sh's check of its ports (D-2600) would otherwise read the real lanes'
# sites, which this test has nothing to do with.
export CBUILD_DOCKER=true
# And no OrbStack machine, whose containers lane.sh also reads (D-4003).
export CBUILD_LANE_ORB=false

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

# ALL-J-4 (D-2867): the integration site is found in one place, tools/wp-env-site.sh, which names its project and its
# cli container too; what a start adds to that container reaches lane 2's, by that lookup.
sc="$work/sc"
mkdir -p "$sc/tools" "$sc/bin"
cp tools/imagick-coders.sh tools/pcov.sh tools/wp-env-site.sh tools/ports.sh "$sc/tools/"
cat > "$sc/bin/docker" << 'STUB'
#!/usr/bin/env bash
echo "$*" >> "$SC_LOG"
case "$1 $2" in
	'ps -q')
		case "$*" in
			*"project=proj-${CBUILD_TESTS_PORT} "*service=cli*) echo "cli-${CBUILD_TESTS_PORT}" ;;
			*service=wordpress*"publish=${CBUILD_TESTS_PORT}"*) echo site ;;
		esac
		;;
	'inspect site')
		case "$*" in
			*Mounts*) pwd ;;
			*compose.project*) echo "proj-${CBUILD_TESTS_PORT}" ;;
			*) echo "net-${CBUILD_TESTS_PORT}" ;;
		esac
		;;
	'exec site') echo wordpress ;;
esac
STUB
chmod +x "$sc/bin/docker"
sc_run() { ( cd "$sc" && PATH="$sc/bin:$PATH" SC_LOG="$work/sc.log" CBUILD_TESTS_PORT=8901 bash "tools/$1" ) > /dev/null 2>&1; }
check "imagick-coders.sh adds the coders to lane 2's cli container (ALL-J-4)" "sc_run imagick-coders.sh && grep -qx 'exec -u root cli-8901 apk add --no-cache --quiet imagemagick imagemagick-webp imagemagick-jpeg' '$work/sc.log'"
check "pcov.sh loads pcov in lane 2's cli container (ALL-J-4)" "sc_run pcov.sh && grep -q '^exec cli-8901 php -d extension=pcov.so ' '$work/sc.log'"

# D-3465: a start makes each site's web PHP check its files on every request, in that lane's own container, as root,
# and reloads Apache; a site that is not this checkout's is left alone.
oq="$work/oq"
mkdir -p "$oq/tools" "$oq/bin"
cp tools/opcache-revalidate.sh tools/ports.sh "$oq/tools/"
cat > "$oq/bin/docker" << 'STUB'
#!/usr/bin/env bash
echo "$*" >> "$OQ_LOG"
case "$1 $2" in
	'ps -q') case "$*" in *"publish=8900"*) printf 'other-8900\nsite-8900\n' ;; *"publish=8901"*) echo site-8901 ;; esac ;;
	'inspect site-'*) pwd ;;
	'inspect other-'*) echo /somewhere/else ;;
esac
STUB
chmod +x "$oq/bin/docker"
oq_run() { ( cd "$oq" && PATH="$oq/bin:$PATH" OQ_LOG="$work/oq.log" CBUILD_PORT=8900 CBUILD_TESTS_PORT=8901 bash tools/opcache-revalidate.sh "$1" ) > /dev/null 2>&1; }
check "opcache-revalidate.sh sets lane 2's browser site to check its PHP on every request, and reloads it (D-3465)" "oq_run browser && grep -q '^exec -u root site-8900 sh -c .*opcache.validate_timestamps=1.*opcache.revalidate_freq=0.*conf.d/zz-cbuild-revalidate.ini' '$work/oq.log' && grep -qx 'exec -u root site-8900 apache2ctl -k graceful' '$work/oq.log' && ! grep -q 'exec .*other-8900' '$work/oq.log'"
check "and lane 2's integration site, by its own port (D-3465)" "oq_run tests && grep -qx 'exec -u root site-8901 apache2ctl -k graceful' '$work/oq.log'"
check "and both sites' starts run it (D-3465)" "grep -q 'opcache-revalidate.sh browser\"' .wp-env.json && grep -q 'opcache-revalidate.sh tests\"' .wp-env.tests.json"
check "the integration site is looked for in wp-env-site.sh alone (ALL-J-4)" "[ \"\$(grep -l 'com.docker.compose.service=wordpress --filter \"publish=\$CBUILD_TESTS_PORT\"' tools/*.sh | tr '\n' ' ')\" = 'tools/wp-env-site.sh ' ]"

# ALL-N-12 (D-2867): the Lighthouse summary's gates are lighthouserc.cjs's own, read from it, not a second copy: with
# the config's LCP gate moved to 3,000 ms, a median of 2,800 ms is not over, and the last line says 3,000.
lh="$work/lh"
mkdir -p "$lh/tmp/lhci/builder"
sed 's/maxNumericValue: 2500,/maxNumericValue: 3000,/' lighthouserc.cjs > "$lh/lighthouserc.cjs"
echo '{"audits":{"largest-contentful-paint":{"numericValue":2800},"total-blocking-time":{"numericValue":250},"cumulative-layout-shift":{"numericValue":0.02}},"categories":{"seo":{"score":0.92}}}' > "$lh/tmp/lhci/builder/1.report.json"
mkdir -p "$lh/tmp/lhci/review"
echo '{"audits":{"largest-contentful-paint":{"numericValue":2000},"total-blocking-time":{"numericValue":0},"cumulative-layout-shift":{"numericValue":0},"is-crawlable":{"score":0}},"categories":{"seo":{"score":0.61}}}' > "$lh/tmp/lhci/review/1.report.json"
# A page that can be indexed and scores under the floor is marked under it (the 1.11.0 audit 2's N2-4, D-3663).
mkdir -p "$lh/tmp/lhci/shop"
echo '{"audits":{"largest-contentful-paint":{"numericValue":2000},"total-blocking-time":{"numericValue":0},"cumulative-layout-shift":{"numericValue":0},"is-crawlable":{"score":1}},"categories":{"seo":{"score":0.85}}}' > "$lh/tmp/lhci/shop/1.report.json"
php tools/lhci-summary.php "$lh/tmp/lhci" "$lh/lighthouserc.cjs" > "$work/lh.out" 2>&1 || true
check "the Lighthouse summary marks a median against the config's own gate (ALL-N-12)" "grep -qF '| builder | 1 | 2,800 ms | 250 ms (over) | 0.020 | 0.92 |' '$work/lh.out' && grep -qF 'Gates: LCP 3,000 ms, TBT 200 ms, CLS 0.1, SEO 0.9 or more' '$work/lh.out'"
check "and says each page's SEO score, marked under its floor (NF-4, D-3643)" "grep -qF '| SEO |' '$work/lh.out' && grep -qF '| shop | 1 | 2,000 ms | 0 ms | 0.000 | 0.85 (under) |' '$work/lh.out'"
check "but a page that says noindex is not held to it, and says so (N2-4, D-3663)" "grep -qF '| review | 1 | 2,000 ms | 0 ms | 0.000 | 0.61 (not held: noindex) |' '$work/lh.out'"
echo 'module.exports = {};' > "$lh/lighthouserc.cjs"
check "and fails where the config names no gate for a metric (ALL-N-12)" "! php tools/lhci-summary.php '$lh/tmp/lhci' '$lh/lighthouserc.cjs' > '$work/lh.out' 2>&1 && grep -q 'lighthouserc.cjs names no maxNumericValue for largest-contentful-paint' '$work/lh.out'"
check "with the real config it says today's gates" "php tools/lhci-summary.php '$lh/tmp/lhci' > '$work/lh.out' && grep -qF 'Gates: LCP 2,500 ms, TBT 200 ms, CLS 0.1, SEO 0.9 or more, each on the median of the runs.' '$work/lh.out'"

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
pids=()
for n in $(seq 1 40); do
	php "$lp/request.php" "$root/tools/upgrade/loaded.php" "$n" > "$lp/request-$n.log" 2>&1 &
	pids+=("$!")
done
# Each request's own exit, so a red F7 says whether a request failed to run or a record was lost (M23, a lane's one
# red F7 that twenty runs since, four at once among them, did not repeat).
failed_requests=""
for n in $(seq 1 40); do
	wait "${pids[$((n - 1))]}" || failed_requests="$failed_requests $n"
done
for n in $failed_requests; do
	echo "F7: request $n exited non-zero:" >&2
	cat "$lp/request-$n.log" >&2
done
# shellcheck disable=SC2034 # read by check's eval.
recorded="$(php -r 'echo count( (array) json_decode( (string) file_get_contents( $argv[1] ), true ) );' "$lp/creative-skateboard-builder/tmp/upgrade/loaded-queue.json")"
check "every one of forty requests ran (F7)" '[ -z "$failed_requests" ]'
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
check "plugin-check.sh fails with Plugin Check's answer, and removes its copy all the same (F9)" "[ \"\$code\" != 0 ] && grep -q 'the check could not run' '$work/pc.out' && tail -n 1 '$work/pc.log' | grep -q 'rm -rf wp-content/plugins/cbuild-check'" # pipe-safe: tail -n 1 writes one line

# F8: the login form never comes, and what the browser had is kept: the site is an empty folder served on a port of its
# own, whose login page is a 404. It needs Playwright's Chromium. CI's static job has no browser, so the case says so and
# is left out there; the update's job, which has one and runs upload.mjs for real, sets CBUILD_REQUIRE_BROWSER=1 and runs
# it (D-1661).
if ! node -e "const fs=require('fs');process.exit(fs.existsSync(require('playwright').chromium.executablePath())?0:1)" 2> /dev/null; then
	if [ "${CBUILD_REQUIRE_BROWSER:-}" = 1 ]; then
		echo "FAILED: upload.mjs's case needs Playwright's Chromium, and CBUILD_REQUIRE_BROWSER=1 says it must run (F8)"
		fail=1
	else
		echo "skipped: upload.mjs keeps the failed page's picture and HTML (F8): no Playwright Chromium here; the update's job runs it"
	fi
else
# The site takes a port the system gives it and writes it down, as the busy page's below does (#285, D-2606): on a fixed
# 9989 a second checkout's run met the first's server, which then stopped under it, and upload.mjs reached nothing. The
# run starts only once the site answers, and a site that never does fails the case saying so, not upload.mjs's way.
up="$work/up"
mkdir -p "$up/site"
cat > "$up/server.py" << 'PY'
import functools, http.server, sys
Quiet = type('Quiet', (http.server.SimpleHTTPRequestHandler,), {'log_message': lambda self, *args: None})
server = http.server.HTTPServer(('127.0.0.1', 0), functools.partial(Quiet, directory=sys.argv[2]))
open(sys.argv[1] + '.part', 'w').write(str(server.server_address[1]))
__import__('os').rename(sys.argv[1] + '.part', sys.argv[1])
server.serve_forever()
PY
python3 "$up/server.py" "$up/port" "$up/site" > /dev/null 2>&1 &
server=$!
site=''
for _ in $(seq 1 300); do
	if [ -s "$up/port" ] && curl -s -o /dev/null "http://127.0.0.1:$(cat "$up/port")/"; then
		site="http://127.0.0.1:$(cat "$up/port")"
		break
	fi
	sleep 0.1
done
[ -n "$site" ] || echo "FAILED: the stand-in site for upload.mjs never answered (F8)"
set +e
( cd "$up" && CBUILD_UPLOAD_TIMEOUT=2000 node "$root/tools/upgrade/upload.mjs" "$up/none.zip" "${site:-http://127.0.0.1:1}" ) > "$up/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
kill "$server" 2> /dev/null || true
wait "$server" 2> /dev/null || true
check "upload.mjs keeps the failed page's picture and HTML, and still fails (F8)" "[ -n '$site' ] && [ \"\$code\" != 0 ] && [ -s '$up/tmp/upgrade/upload-failure.png' ] && grep -q 'File not found' '$up/tmp/upgrade/upload-failure.html' && grep -q 'upload-failure.png' '$up/out'"

# #275: a page whose main thread is busy past the step's wait. The step fails at its 2 s, and the picture is taken once
# the page answers, on a wait of its own, not the step's; given too short a wait of its own, the run says the picture
# was not kept, and why, and still fails.
stall="$work/stall"
mkdir -p "$stall"
cat > "$stall/server.py" << 'PY'
import http.server, sys
PAGE = b"<!doctype html><title>Busy</title><p>A busy page</p><script>setTimeout(function(){var e=Date.now()+5000;while(Date.now()<e){}},0)</script>"
class Busy(http.server.BaseHTTPRequestHandler):
    def do_GET(self):
        self.send_response(200)
        self.send_header('Content-Type', 'text/html')
        self.send_header('Content-Length', str(len(PAGE)))
        self.end_headers()
        self.wfile.write(PAGE)
    def log_message(self, *args):
        pass
server = http.server.HTTPServer(('127.0.0.1', 0), Busy)
open(sys.argv[1], 'w').write(str(server.server_address[1]))
server.serve_forever()
PY
python3 "$stall/server.py" "$stall/port" > /dev/null 2>&1 &
busy=$!
for _ in $(seq 1 300); do [ -s "$stall/port" ] && break; sleep 0.1; done
mkdir -p "$stall/kept" "$stall/short"
set +e
( cd "$stall/kept" && CBUILD_UPLOAD_TIMEOUT=2000 node "$root/tools/upgrade/upload.mjs" "$stall/none.zip" "http://127.0.0.1:$(cat "$stall/port")" ) > "$stall/kept/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
kept=$?
( cd "$stall/short" && CBUILD_UPLOAD_TIMEOUT=2000 CBUILD_CAPTURE_TIMEOUT=500 node "$root/tools/upgrade/upload.mjs" "$stall/none.zip" "http://127.0.0.1:$(cat "$stall/port")" ) > "$stall/short/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
short=$?
# screens.mjs on the same busy page, with too short a wait for its picture: it says the picture was not kept, and does
# not say it is in place (ALL-I2-3, D-3369).
mkdir -p "$stall/screens"
( cd "$stall/screens" && CBUILD_PORT="$(cat "$stall/port")" CBUILD_UPLOAD_TIMEOUT=2000 CBUILD_CAPTURE_TIMEOUT=500 node "$root/tools/upgrade/screens.mjs" plugins.php ) > "$stall/screens/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
screens=$?
set -e
kill "$busy" 2> /dev/null || true
wait "$busy" 2> /dev/null || true
check "screens.mjs says when the failed screen's picture was not kept, and still fails (ALL-I2-3)" "[ \"\$screens\" != 0 ] && [ ! -e '$stall/screens/tmp/upgrade/screens-failure.png' ] && grep -q 'The failed page.s picture was not kept' '$stall/screens/out' && ! grep -q 'its picture and HTML are in' '$stall/screens/out'"
check "upload.mjs keeps the picture of a page busy past the step's wait, on a wait of its own (#275)" "[ \"\$kept\" != 0 ] && [ -s '$stall/kept/tmp/upgrade/upload-failure.png' ] && grep -q 'A busy page' '$stall/kept/tmp/upgrade/upload-failure.html'"
check "and says why when the picture's own wait runs out, and still fails (#275)" "[ \"\$short\" != 0 ] && [ ! -e '$stall/short/tmp/upgrade/upload-failure.png' ] && grep -q 'The failed page.s picture was not kept' '$stall/short/out'"
fi

# F9 and S6: build-zip.sh in a throwaway repository, with stand-ins for npm and composer.
bz="$work/bz"
git init -q -b main "$bz"
mkdir -p "$bz/tools" "$bz/bin" "$bz/src" "$bz/build"
cp tools/build-zip.sh tools/plugin-version.sh "$bz/tools/"
printf '<?php\n/**\n * Version: 1.0.0\n */\ndefine( '"'"'CBUILD_VERSION'"'"', '"'"'1.0.0'"'"' );\n' > "$bz/creative-skateboard-builder.php"
printf 'Stable tag: 1.0.0\n' > "$bz/readme.txt"
printf '{ "version": "1.0.0" }\n' > "$bz/package.json"
printf '{}\n' > "$bz/composer.json"
printf '{}\n' > "$bz/composer.lock"
printf 'tmp\nbin\n' > "$bz/.distignore"
printf 'tmp/\nbin/\nbuild/\n/coverage/\n*.log\n' > "$bz/.gitignore"
echo 'built' > "$bz/build/index.js"
# No empty folder: build-zip.sh refuses a stage with one (D-1555).
printf '<?php\n' > "$bz/src/Plugin.php"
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

# ALL-J-3 (D-2866): what git ignores never ships, whatever .distignore lists: a run's log and a coverage report left in
# the tree. build/ is ignored too and ships, built; a new file git does not ignore ships as well.
echo 'a run left this' > "$bz/infection.log"
mkdir -p "$bz/coverage" && echo '<html>' > "$bz/coverage/index.html"
echo '<?php' > "$bz/src/New.php"
rm -f "$bz/tmp/"*.zip*
check "a file git ignores, a log or a coverage report, is not in the zip (ALL-J-3)" "CBUILD_BUILT=1 bz_run && unzip -Z1 '$bz/tmp/creative-skateboard-builder-1.0.0.zip' > '$work/bz.list' && ! grep -q -e 'infection.log' -e '/coverage/' '$work/bz.list'"
check "build/ and a new file git does not ignore still are" "grep -qx 'creative-skateboard-builder/build/index.js' '$work/bz.list' && grep -qx 'creative-skateboard-builder/src/New.php' '$work/bz.list'"
rm -rf "$bz/infection.log" "$bz/coverage" "$bz/src/New.php"

# ALL-J-2 (D-2867): the domain run's shard count has a name of its own, CBUILD_COVERAGE_DOMAIN_SHARDS, and is a number.
# CBUILD_COVERAGE_SHARDS is coverage-all.sh's folder of CI's shard reports, which coverage.sh read as its count.
set +e
CBUILD_COVERAGE_DOMAIN_SHARDS=tmp/shards bash tools/coverage.sh > "$work/cov.out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "coverage.sh refuses a shard count that is no number, before it runs anything (ALL-J-2)" "[ \"\$code\" = 2 ] && grep -q 'CBUILD_COVERAGE_DOMAIN_SHARDS is a number of shards from 1 up, not tmp/shards' '$work/cov.out'"
check "and reads no CBUILD_COVERAGE_SHARDS, the merged run's folder (ALL-J-2)" "! grep -qF '{CBUILD_COVERAGE_SHARDS' tools/coverage.sh && grep -qF '{CBUILD_COVERAGE_SHARDS' tools/coverage-all.sh"

# D-3736: a domain shard that hangs is stopped at its own limit and named, with its files and its log's tail, not left for
# the CI job's timeout, which cancelled the step after 16 silent minutes. A stand-in php: shard 1's list holds a.php, whose
# run sleeps; the other shard ends at once.
cov="$work/cov"
# The stub's sleep carries a number of this run's own, so the check below finds its sleep, not another checkout's
# (another worktree running this selftest, or any "sleep 60" on the machine, failed it: M22, 19 Dec).
hang="60.$$"
mkdir -p "$cov/bin" "$cov/tools" "$cov/src/Domain" "$cov/tmp"
cp tools/coverage.sh tools/coverage-path-pick.sh tools/coverage-driver.sh tools/domain-present.sh tools/domain-phpunit.sh "$cov/tools/"
echo '<?php' > "$cov/src/Domain/X.php"
printf '<?php // a longer file, so it goes first, to shard 1\n// padding padding padding padding\n' > "$cov/a.php"
echo '<?php' > "$cov/b.php"
printf '%s\n' '#!/usr/bin/env bash' \
	'case "$*" in' \
	'	"-m") echo xdebug ;;' \
	'	-r*) echo 8.5.0 ;;' \
	'	*--list-test-files*) if [ -n "${CBUILD_STUB_FILES:-}" ]; then for n in $(seq 1 "$CBUILD_STUB_FILES"); do echo " - f$n.php"; done; else printf " - a.php\n - b.php\n"; fi ;;' \
	'	*--path-coverage*)' \
	'		args="$*"; list="${args#*--test-files-file }"; list="${list%% *}"' \
	'		if grep -q a.php "$list"; then echo "stub shard hangs"; exec sleep '"$hang"'; fi ;;' \
	'esac' > "$cov/bin/php"
chmod +x "$cov/bin/php"
git -C "$cov" init -q -b main
git -C "$cov" -c user.email=selftest@example.com -c user.name=selftest -c commit.gpgsign=false commit -q --allow-empty -m base
cov_started="$SECONDS"
set +e
( cd "$cov" && PATH="$cov/bin:$PATH" CBUILD_COVERAGE_DOMAIN_SHARDS=2 CBUILD_COVERAGE_SHARD_SECONDS=2 bash tools/coverage.sh > "$work/cov-hang.out" 2>&1 )
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
cov_took=$((SECONDS - cov_started))
check "a domain shard that hangs is stopped at its limit, the run fails, and the report names it (D-3736)" "[ \"\$code\" = 1 ] && [ '$cov_took' -lt 40 ] && grep -q 'shard 1 ran past its 2 seconds' '$work/cov-hang.out'"
check "with its files and the end of its log, and the shard that ended is not blamed (D-3736)" "grep -qx '  a.php' '$work/cov-hang.out' && grep -qx 'stub shard hangs' '$work/cov-hang.out' && grep -q 'shard 2: 1 files, done' '$work/cov-hang.out' && ! grep -q 'shard 2 ran past' '$work/cov-hang.out'"
check "and leaves no shard process behind (D-3736)" "! pgrep -f 'sleep $hang' > /dev/null"
# The path run's shard count is not the cores': its cost grows faster than its tests, so a runner of four cores that took
# four shards gave one of them 21 minutes where sixteen gave the longest four (D-3736).
printf '#!/usr/bin/env bash\necho 2\n' > "$cov/bin/nproc"
chmod +x "$cov/bin/nproc"
for n in $(seq 1 30); do echo '<?php' > "$cov/f$n.php"; done
( cd "$cov" && PATH="$cov/bin:$PATH" CBUILD_STUB_FILES=30 bash tools/coverage.sh > "$work/cov-count.out" 2>&1 )
check "the domain's path run takes sixteen shards whatever the cores, and CBUILD_COVERAGE_DOMAIN_SHARDS still sets it (D-3736)" "[ -s '$cov/tmp/coverage-domain-16.txt' ] && [ ! -e '$cov/tmp/coverage-domain-17.txt' ] && ( cd '$cov' && PATH=$cov/bin:\$PATH CBUILD_STUB_FILES=30 CBUILD_COVERAGE_DOMAIN_SHARDS=3 bash tools/coverage.sh > /dev/null 2>&1; [ -s tmp/coverage-domain-3.txt ] && [ ! -e tmp/coverage-domain-4.txt ] )"
set +e
( cd "$cov" && PATH="$cov/bin:$PATH" CBUILD_COVERAGE_SHARD_SECONDS=0 bash tools/coverage.sh > "$work/cov-zero.out" 2>&1 )
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "a shard limit that is no number from 1 up is refused (D-3736)" "[ \"\$code\" = 2 ] && grep -q 'CBUILD_COVERAGE_SHARD_SECONDS is a number of seconds' '$work/cov-zero.out'"

# D-3741: the domain's path coverage runs only when the change can alter it. A repository on main holding the stand-in
# tree, a base commit, and a change per case; the stand-in php's shard list is three files that end at once.
cp tools/coverage-path-pick.sh "$cov/tools/"
mkdir -p "$cov/tests/Unit" "$cov/docs"
touch "$cov/tests/Unit/.gitkeep" "$cov/docs/.gitkeep"
printf 'bin/\ntmp/\n' > "$cov/.gitignore"
printf '{\n"name": "a",\n"require": {\n"php": ">=8.5"\n}\n}\n' > "$cov/composer.json"
git -C "$cov" add -A
git -C "$cov" -c user.email=selftest@example.com -c user.name=selftest -c commit.gpgsign=false commit -q -m tree
cov_base="$(git -C "$cov" rev-parse HEAD)"
# cov_case <change command> [VAR=value...]: the change made, coverage.sh run, the tree put back; "ran" or "skipped".
cov_case() {
	local change="$1"
	shift
	rm -f "$cov"/tmp/coverage-domain-*.txt
	( cd "$cov" && eval "$change" )
	( cd "$cov" && env PATH="$cov/bin:$PATH" CBUILD_DIFF_BASE="$cov_base" CBUILD_STUB_FILES=3 "$@" bash tools/coverage.sh > "$work/cov-pick.out" 2>&1 ) || echo "coverage.sh failed" >&2
	git -C "$cov" reset -q --hard "$cov_base"
	git -C "$cov" clean -fdq
	if [ -e "$cov/tmp/coverage-domain-1.txt" ]; then echo ran; else echo skipped; fi
}
check "a change to docs alone skips the path run, says why and passes (D-3741)" "[ \"\$(cov_case 'echo x > docs/a.md')\" = skipped ] && grep -qF 'Domain path coverage: skipped, nothing it measures changed since $cov_base' '$work/cov-pick.out'"
check "a change in src/Domain runs it (D-3741)" "[ \"\$(cov_case 'echo // >> src/Domain/X.php')\" = ran ]"
check "a unit test that names a domain class runs it (D-3741)" "[ \"\$(cov_case \"printf '<?php\nuse CreativeBranding\\\\SkateboardBuilder\\\\Domain\\\\Fit\\\\Fit;\n' > tests/Unit/AFitTest.php\")\" = ran ]"
check "a unit test that names none does not (D-3741)" "[ \"\$(cov_case \"printf '<?php\nuse CreativeBranding\\\\SkateboardBuilder\\\\Admin\\\\Screen;\n' > tests/Unit/AScreenTest.php\")\" = skipped ]"
check "composer.lock runs it (D-3741)" "[ \"\$(cov_case 'echo {} > composer.lock')\" = ran ]"
check "the PHP version in composer.json runs it, another line of it does not (D-3741)" "[ \"\$(cov_case \"sed -i.bak 's/>=8.5/>=8.6/' composer.json\")\" = ran ] && [ \"\$(cov_case \"sed -i.bak 's/\\\"name\\\": \\\"a\\\"/\\\"name\\\": \\\"b\\\"/' composer.json\")\" = skipped ]"
check "phpunit's config and the bootstrap run it (D-3741)" "[ \"\$(cov_case 'echo x > phpunit-domain.xml.dist')\" = ran ] && [ \"\$(cov_case 'echo x > tests/bootstrap-domain.php')\" = ran ]"
check "CBUILD_COVERAGE_PATH=always runs it on a docs-only change (D-3741)" "[ \"\$(cov_case 'echo x > docs/a.md' CBUILD_COVERAGE_PATH=always)\" = ran ]"
check "a base that is no commit runs it, as nothing is known (D-3741)" "[ \"\$(cov_case 'echo x > docs/a.md' CBUILD_DIFF_BASE=nowhere)\" = ran ]"

# ALL-N-5 (D-2867): the manifest's changelog is the shop owner's, and a decision number of any length is refused in
# it, not one of three digits alone, as every decision since D-1000 is longer.
rm_="$work/rm"
mkdir -p "$rm_/tools" "$rm_/tmp"
cp tools/release-manifest.php "$rm_/tools/"
printf '<?php\n/**\n * Version: 1.0.0\n */\n' > "$rm_/creative-skateboard-builder.php"
echo zip > "$rm_/tmp/creative-skateboard-builder-1.0.0.zip"
manifest() { # <changelog line>
	printf 'Stable tag: 1.0.0\nRequires at least: 7.0\nRequires PHP: 8.5\nTested up to: 7.2\n\n== Changelog ==\n\n= 1.0.0 =\n* %s\n' "$1" > "$rm_/readme.txt"
	php "$rm_/tools/release-manifest.php" "$rm_/tmp/creative-skateboard-builder-1.0.0.zip" > "$work/rm.out" 2>&1
}
check "the manifest takes a changelog line written for a shop owner" "manifest 'A shopper can add a graphic of their own.' && grep -q '\"version\": \"1.0.0\"' '$work/rm.out'"
check "and refuses one with a four-digit decision number (ALL-N-5)" "! manifest 'A shopper can add a graphic of their own (D-2700).' && grep -q 'no decision numbers' '$work/rm.out'"
check "and one with a three-digit one, as before" "! manifest 'The fit engine reads each spec (D-123).'"

# The 1.9.0 audit's ALL-H-5 (D-2320): a release's zip, under CBUILD_RELEASE=1 as release.yml's build job sets it, is
# refused while CHANGELOG.md has no entry for the version or a fragment is left in changelog.d/; any other build is not.
mkdir -p "$bz/changelog.d"
printf 'changelog.d\n' >> "$bz/.distignore"
printf '# Changelog\n\n## [Unreleased]\n\n## [0.9.0] - 2026-11-20\n' > "$bz/CHANGELOG.md"
printf '### Fixed\n\n- A thing.\n' > "$bz/changelog.d/lane-thing.md"
set +e
CBUILD_RELEASE=1 CBUILD_BUILT=1 bz_run
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "a release's zip is refused with no changelog entry for its version and a fragment left (ALL-H-5)" "[ \"\$code\" != 0 ] && grep -q 'CHANGELOG.md has no entry for 1.0.0' '$work/bz.out' && grep -q 'changelog.d/lane-thing.md' '$work/bz.out'"
check "any other build is not held to it (ALL-H-5)" "CBUILD_BUILT=1 bz_run"
rm "$bz/changelog.d/lane-thing.md"
printf '# Changelog\n\n## [Unreleased]\n\n## [1.0.0] - 2026-12-08\n\n### Fixed\n\n- A thing.\n' > "$bz/CHANGELOG.md"
check "a release's zip is made once the changelog is assembled (ALL-H-5)" "CBUILD_RELEASE=1 CBUILD_BUILT=1 bz_run"

# The 1.9.0 audit's ALL-H2-3 (D-2323): the variants' database servers are named for the lane's integration site, so two
# lanes' runs never share or remove each other's; matrix-db.sh reuses a running server only on this lane's network.
iv="$work/iv"
mkdir -p "$iv/tools" "$iv/bin"
cp tools/integration-variants.sh tools/matrix-db.sh tools/ports.sh "$iv/tools/"
printf '#!/usr/bin/env bash\necho "integration $CBUILD_DB_HOST" >> "$IV_LOG"\n' > "$iv/tools/integration.sh"
printf '#!/usr/bin/env bash\nnetwork=lane-net\ndatabase=tests\n' > "$iv/tools/wp-env-site.sh"
cat > "$iv/bin/docker" << 'STUB'
#!/usr/bin/env bash
echo "docker $*" >> "$IV_LOG"
case "$1" in
	ps) printf '%s\n' ${IV_PS:-} ;;
	inspect) echo "${IV_NET:-lane-net}" ;;
esac
exit 0
STUB
chmod +x "$iv/bin/docker"
( cd "$iv" && PATH="$iv/bin:$PATH" IV_LOG="$work/iv.log" IV_PS='cbuild-mysql84 cbuild-mariadb1011' CBUILD_TESTS_PORT=8901 bash tools/integration-variants.sh databases ) > /dev/null 2>&1 || true
check "lane 2's database variants run on servers named for its port (ALL-H2-3)" "grep -qx 'integration cbuild-mysql84-8901' '$work/iv.log' && grep -qx 'integration cbuild-mariadb1011-8901' '$work/iv.log'"
check "and remove only those, not another lane's (ALL-H2-3)" "grep -q '^docker rm' '$work/iv.log' && [ -z \"\$(grep '^docker rm' '$work/iv.log' | grep -v -- '-8901\$')\" ]"
: > "$work/iv.log"
# D-3864: CI runs each variant in a job of its own, so a variant's name runs it alone, and an unknown one stops the run.
( cd "$iv" && PATH="$iv/bin:$PATH" IV_LOG="$work/iv.log" CBUILD_TESTS_PORT=8901 bash tools/integration-variants.sh hpos-off ) > "$work/iv.out" 2>&1
check "one variant named runs that variant alone, and passes (D-3864)" "[ \"\$(grep -c '^integration' '$work/iv.log')\" = 1 ] && grep -q 'Variant hpos-off: passed' '$work/iv.out' && grep -q '(hpos-off): 1 ran, 1 passed' '$work/iv.out'"
: > "$work/iv.log"
( cd "$iv" && PATH="$iv/bin:$PATH" IV_LOG="$work/iv.log" CBUILD_TESTS_PORT=8901 bash tools/integration-variants.sh mysql84,hpos-sync ) > "$work/iv.out" 2>&1
check "variants joined by commas run those, and no other (D-3864)" "grep -qx 'integration cbuild-mysql84-8901' '$work/iv.log' && [ \"\$(grep -c '^integration' '$work/iv.log')\" = 2 ] && grep -q '2 ran, 2 passed' '$work/iv.out'"
: > "$work/iv.log"
iv_status=0
( cd "$iv" && PATH="$iv/bin:$PATH" IV_LOG="$work/iv.log" bash tools/integration-variants.sh hpos-of ) > "$work/iv.out" 2>&1 || iv_status=$?
check "an unknown variant stops the run before any variant runs (D-3864)" "[ '$iv_status' = 2 ] && [ ! -s '$work/iv.log' ] && grep -q 'Unknown variant: hpos-of' '$work/iv.out'"
: > "$work/iv.log"
( cd "$iv" && PATH="$iv/bin:$PATH" IV_LOG="$work/iv.log" IV_PS=cbuild-x-8901 IV_NET=other-net bash tools/matrix-db.sh mysql:8.4 cbuild-x-8901 ) > /dev/null 2>&1 || true
check "matrix-db.sh starts its own server where the one running by that name is on another network (ALL-H2-3)" "grep -q '^docker run -d --name cbuild-x-8901 --network lane-net' '$work/iv.log'"
: > "$work/iv.log"
( cd "$iv" && PATH="$iv/bin:$PATH" IV_LOG="$work/iv.log" IV_PS=cbuild-x-8901 bash tools/matrix-db.sh mysql:8.4 cbuild-x-8901 ) > /dev/null 2>&1 || true
check "and reuses one on its own network (ALL-H2-3)" "! grep -q '^docker run' '$work/iv.log'"

# The 1.12.0 audit's T-1 (D-3731): the benchmarks run under a persistent object cache in CI, so the 'persistent' caps in
# tests/Benchmark are held. The Redis leg is one of the workflow's legs, and its job brings the cache up, runs the
# benchmarks and takes the cache down, in that order, the removal whatever the result.
check "CI has a leg that runs the benchmarks with Redis (T-1)" "grep -qF \"newest benchmarks-redis tests)\" .github/workflows/ci.yml"
check "its job runs the benchmarks between the object cache's up and down, and removes it always (T-1)" "awk '/matrix.part == .benchmarks-redis./ { on = 1 } on && /object-cache.sh up/ { up = NR } on && /test:benchmark:integration/ && up { run = NR } on && /always\\(\\)/ { alw = 1 } on && /object-cache.sh down/ && run { down = NR } END { exit ! ( up && run > up && down > run && alw ) }' .github/workflows/ci.yml"

# The 1.9.0 audit's ALL-H-1 (D-2322): the update runs and checks every queue group the plugin files jobs in
# (Install\QueueGroups::all()), the upkeep group's with the plugin's own, and the seed queues each upkeep job.
groups="$(php -r 'define( "ABSPATH", "/" ); require "vendor/autoload.php"; echo implode( " ", \CreativeBranding\SkateboardBuilder\Install\QueueGroups::all() );')"
upkeep="$(php -r 'define( "ABSPATH", "/" ); require "vendor/autoload.php"; echo implode( " ", \CreativeBranding\SkateboardBuilder\Port\Upkeep::jobs() );')"
check "upgrade.sh's queue groups are QueueGroups::all() ($groups) (ALL-H-1)" "[ \"\$(sed -n 's/^groups=(\\(.*\\))\$/\\1/p' tools/upgrade.sh)\" = '$groups' ]"
check "and its job runs and failed-job checks read each group, not the plugin's alone (ALL-H-1)" "! grep -q 'action list --group=\"\\?\\(\\\$slug\\|creative-skateboard-builder\\)\"\\? ' tools/upgrade.sh && ! grep -q 'action-scheduler run --group=creative-skateboard-builder ' tools/upgrade.sh"
check "the seed queues each upkeep job ($upkeep), read from Upkeep::jobs(), in its group (ALL-H-1)" "grep -qF 'SkateboardBuilder\\Port\\Upkeep::jobs()' tools/upgrade/seed.php && grep -qF '\$upkeep::GROUP' tools/upgrade/seed.php"

# ALL-N-6 (D-2866): every script in tools/upgrade/ is run by the update or by a tool, none by hand alone, and the update
# draws the straddling page before the graph checks replace the copy's files.
unrun=''
for script in tools/upgrade/*; do
	name="$(basename "$script")"
	# A module another of these scripts imports is run by that script (D-3120).
	if grep -qF "upgrade/$name" tools/*.sh tools/upgrade/*.sh tools/*.mjs tests/Support/*.php tests/Unit/Tools/*.php package.json composer.json .github/workflows/*.yml 2> /dev/null; then continue; fi
	# And a PHP file another of them requires, as graph.php and straddle.php require replace.php.
	grep -qF "require_once __DIR__ . '/$name';" tools/upgrade/*.php 2> /dev/null && continue
	grep -qF "from './$name'" tools/upgrade/*.mjs 2> /dev/null || unrun="$unrun $name"
done
check "nothing in tools/upgrade/ is left for a hand to run:${unrun:- none} (ALL-N-6)" '[ -z "$unrun" ]'
check "upgrade.sh draws the straddling page on a kit with a deck step, before the graph checks (ALL-N-6)" "awk '/upgrade\\/seed.php\" deck/ { d = NR } /upgrade\\/straddle.php/ && d { s = NR } /upgrade\\/graph.php\" check/ && s { ok = 1 } END { exit !ok }' tools/upgrade.sh && grep -qF \"'deck' === ( \\\$cbuild_args[0]\" tools/upgrade/seed.php"
check "graph.php lists each service's methods by name, not in the order a parent class declares them (D-3699)" "grep -qF 'ksort( \$methods );' tools/upgrade/graph.php"

# ALL-N-8 (D-2866): the zip lifecycle keeps the plugin's data before its first step uninstalls it, and puts it back as
# it ends, as the update does (D-1022): the browser tests' shop set again, what was kept put back, and the two compared.
# A stand-in npx answers WP-CLI: five kits read before, nothing where the lifecycle reads the site's state, so the run
# stops at its first step and what it does on the way out is all there is to read.
zl="$work/zl"
mkdir -p "$zl/tools/upgrade" "$zl/bin" "$zl/src/Install/Migrations" "$zl/tmp"
cp tools/zip-lifecycle.sh tools/docker-retry.sh tools/plugin-version.sh "$zl/tools/"
cp tools/upgrade/wp.sh "$zl/tools/upgrade/"
[ ! -f tools/site-kept.sh ] || cp tools/site-kept.sh "$zl/tools/"
printf "<?php\nconst VERSION = '12';\n" > "$zl/src/Install/Migrations/MigrationRegistry.php"
cat > "$zl/tools/build-zip.sh" << 'STUB'
#!/usr/bin/env bash
mkdir -p tmp/stage/creative-skateboard-builder && echo '<?php' > tmp/stage/creative-skateboard-builder/creative-skateboard-builder.php
( cd tmp/stage && zip -qr ../creative-skateboard-builder-1.0.0.zip creative-skateboard-builder )
echo tmp/creative-skateboard-builder-1.0.0.zip
STUB
printf '#!/usr/bin/env bash\necho "e2e-site" >> "$ZL_LOG"\n' > "$zl/tools/e2e-site.sh"
cat > "$zl/bin/npx" << 'STUB'
#!/usr/bin/env bash
echo "$*" >> "$ZL_LOG"
case "$*" in
	*'keep.php save '*) echo "${ZL_KITS:-5}" ;;
	*'keep.php check '*) echo "${ZL_LEFT:-0 5}" ;;
esac
STUB
chmod +x "$zl/bin/npx"
zl_run() { ( cd "$zl" && PATH="$zl/bin:$PATH" ZL_LOG="$work/zl.log" bash tools/zip-lifecycle.sh ) > "$work/zl.out" 2>&1; }
: > "$work/zl.log"
zl_run || true
check "the zip lifecycle keeps the plugin's data before it uninstalls it (ALL-N-8)" "awk '/keep.php save / { k = NR } /plugin uninstall creative-skateboard-builder / && k { ok = 1 } END { exit !ok }' '$work/zl.log'"
check "and as it ends sets the browser tests' shop again, puts back what it kept and checks it (ALL-N-8)" "awk '/plugin activate creative-skateboard-builder/ { a = NR } /^e2e-site\$/ && a { e = NR } /keep.php put / && e { p = NR } /keep.php check / && p { ok = 1 } END { exit !ok }' '$work/zl.log'"
: > "$work/zl.log"
ZL_LEFT='2 5' zl_run || true
check "it says so when what it kept is not all back (ALL-N-8)" "grep -q 'zip lifecycle: the site was not left as the run found it: 2 of the plugin.s data missing' '$work/zl.out'"
: > "$work/zl.log"
ZL_KITS=0 zl_run || true
check "a site with no kit that reads, as CI's, has no shop to set again" "grep -q 'keep.php save ' '$work/zl.log' && ! grep -q -e '^e2e-site\$' -e 'keep.php put ' '$work/zl.log'"
# The 1.11.0 audit's ALL-I-1 (D-3349): a run that goes through every step, on a site with kits, ends green and puts
# back the file it kept. Step 5 named the preferences it read `kept`, the name of that file, so the trap asked keep.php
# for a file named "core/edit-post" and a passing run ended red with nothing put back. Stand-ins answer each step's
# reads in turn, and Docker's for the PHP 7.4 uninstall.
cp tools/ports.sh "$zl/tools/"
cat > "$zl/bin/npx" << 'STUB'
#!/usr/bin/env bash
echo "$*" >> "$ZL_LOG"
case "$*" in
	*'keep.php save '*) echo 5 ;;
	*'keep.php check '*) echo '0 5' ;;
	*'test -d '*) exit 1 ;;
	*'--field=status'*) echo active ;;
	*'echo implode'*) echo core/edit-post ;;
	*cbuild_db_version*)
		n="$(wc -l < "$ZL_STATES")"
		sed -n "$((n + 1))p" "$ZL_STEPS"
		echo >> "$ZL_STATES"
		;;
esac
STUB
cat > "$zl/bin/docker" << 'STUB'
#!/usr/bin/env bash
case "$*" in
	'ps -q --filter label=com.docker.compose.service=wordpress'*) echo site ;;
	'ps -q --filter label=com.docker.compose.service=cli'*) echo cli ;;
	*'.Mounts'*) echo "$ZL_HERE" ;;
	*'com.docker.compose.project'*) echo project ;;
	*'.NetworkSettings.Networks'*) echo network ;;
	*'.Config.Env'*) echo WORDPRESS_DB_HOST=mysql ;;
	*'.Config.User'*) echo 33 ;;
	*'PHP_VERSION'*) echo 7.4.33 ;;
	*'plugin uninstall'*) echo 'Success: Uninstalled 1 of 1 plugins.' ;;
esac
STUB
chmod +x "$zl/bin/npx" "$zl/bin/docker"
printf '%s\n' 'none|0|0|0|0' '12|3|3|2|0' '12|3|3|2|0' 'none|0|0|0|0' '12|3|3|2|0' 'none|0|0|0|0' > "$work/zl.steps"
: > "$work/zl.log"
: > "$work/zl.states"
zl_whole=0
( cd "$zl" && PATH="$zl/bin:$PATH" CBUILD_DOCKER=docker ZL_LOG="$work/zl.log" ZL_STEPS="$work/zl.steps" ZL_STATES="$work/zl.states" ZL_HERE="$(cd "$zl" && pwd)" bash tools/zip-lifecycle.sh ) > "$work/zl.out" 2>&1 || zl_whole=$?
check "a run through every step on a site with kits ends green (ALL-I-1)" "[ '$zl_whole' = 0 ] && grep -q '^Zip lifecycle: ' '$work/zl.out'"
check "and puts back the file it kept, not the preferences step 5 read (ALL-I-1)" "grep -qF 'keep.php put wp-content/plugins/creative-skateboard-builder/tmp/lifecycle-kept.txt' '$work/zl.log' && ! grep -qF 'keep.php put core/edit-post' '$work/zl.log'"
check "upgrade.sh puts the site back through the same lines (ALL-N-8)" "grep -q '^source tools/site-kept.sh' tools/upgrade.sh && grep -q 'put_back ' tools/upgrade.sh && ! grep -q 'keep.php' tools/upgrade.sh tools/zip-lifecycle.sh"

# The 1.9.0 audit's ALL-H-4 (D-2321): the SBOM tools are fetched at run time, after the zip is built and before it is
# hashed and published; release-dry-run.sh stops if the zip changed while they ran.
rd="$work/rd"
mkdir -p "$rd/tools" "$rd/tmp"
cp tools/release-dry-run.sh "$rd/tools/"
printf '#!/usr/bin/env bash\necho built > tmp/creative-skateboard-builder-1.0.0.zip\necho tmp/creative-skateboard-builder-1.0.0.zip\n' > "$rd/tools/build-zip.sh"
printf '#!/usr/bin/env bash\n[ -z "${RD_TAMPER:-}" ] || echo changed >> tmp/creative-skateboard-builder-1.0.0.zip\n' > "$rd/tools/sbom.sh"
printf '<?php\nfwrite( STDERR, "manifest reached\\n" );\nexit( 1 );\n' > "$rd/tools/release-manifest.php"
set +e
( cd "$rd" && RD_TAMPER=1 bash tools/release-dry-run.sh ) > "$work/rd.out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "the release dry run stops when the zip changed while the SBOM tools ran (ALL-H-4)" "[ \"\$code\" != 0 ] && grep -q 'changed while the SBOMs were made' '$work/rd.out' && ! grep -q 'manifest reached' '$work/rd.out'"
( cd "$rd" && bash tools/release-dry-run.sh ) > "$work/rd.out" 2>&1 || true
check "and goes on to the manifest when it did not (ALL-H-4)" "grep -q 'manifest reached' '$work/rd.out'"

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

# B11: the recorder hears an admin screen the harness flags, as the screens kind and joined to the admin kind, and no
# other; and upgrade.sh opens each screen that builds the admin's form while the recorder is in place, before the update.
sc="$work/sc"
mkdir -p "$sc/creative-skateboard-builder/tmp/upgrade"
echo 1.6.0 > "$sc/creative-skateboard-builder/tmp/upgrade/loaded-from.txt"
printf '<?php\n/* Version: 1.6.0 */\n' > "$sc/main.php"
cat > "$sc/screen.php" << 'PHP'
<?php
define( 'ABSPATH', __DIR__ );
define( 'WP_PLUGIN_DIR', __DIR__ );
define( 'CBUILD_VERSION', '1.6.0' );
define( 'CBUILD_FILE', __DIR__ . '/main.php' );
$GLOBALS['cbuild_hooks'] = array();
function add_filter( $hook, $callback ) { $GLOBALS['cbuild_hooks'][ $hook ][] = $callback; }
function add_action( $hook, $callback ) { add_filter( $hook, $callback ); }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function get_file_data( $file, $headers ) { return array( 'version' => '1.6.0' ); }
require $argv[1];
eval( 'namespace CreativeBranding\SkateboardBuilder\Admin\Form; final class Field {}' );
if ( 'flagged' === $argv[2] ) {
	$_GET['cbuild_measure'] = '1';
}
foreach ( $GLOBALS['cbuild_hooks']['admin_footer'] ?? array() as $callback ) {
	$callback();
}
PHP
up="$sc/creative-skateboard-builder/tmp/upgrade"
php "$sc/screen.php" "$root/tools/upgrade/loaded.php" plain 2> /dev/null || true
# shellcheck disable=SC2034 # read by check's eval.
unflagged="$(ls "$up")"
printf '%s\n' '["CreativeBranding\\SkateboardBuilder\\Plugin"]' > "$up/loaded-admin.json"
php "$sc/screen.php" "$root/tools/upgrade/loaded.php" flagged 2> /dev/null || true
check "the recorder hears a flagged admin screen as the screens kind and joins it to the admin kind, and no screen unflagged (B11)" \
	'[ "$unflagged" = loaded-from.txt ] && grep -qF "Admin\\\\Form\\\\Field" "$up/loaded-screens.json" 2> /dev/null && grep -qF "Admin\\\\Form\\\\Field" "$up/loaded-admin.json" && grep -qF "SkateboardBuilder\\\\Plugin" "$up/loaded-admin.json"'
check "upgrade.sh opens the Builder page's tabs, the settings tab, a part's and each kit's edit screen with the recorder in place, and checks they were heard, before the update (B11)" "awk '
	/cp .*loaded\.php wp-content\/mu-plugins\/cbuild-loaded\.php/ && !l { l = NR }
	/\"admin\.php\?page=cbuild\" \"admin\.php\?page=cbuild&tab=import\" \"admin\.php\?page=cbuild&tab=check\" \"admin\.php\?page=wc-settings&tab=cbuild\" \"post\.php\?post=\\\$\{part\}&action=edit\"/ && !s { s = NR }
	/screens\+=\(\"post\.php\?post=\\\$\{kit\}&action=edit\"\)/ && !k { k = NR }
	/node tools\/upgrade\/screens\.mjs/ && !n { n = NR }
	/\[ -s tmp\/upgrade\/loaded-screens\.json \]/ && !c { c = NR }
	/node tools\/upgrade\/upload\.mjs/ && !u { u = NR }
	END { exit !(l && l < s && s < k && k < n && n < c && c < u) }' tools/upgrade.sh"

# F10: a load of the config, a Chromium-only listing (whose specs may not load without a site), makes no folder in
# $TMPDIR.
tmpdir="$work/tmpdir"
mkdir -p "$tmpdir"
TMPDIR="$tmpdir" CBUILD_PORT=8902 npx playwright test --list --project=chromium-desktop > "$work/list.out" 2>&1 || true
# shellcheck disable=SC2034 # read by check's eval.
made="$(find "$tmpdir" -maxdepth 1 -name 'cbuild-firefox-home-*' | wc -l | tr -d ' ')"
check "Playwright's config makes no Firefox home in \$TMPDIR (F10)" '[ "$made" = 0 ] && grep -q "Listing tests" "$work/list.out"'

# G1: a throwaway repository with two checkouts; stand-ins for curl, npm, npx and composer note each lane's commands.
fs="$work/fs"
mkdir -p "$fs/main/tools" "$fs/bin"
cp tools/full-set.sh tools/lane.sh tools/lock.sh tools/ports.sh tools/deps-digest.sh "$fs/main/tools/"
echo '{}' > "$fs/main/composer.lock" && echo '{}' > "$fs/main/package-lock.json" && printf 'tmp/\n' > "$fs/main/.gitignore"
for tool in npx npm composer; do
	printf '#!/usr/bin/env bash\necho "%s $* :${CBUILD_PORT}:${CBUILD_BUILT:-}:$(basename "$PWD")" >> "%s/calls.log"\n[ "$*" != "${CBUILD_STUB_FAIL:-}" ]\n' "$tool" "$fs" > "$fs/bin/$tool"
done
printf '#!/usr/bin/env bash\n[ "$*" != "${CBUILD_STUB_DOWN:-}" ]\n' > "$fs/bin/curl"
printf '#!/usr/bin/env bash\necho "visual :${CBUILD_PORT}:${CBUILD_BUILT:-}" >> "%s/calls.log"\n' "$fs" > "$fs/main/tools/visual.sh"
chmod +x "$fs/bin/"*
(
	cd "$fs/main" && git init -q -b main && git config user.email selftest@example.com && git config user.name selftest \
		&& git config commit.gpgsign false && git add -A && git commit -qm base && git worktree add -q --detach ../two HEAD~0 \
		&& echo more > more.txt && git add more.txt && git commit -qm more
)
full_set() { ( cd "$fs/main" && PATH="$fs/bin:$PATH" TMPDIR="$fs" CBUILD_LOCK_DIR="$fs" bash tools/full-set.sh "$@" ) > "$fs/out" 2>&1; }
# shellcheck disable=SC2034 # read by check's eval.
fs_plan='  lane 1 ('"$fs"'/main): npx playwright test --project=webkit-desktop --project=webkit-phone --project=webkit-tablet && npx playwright test --project=chromium-tablet --project=no-js --project=fr-ca --project=rtl && npm run upgrade'
check "full-set.sh's plan gives the items to the lanes in turn, the visual run and the update last in theirs (G1)" \
	'full_set --dry-run 2:"$fs/two" && grep -qxF "$fs_plan" "$fs/out" && grep -qxF "  lane 2 ($fs/two): npx playwright test --project=firefox-desktop --project=firefox-phone --project=firefox-tablet && bash tools/visual.sh" "$fs/out" && [ ! -s "$fs/calls.log" ]'
check "full-set.sh refuses a lane given twice, its own lane, and no checkout (G1)" \
	'! full_set --dry-run 2:"$fs/two" 2:"$fs/two" && ! full_set --dry-run 1:"$fs/two" && ! full_set --dry-run 3:"$fs/none" && ! full_set --dry-run 2:"$fs/main"'
check "full-set.sh runs each lane's share in its checkout, moved to this commit, built once, on its lane's port (G1)" \
	'full_set 2:"$fs/two" && [ "$(git -C "$fs/two" rev-parse HEAD)" = "$(git -C "$fs/main" rev-parse HEAD)" ] \
		&& grep -qxF "npx playwright test --project=webkit-desktop --project=webkit-phone --project=webkit-tablet :8898:1:main" "$fs/calls.log" \
		&& grep -qxF "npm run upgrade :8898:1:main" "$fs/calls.log" \
		&& grep -qxF "npx playwright test --project=firefox-desktop --project=firefox-phone --project=firefox-tablet :8900:1:two" "$fs/calls.log" \
		&& grep -qxF "visual :8900:1" "$fs/calls.log" \
		&& [ "$(grep -c "^npm run build " "$fs/calls.log")" = 2 ] && grep -q "^FULL SET PASSED" "$fs/out"'
: > "$fs/calls.log"
check "a failed lane fails the run with its reason and its log, and the other lane still runs (G1)" \
	'! CBUILD_STUB_FAIL="playwright test --project=firefox-desktop --project=firefox-phone --project=firefox-tablet" full_set 2:"$fs/two" \
		&& grep -q "^FAILED: lane 2 (" "$fs/out" && grep -q "^lane 1: passed" "$fs/out" && ! grep -q "visual :8900" "$fs/calls.log"'
check "a lane whose site is down fails, saying so (G1)" \
	'! CBUILD_STUB_DOWN="-sf http://localhost:8900/" full_set 2:"$fs/two" && grep -q "the browser site on :8900 is down" "$fs/out"'
echo change > "$fs/two/change.txt"
check "a checkout with changes is refused, with nothing run (G1)" \
	': > "$fs/calls.log"; ! full_set 2:"$fs/two" && grep -q "has changes" "$fs/out" && [ ! -s "$fs/calls.log" ]'

# S9: a suite of three classes, two shards' reports, and the times the split is then made from.
sh9="$work/shards"
mkdir -p "$sh9/tools" "$sh9/tests/Integration" "$sh9/f/integration-shard-1" "$sh9/f/integration-shard-2"
cp tools/integration-shards.php "$sh9/tools/"
printf '{ "about": "old", "shards": 2, "seconds": { "ATest": 1, "GoneTest": 5 } }\n' > "$sh9/tools/integration-shards.json"
printf '<phpunit><testsuites><testsuite name="integration"><directory suffix="Test.php">tests/Integration</directory></testsuite></testsuites></phpunit>\n' > "$sh9/phpunit-integration.xml.dist"
for class in ATest BTest CTest; do printf '<?php\n' > "$sh9/tests/Integration/$class.php"; done
junit() { # <shard> <class=seconds…>
	local k="$1" pair
	shift
	{
		echo '<testsuites><testsuite name="integration">'
		for pair in "$@"; do
			echo "<testsuite name=\"${pair%%=*}\" file=\"/var/www/html/wp-content/plugins/x/tests/Integration/${pair%%=*}.php\" tests=\"2\" failures=\"0\" errors=\"0\" time=\"${pair#*=}\"/>"
		done
		echo '</testsuite></testsuites>'
	} > "$sh9/f/integration-shard-$k/integration-junit.xml"
}
junit 1 ATest=40.04 BTest=2.5
junit 2 CTest=9.96
check "weigh writes each class's time from the shards' reports, a gone class dropped (S9)" \
	'php "$sh9/tools/integration-shards.php" weigh "$sh9/f" > /dev/null && [ "$(jq -c .seconds "$sh9/tools/integration-shards.json")" = "{\"ATest\":40.0,\"BTest\":2.5,\"CTest\":10.0}" ] && [ "$(jq .shards "$sh9/tools/integration-shards.json")" = 2 ]'
# The plan is read whole before it is searched: piped into grep -q, which stops at its first match, the planner's next
# line met a closed pipe and it exited 255, which pipefail made a failure whenever grep won the race (#233).
check "and the split follows them: the heaviest class alone in its shard (S9)" \
	'plan="$(php "$sh9/tools/integration-shards.php" plan)" && grep -qx "Shard 1 of 2: 1 classes, about 40 s" <<< "$plan"'
junit 2 BTest=1
cp "$sh9/tools/integration-shards.json" "$sh9/before.json"
check "a part run's reports write nothing, naming the class with no time (S9)" \
	'! php "$sh9/tools/integration-shards.php" weigh "$sh9/f" 2> "$sh9/err" && grep -q "tests/Integration/CTest.php" "$sh9/err" && cmp -s "$sh9/before.json" "$sh9/tools/integration-shards.json"'

# The 1.11.0 audit's ALL-I2-1 (D-3350): the weights went stale for three weeks, 85 of 146 classes at the median, and
# nothing said so. The plan, which CI's suite job runs, fails where more than a quarter of the classes have no time.
sh10="$work/stale"
cp -R "$sh9" "$sh10"
printf '<?php\n' > "$sh10/tests/Integration/DTest.php"
printf '{ "about": "old", "shards": 2, "seconds": { "ATest": 1, "BTest": 1 } }\n' > "$sh10/tools/integration-shards.json"
check "the plan fails where more than a quarter of the classes have no time, saying to weigh a green run (ALL-I2-1)" \
	'! php "$sh10/tools/integration-shards.php" plan > "$sh10/out" 2>&1 && grep -q "2 of 4 classes have no time" "$sh10/out" && grep -q "weigh" "$sh10/out"'
printf '{ "about": "old", "shards": 2, "seconds": { "ATest": 1, "BTest": 1, "CTest": 1 } }\n' > "$sh10/tools/integration-shards.json"
check "and passes with a quarter or fewer, naming those counted as the median (ALL-I2-1)" \
	'php "$sh10/tools/integration-shards.php" plan > "$sh10/out" 2>&1 && grep -q "DTest" "$sh10/out"'

# ALL-I2-6 (D-3369): the integration suite's splitter and the browser projects' are the same greedy split, written once
# in PHP and once in JavaScript. Given the same files and the same weights, a class not weighed among them, ties in
# weight and a weight that is the median, they place each file in the same shard, so one cannot drift from the other.
xs="$work/cross"
mkdir -p "$xs/tools" "$xs/tests/Integration" "$xs/tests/e2e"
cp tools/integration-shards.php tools/e2e-shards.mjs "$xs/tools/"
printf '<phpunit><testsuites><testsuite name="integration"><directory suffix="Test.php">tests/Integration</directory></testsuite></testsuites></phpunit>\n' > "$xs/phpunit-integration.xml.dist"
weights='{"AlphaTest":30,"BravoTest":20,"CharlieTest":20,"DeltaTest":10,"EchoTest":10,"GolfTest":5,"HotelTest":15}'
for class in AlphaTest BravoTest CharlieTest DeltaTest EchoTest FoxtrotTest GolfTest HotelTest; do
	printf '<?php\n' > "$xs/tests/Integration/$class.php"
	: > "$xs/tests/e2e/$class.spec.ts"
done
jq -n --argjson w "$weights" '{shards: 3, seconds: $w}' > "$xs/tools/integration-shards.json"
jq -n --argjson w "$weights" '{shards: {p: 3}, elsewhere: [], seconds: {p: ($w | with_entries(.key = "tests/e2e/" + .key + ".spec.ts"))}}' > "$xs/tools/e2e-shards.json"
# shellcheck disable=SC2034 # read by check's eval.
php_plan="$(php "$xs/tools/integration-shards.php" plan | awk '/^Shard / { k = $2 } /^  / { sub( /.*\//, "" ); sub( /\.php$/, "" ); print k, $0 }')"
# shellcheck disable=SC2034 # read by check's eval.
js_plan="$(cd "$xs" && for k in 1 2 3; do node tools/e2e-shards.mjs filters p "$k" | sed -e 's|.*/||' -e 's|\\.*||' -e "s|^|$k |"; done)"
check "the two shard splitters place the same files in the same shards on the same weights (ALL-I2-6)" \
	'[ -n "$php_plan" ] && [ "$(sort <<< "$php_plan")" = "$(sort <<< "$js_plan")" ]'

# D-3474: the schema constant took its type (D-3464), which the reader's pattern didn't allow, so the update check
# found no schema. The tree's own files, then each form a constant may take.
pv="$work/pv"
mkdir -p "$pv"
pv_schema() { printf '<?php\nfinal class MigrationRegistry {\n\t%s\n}\n' "$1" > "$pv/registry.php" && ( . tools/plugin-version.sh && plugin_schema "$pv/registry.php" ); }
check "plugin-version.sh reads this tree's version and schema (D-3474)" "( . tools/plugin-version.sh && [ -n \"\$(plugin_release)\" ] && [ -n \"\$(plugin_schema)\" ] )"
check "and a schema constant typed string (D-3474)" "[ \"\$(pv_schema \"public const string VERSION = '13';\")\" = 13 ]"
check "and one untyped, as 1.10.0 wrote it (D-3474)" "[ \"\$(pv_schema \"public const VERSION = '12';\")\" = 12 ]"
check "and no other constant (D-3474)" "[ -z \"\$(pv_schema \"public const string NOT_VERSION = '9';\")\" ]"

# G-6 (the 1.11.0 audit, D-3602): the header's Version was read by three greps of their own, release.yml's, the zip's
# build and the SBOM's self-test, beside plugin-version.sh. plugin_header_version reads the header's line alone, not a
# constant or a docblock's other line; and no tool or workflow reads the header past it.
pv_header() { printf '%s' "$1" > "$pv/main.php" && ( . tools/plugin-version.sh && plugin_header_version "$pv/main.php" ); }
check "plugin-version.sh reads the header's version (G-6, D-3602)" "[ \"\$(pv_header \$'<?php\\n/**\\n * Plugin Name: X\\n * Version:           1.2.3\\n */\\ndefine( \\'CBUILD_VERSION\\', \\'9.9.9\\' );\\n')\" = 1.2.3 ]"
check "and nothing where the header has no Version line (G-6)" "[ -z \"\$(pv_header \$'<?php\\n/**\\n * Requires PHP: 8.5\\n * @since Version: 1.0.0\\n */\\n')\" ]"
check "and this tree's header is its release (G-6)" "( . tools/plugin-version.sh && [ \"\$(plugin_header_version)\" = \"\$(plugin_release)\" ] )"
# shellcheck disable=SC2034 # read by check's eval.
header_readers="$(git grep -nE "Version:' " -- tools .github ':!tools/plugin-version.sh' ':!tools/site-tools-selftest.sh' || true)"
check "and no tool or workflow reads the header by a grep of its own (G-6)" '[ -z "$header_readers" ] || { echo "$header_readers"; false; }'

if [ "$fail" -ne 0 ]; then
	echo "site-tools selftest: FAILED"
	exit 1
fi
echo "site-tools selftest: every case holds."
