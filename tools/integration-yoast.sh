#!/usr/bin/env bash
# The tests that need Yoast SEO (composer test:integration:yoast; D-102): puts the pinned plugin in the integration
# site, runs those tests alone, and removes it whatever their result.
set -uo pipefail
cd "$(dirname "$0")/.." || exit 1
trap 'bash tools/yoast.sh down' EXIT
bash tools/yoast.sh up || exit 1
# A skip fails the leg: its tests skip without Yoast loaded, and a leg that stopped loading it would pass with
# nothing run (the 1.11.0 audit's ALL-L2-17).
CBUILD_YOAST=1 bash tools/integration.sh --filter "$(bash tools/yoast.sh tests)" --fail-on-skipped "$@"
