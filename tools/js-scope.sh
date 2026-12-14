#!/usr/bin/env bash
# The JavaScript and TypeScript that ESLint and Prettier read, written once (the 1.11.0 audit's ALL-I-10, D-3355):
# npm run lint:js, format and format:check each wrote the list out, and a file added to one was missed by the others.
#   bash tools/js-scope.sh <command…>   runs the command with the list after its own arguments (npm's scripts)
#   source tools/js-scope.sh            sets js_scope, the list with its globs unexpanded (.githooks/pre-commit)
# A glob is tools' own scripts, as the shell expands it, not tools/upgrade's.
js_scope=(assets/src tests/js tests/e2e 'tools/*.mjs' 'tools/*.cjs' playwright.config.ts vitest.config.mts stryker.config.mjs eslint.config.js lighthouserc.cjs)
if [ "${BASH_SOURCE[0]}" = "$0" ]; then
	set -euo pipefail
	cd "$(dirname "$0")/.."
	files=()
	for entry in "${js_scope[@]}"; do
		# shellcheck disable=SC2206 # a glob entry expands here, as npm's shell expanded it in package.json
		files+=($entry)
	done
	exec "$@" "${files[@]}"
fi
