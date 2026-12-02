#!/usr/bin/env bash
# The translations' landing (D-922). A lane commits `languages/*.po` alone, which the .po merge driver joins by entry
# (D-463); the files made from them, the POT, each `.mo`, `.l10n.php` and script JSON, conflicted on every
# cherry-pick in M15. Once the lanes' commits are in, this makes them again on the landing tree, once, and commits them
# alone as "i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes". `composer gates` refuses any other
# commit that carries them (gate 30).
#
#   bash tools/land-i18n.sh                         the landing tree's sites, lane 1
#   bash tools/lane.sh 2 bash tools/land-i18n.sh    a second checkout's (tools/lane.sh)
#
# It runs, in order and stopping at the first failure, `composer i18n:pot`, `i18n:po`, `i18n:compile` and
# `i18n:check`, in the browser site's container as those scripts do, so the site must be up. It refuses a tree with
# changes: the commit holds what the scripts made and nothing else. Where the files already match, it commits nothing.
# CBUILD_COMPOSER stands in for Composer in tools/landing-selftest.sh, which needs no site.
set -euo pipefail
# The pre-commit hook reads paths literally (GIT_LITERAL_PATHSPECS); this reads `:!languages` as git's exclusion.
unset GIT_LITERAL_PATHSPECS
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
subject="i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes"

if [ -n "$(git status --porcelain)" ]; then
	echo "land-i18n: the tree has changes. Commit or remove them first: the i18n commit holds the generated files alone." >&2
	git status --short >&2
	exit 1
fi
read -r -a composer <<< "${CBUILD_COMPOSER:-composer}"
if [ -z "${CBUILD_COMPOSER:-}" ] && ! curl -sf "http://localhost:${CBUILD_PORT}/" > /dev/null; then
	echo "land-i18n: the browser site isn't up on :${CBUILD_PORT}. Start it (npm run env:start, in this lane)." >&2
	exit 1
fi

for script in i18n:pot i18n:po i18n:compile i18n:check; do
	echo "== composer ${script}"
	if ! "${composer[@]}" "$script"; then
		echo "land-i18n: composer ${script} failed; nothing was committed." >&2
		exit 1
	fi
done

git add -A -- languages
others="$(git status --porcelain -- . ':!languages')"
if [ -n "$others" ]; then
	git reset -q -- languages
	echo "land-i18n: the scripts changed files outside languages/, and nothing was committed:" >&2
	echo "$others" >&2
	exit 1
fi
if git diff --cached --quiet; then
	echo "land-i18n: the generated files already match the landed .po files. Nothing to commit."
	exit 0
fi
git commit -q -m "$subject"
echo "land-i18n: $(git log -1 --format='%h %s')"
git show --stat --format= HEAD
