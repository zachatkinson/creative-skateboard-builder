#!/usr/bin/env bash
# The translations' landing (D-922). A lane commits `languages/*.po` alone, which the .po merge driver joins by entry
# (D-463); the files made from them, the POT, each `.mo`, `.l10n.php` and script JSON, conflicted on every
# cherry-pick in M15. Once the lanes' commits are in, this makes them again on the landing tree, once, and commits them
# alone as "i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes". `composer gates` refuses any other
# commit that carries them (gate 30).
#
#   bash tools/land-i18n.sh                         the landing tree's sites, lane 1
#   bash tools/lane.sh 2 bash tools/land-i18n.sh    a second checkout's (tools/lane.sh)
#   bash tools/land-i18n.sh --no-commit             the same steps and checks, with what they made left in the tree,
#                                                   staged nowhere and committed nowhere: CI's lane form of the i18n
#                                                   check (tools/ci-i18n.sh, D-3865)
#
# It runs, in order and stopping at the first failure, `npm run build` (make-pot reads the built scripts, and build/ is
# whatever the checkout last built; CBUILD_BUILT=1 says the caller has just built, B2), then `composer i18n:pot`,
# `i18n:po`, `i18n:compile` and `i18n:check-po`, in the browser site's container as those scripts do, so the site must
# be up, then the copy gates 8 and 8b on what they made (D-3990). `i18n:check-po` is `i18n:check` on the POT just made, not a second make-pot (S7, D-1535). It refuses staged
# changes and changes under languages/, as the commit holds what the scripts made and nothing else; an untracked file
# elsewhere stays out of it (G3). Where the files already match, it commits nothing. Its commit says the scripts made
# it and ends with the Co-Authored-By lines of the commit it lands on, the last lane's (CBUILD_COMMIT_TRAILER instead,
# when set). CBUILD_COMPOSER and CBUILD_NPM stand in for Composer and npm in tools/landing-selftest.sh, which needs no
# site.
set -euo pipefail
# The pre-commit hook reads paths literally (GIT_LITERAL_PATHSPECS); this reads `:!languages` as git's exclusion.
unset GIT_LITERAL_PATHSPECS
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
subject="i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes"
commit=true
case "${1:-}" in
	'') ;;
	--no-commit) commit=false ;;
	*)
		echo "Usage: bash tools/land-i18n.sh [--no-commit]" >&2
		exit 2
		;;
esac

if ! git diff --cached --quiet || [ -n "$(git status --porcelain -- languages)" ]; then
	echo "land-i18n: the tree has staged changes or changes under languages/. Commit or remove them first: the i18n commit holds the generated files alone." >&2
	git status --short >&2
	exit 1
fi
# What is outside languages/ now, untracked files included, which the scripts must leave as it is.
outside="$(git status --porcelain -- . ':!languages')"
read -r -a composer <<< "${CBUILD_COMPOSER:-composer}"
read -r -a npm <<< "${CBUILD_NPM:-npm}"
if [ -z "${CBUILD_COMPOSER:-}" ] && ! curl -sf "http://localhost:${CBUILD_PORT}/" > /dev/null; then
	echo "land-i18n: the browser site isn't up on :${CBUILD_PORT}. Start it (npm run env:start, in this lane)." >&2
	exit 1
fi

# Each step's output, outside the tree, so it is no file the commit could take.
step_log="$(mktemp)"
trap 'rm -f "$step_log"' EXIT
if [ "${CBUILD_BUILT:-}" != 1 ]; then
	echo "== npm run build"
	if ! "${npm[@]}" run build; then
		echo "land-i18n: npm run build failed; nothing was committed." >&2
		exit 1
	fi
fi
for script in i18n:pot i18n:po i18n:compile i18n:check-po; do
	echo "== composer ${script}"
	if ! "${composer[@]}" "$script" > "$step_log" 2>&1; then
		cat "$step_log"
		echo "land-i18n: composer ${script} failed; nothing was committed." >&2
		exit 1
	fi
	cat "$step_log"
	# make-pot's warnings, as composer i18n:check reads them: a placeholder with no translators comment, or one string
	# with two meanings, fails CI's check after the push, so it stops the landing here (CI on 6115b57e).
	if [ "$script" = i18n:pot ] && ! bash tools/i18n-translators.sh "$step_log"; then
		echo "land-i18n: make-pot warned about a string; nothing was committed." >&2
		exit 1
	fi
done

# The copy gates on what was just made (D-3990): gate 8 reads the POT, and gate 8b each .po. A lane commits no POT, so
# before this a banned word in a lane's string first met gate 8 in the landing's own commit (F7-1, df45e775c). In both
# forms, so CI's lane form (tools/ci-i18n.sh) refuses it too. CBUILD_GATES stands in for tools/gates.sh in
# tools/landing-selftest.sh.
read -r -a gates <<< "${CBUILD_GATES:-bash tools/gates.sh}"
echo "== the copy gates (8, 8b) on the POT and .po files made"
if ! CBUILD_GATES_ONLY='8 8b' "${gates[@]}"; then
	echo "land-i18n: the copy gates refused a string in the POT or a translation just made; nothing was committed." >&2
	exit 1
fi

others="$(git status --porcelain -- . ':!languages')"
if [ "$others" != "$outside" ]; then
	echo "land-i18n: the scripts changed files outside languages/, and nothing was committed:" >&2
	echo "$others" >&2
	exit 1
fi
if [ "$commit" = false ]; then
	if [ -z "$(git status --porcelain -- languages)" ]; then
		echo "land-i18n: made and checked; the generated files match the committed ones."
	else
		echo "land-i18n: made and checked, and left in the tree uncommitted (--no-commit). The landing would commit:"
		git status --short -- languages
	fi
	exit 0
fi
git add -A -- languages
if git diff --cached --quiet; then
	echo "land-i18n: the generated files already match the landed .po files. Nothing to commit."
	exit 0
fi
trailer="${CBUILD_COMMIT_TRAILER-$(git log -1 --format='%(trailers:key=Co-Authored-By)' | sed '/^$/d')}"
body="Made by tools/land-i18n.sh (D-922): npm run build, then composer i18n:pot, i18n:po, i18n:compile and i18n:check-po in the browser site's container. The files are generated; /verify was not run for this commit."
git commit -q -m "$subject" -m "$body" ${trailer:+-m "$trailer"}
echo "land-i18n: $(git log -1 --format='%h %s')"
git show --stat --format= HEAD
