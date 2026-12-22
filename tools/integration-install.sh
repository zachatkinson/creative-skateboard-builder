#!/usr/bin/env bash
# Installs PHPUnit 9.6 and the Yoast polyfills under tools/integration/ (D-020) when they are missing or its lock
# changed since their install: tools/integration.sh runs the suite on them, and tools/phpstan/analyse-tests.sh reads the
# integration tests against them (gate 56, D-4020). A checkout moved to a branch with a new lock kept its old vendor/,
# and /verify reinstalls only the main locks' packages (B3, D-1523), so the lock's digest is kept beside the packages.
set -euo pipefail
cd "$(dirname "$0")/.."
stamp=tools/integration/vendor/.cbuild-lock
lock_digest="$(shasum tools/integration/composer.lock | cut -d' ' -f1)"
if [ ! -f tools/integration/vendor/bin/phpunit ] || [ "$(cat "$stamp" 2> /dev/null || true)" != "$lock_digest" ]; then
	composer install --working-dir=tools/integration --no-interaction >&2
	echo "$lock_digest" > "$stamp"
fi
