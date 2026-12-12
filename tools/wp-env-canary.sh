#!/usr/bin/env bash
# Writes .wp-env.override.json, and the same for the integration site (.wp-env.tests.override.json), for the weekly canary (docs/AUDIT.md: Compatibility): WordPress trunk and WooCommerce's
# newest pre-release when it is newer than its newest release, else that release (tools/wc-pick.mjs, D-2325). Run before
# `wp-env start`; `npm run env:newest` removes it. tools/wp-env.sh's check after a start then wants a pre-release of
# WordPress and this WooCommerce (D-2861). CBUILD_CANARY_WC gives the WooCommerce version without asking WordPress.org,
# for tools/wp-env-retry-selftest.sh.
set -euo pipefail
cd "$(dirname "$0")/.."
wc="${CBUILD_CANARY_WC:-}"
if [ -z "$wc" ]; then
	wc="$(curl -sfg 'https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=woocommerce&request[fields][versions]=1' \
		| node tools/wc-pick.mjs)"
fi
cat > .wp-env.override.json <<JSON
{
	"core": "WordPress/WordPress#master",
	"phpVersion": "8.5",
	"mappings": {
		"wp-content/plugins/woocommerce": "https://downloads.wordpress.org/plugin/woocommerce.${wc}.zip"
	}
}
JSON
cp .wp-env.override.json .wp-env.tests.override.json
echo "The override files are written (WordPress trunk, WooCommerce ${wc}, PHP 8.5). Run npm run env:start."
