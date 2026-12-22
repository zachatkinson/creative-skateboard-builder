#!/usr/bin/env bash
# CI's i18n check, in the job "Plugin Check, the zip and the update (newest)", in one of two forms (D-3865):
#
# - strict, `composer i18n:check`: the committed POT current and the translations complete. On a push to main, a tag,
#   a run on main, a pull request into main (the release's, whose run gates the merge), any run this can't place, and
#   a branch whose landing's `i18n:` commit has every later .po change of the branch behind it (below).
# - the lane form, on any other branch's run (a manual run on a lane's or the milestone's branch, a pull request into a
#   branch that is not main). A lane commits its .po alone, and the landing makes the POT, .mo, .l10n.php and JSON
#   (tools/land-i18n.sh, D-922), so the strict check was red there by design, and Plugin Check, the zip and the update
#   after it never ran. Here CI makes them as the landing does, with `tools/land-i18n.sh --no-commit` (the build is
#   CI's, done before), and checks what it made, the copy gates 8 and 8b on the POT and .po files it made among them
#   (D-3990): it commits nothing, and its token can push nothing. Where what it made
#   differs from the committed files, it says so in tmp/i18n-made/differs.txt, which CI uploads as the artifact
#   `i18n-made`; tools/ci-code-passed.sh, in its strict form, takes no marker from a run that left it, so a pull request
#   into main never skips its strict check for code a lane form passed.
#
# The form is read from GitHub's own variables (GITHUB_EVENT_NAME, GITHUB_REF, GITHUB_BASE_REF), never from a branch's
# name: a milestone's branch and a lane's share the `m<n>-` names.
#
#   bash tools/ci-i18n.sh          the check, in the form this run takes
#   bash tools/ci-i18n.sh --form   prints `strict` or `lane`, and runs nothing
#
# CBUILD_COMPOSER and CBUILD_NPM stand in for Composer and npm in tools/landing-selftest.sh, as for land-i18n.sh.
set -euo pipefail
cd "$(dirname "$0")/.."

form=strict
case "${GITHUB_EVENT_NAME:-}:${GITHUB_REF:-}" in
	*:refs/heads/main | *:refs/tags/*) ;;
	workflow_dispatch:refs/heads/*) form=lane ;;
	pull_request:*) [ "${GITHUB_BASE_REF:-main}" = main ] || form=lane ;;
esac
# A branch whose landing is in: strict too, where one of its `i18n:` commits since main (the landing's, the one subject
# gate 30 lets carry the generated files) has every later .po change of the branch behind it, so its tree is meant to
# hold them current. A milestone branch once it has landed is held so; a lane that merged it and then changed a .po,
# or whose .po change came in beside the landing rather than under it, keeps the lane form. Where git can't read the
# base (CBUILD_I18N_BASE, origin/main), the lane form stands, saying so.
landed() {
	local base="${CBUILD_I18N_BASE:-origin/main}" commit
	if ! git rev-parse -q --verify "${base}^{commit}" > /dev/null; then
		echo "ci-i18n: ${base} is not in this checkout's history; no landing read." >&2
		return 1
	fi
	for commit in $(git log --no-merges --format='%H %s' "${base}..HEAD" | awk '$2 == "i18n:" { print $1 }'); do
		if [ -z "$(git log --no-merges --format=%H "${commit}..HEAD" -- 'languages/*.po')" ]; then
			return 0
		fi
	done
	return 1
}
if [ "$form" = lane ] && landed; then
	form=strict
fi
if [ "${1:-}" = --form ]; then
	echo "$form"
	exit 0
fi

if [ "$form" = strict ]; then
	echo "The strict i18n check (${GITHUB_EVENT_NAME:-no event} on ${GITHUB_REF:-no ref}): the committed POT current, the translations complete."
	read -r -a composer <<< "${CBUILD_COMPOSER:-composer}"
	exec "${composer[@]}" i18n:check
fi

echo "The lane form of the i18n check (${GITHUB_EVENT_NAME} on ${GITHUB_REF}): the generated files made as the landing makes them, then checked; nothing is committed (D-3865)."
CBUILD_BUILT=1 bash tools/land-i18n.sh --no-commit
made="$(git status --porcelain -- languages)"
rm -f tmp/i18n-made/differs.txt
if [ -n "$made" ]; then
	mkdir -p tmp/i18n-made
	printf '%s\n' "$made" > tmp/i18n-made/differs.txt
	echo "The files made differ from the committed ones, as on a lane's branch that changed a string: the landing's i18n: commit carries them. A pull request into main takes no marker from this run."
fi
