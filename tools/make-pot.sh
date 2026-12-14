#!/usr/bin/env bash
# `wp i18n make-pot` on the plugin in the browser site, with what it leaves out written once (the 1.11.0 audit's
# ALL-I-10, D-3355): composer i18n:pot, i18n:check and i18n:check-sources each wrote the command and its list.
#   bash tools/make-pot.sh <the POT to write> [make-pot's other options…]
set -euo pipefail
cd "$(dirname "$0")/.."
[ $# -ge 1 ] || { echo "Usage: bash tools/make-pot.sh <pot> [options…]" >&2; exit 2; }
pot="$1"
shift
exec npx wp-env run cli --env-cwd=wp-content/plugins/creative-skateboard-builder -- php -d memory_limit=1G /usr/local/bin/wp i18n make-pot . "$pot" \
	--domain=creative-skateboard-builder \
	--exclude=node_modules,vendor,tests,tools,tmp,docs,assets/src,build/builder/three.js,build/builder/ar.js "$@"
