#!/usr/bin/env bash
# The visual snapshots (tests/e2e/visual.spec.ts), in Playwright's own Linux image at the version package.json pins,
# locally and in CI alike, so a baseline made on one is the picture the other takes: the same Chromium and fonts.
# The image reaches the browser site on the host's network. Arguments go to Playwright, so
# `bash tools/visual.sh --update-snapshots` writes the baselines, which change only on purpose (D-162). The browser site
# is reset before the run, unless CBUILD_VISUAL_KEEP_SITE=1 (D-519).
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
site="${WP_BASE_URL:-http://localhost:$CBUILD_PORT}"

version=$(node -p "require('./node_modules/@playwright/test/package.json').version")
image="mcr.microsoft.com/playwright:v${version}-noble"

# The site serves this checkout's build/, and a baseline made from a stale one would be wrong: the build is made first,
# unless CBUILD_BUILT=1 says the caller has just made it (B8, D-1528).
if [ "${CBUILD_BUILT:-}" != 1 ]; then
	npm run build
fi

# A used site holds whatever earlier runs of the fixture left, which only ever adds: a page another branch published
# was in every theme's header and moved each picture by a part of a pixel. So the browser site is reset first, through
# the lane's own scripts as `npm run env:clean` and `env:start` do it (a raw `wp-env reset` loses the lane's port, and
# a clean leaves WooCommerce off until the start), and a local run takes its pictures on a site as fresh as CI's
# (D-519). CI's job has just started its site, and a site given by WP_BASE_URL is not wp-env's. CBUILD_VISUAL_KEEP_SITE=1
# keeps the site as it is, for a quick rerun.
if [ -z "${CI:-}" ] && [ -z "${WP_BASE_URL:-}" ] && [ "${CBUILD_VISUAL_KEEP_SITE:-}" != 1 ]; then
	bash tools/wp-env.sh clean all
	bash tools/wp-env.sh start
fi

curl -sf "$site/" > /dev/null || {
	echo "The browser site is not up: npm run env:start." >&2
	exit 1
}
# The container has no wp-env, so the site is made ready here, as Playwright's global setup would.
bash tools/e2e-site.sh
# The ready builds' composed pictures, made before any picture is taken: a tile shows its build's picture once that job
# has run and its deck's picture until then (D-252), and CI's fresh site took the deck step's before it (D-1028). A
# view of the builder's page asks for them; the job is run each round through WP-CLI, and WP-Cron is called too, until
# the page's tiles show them or three minutes pass. Left to WP-Cron alone it started 68 s after it was asked for on
# CI, as Action Scheduler's queue runs about once a minute.
builder="$(node -p "require('./tmp/e2e-builder.json').page")"
composed=0
deadline=$((SECONDS + 180))
while [ "$SECONDS" -lt "$deadline" ]; do
	curl -sf "$builder" > /dev/null || true
	npx wp-env run cli -- wp action-scheduler run --hooks=cbuild_compose_picture --quiet > /dev/null 2>&1 || true
	curl -sf "$site/wp-cron.php?doing_wp_cron=$(date +%s)" > /dev/null || true
	# The page is read whole before it is searched: under pipefail, `curl | grep -q` fails when grep stops at its
	# match and curl, still writing, ends on a broken pipe, which CI's slower page showed (D-1028).
	answer="$(curl -sf "$builder" || true)"
	if grep -q 'creative-skateboard-builder/pictures/' <<< "$answer"; then
		composed=1
		break
	fi
	sleep 2
done
if [ "$composed" -ne 1 ]; then
	echo "The ready builds' pictures were not made: the visual snapshots would take their decks' pictures instead (D-1028). The job's actions:" >&2
	npx wp-env run cli -- wp action-scheduler action list --hook=cbuild_compose_picture --fields=id,status,log_entries --format=yaml >&2 2> /dev/null || true
	# A job that can't draw still completes, and says why in the plugin's log (ComposedPictures::compose()): the
	# folder, a layer it can't read, the image library, the draw or the move. The web server's user and the folders'
	# owners say whether it could write there.
	echo "The plugin's log, and who the web server is against who owns the uploads:" >&2
	npx wp-env run cli -- sh -c 'tail -n 20 wp-content/uploads/wc-logs/creative-skateboard-builder-*.log' >&2 2> /dev/null || true
	npx wp-env run wordpress -- sh -c 'id; ls -la wp-content/uploads wp-content/uploads/creative-skateboard-builder wp-content/uploads/creative-skateboard-builder/pictures 2>&1 | head -30' >&2 2> /dev/null || true # pipe-safe: sh in the container runs without pipefail
	echo "What the page says now: its status, and each picture or layer address in it:" >&2
	curl -s -o /dev/null -w '%{http_code}\n' "$builder" >&2 || true
	curl -s "$builder" | grep -oE '[^"]{0,60}creative-skateboard-builder(\\?/)(pictures|layers)(\\?/)[^"]{0,60}|[^"]{0,40}preset__photo[^>]{0,200}|"src":"[^"]*"' | sort | uniq -c | head -40 >&2 || true # pipe-safe: a diagnostic, its status ignored
	exit 1
fi

# D-2611's knobs reach the container too, so a visual shot can be shown taken before its answer (D-2792).
docker run --rm --network host --ipc host \
	--user "$(id -u):$(id -g)" -e HOME=/tmp \
	-e CBUILD_VISUAL=1 -e CBUILD_E2E_SITE_READY=1 -e CI="${CI:-}" \
	-e WP_BASE_URL="$site" \
	-e CBUILD_STATE_DELAY="${CBUILD_STATE_DELAY:-}" -e CBUILD_CPU_SLOW="${CBUILD_CPU_SLOW:-}" \
	-v "$PWD:/work" -w /work \
	"$image" node node_modules/@playwright/test/cli.js test --project=visual "$@"
