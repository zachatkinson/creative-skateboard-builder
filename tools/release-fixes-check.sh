#!/usr/bin/env bash
# CI's check on a pull request into main (D-3693): every open issue of the pull request's milestone is named on a
# "Fixes #N" line of its body, or has been moved to another milestone (and so is no longer in the milestone's open
# issues). Otherwise the merge would leave the fixed issues open, as v1.11.0's did.
#
# Usage: bash tools/release-fixes-check.sh <body file> <milestone title> [<pull request's branch>]
# The workflow runs it on a pull request into main alone. One from a milestone's branch (m<n>-<name>, as CLAUDE.md
# names them) releases that milestone: an empty title (no milestone set, as #356's) fails and says so, where it once
# passed with nothing checked. One from any other branch, as Dependabot's, releases no milestone and passes (#359).
# With no branch given, every pull request is taken for a release, as before.
# CBUILD_RELEASE_FIXES_ISSUES is passed on to tools/release-fixes.sh (a file of issues, for the self-test).
set -euo pipefail
if [ "$#" -ne 2 ] && [ "$#" -ne 3 ]; then
	echo "Usage: bash tools/release-fixes-check.sh <body file> <milestone title> [<pull request's branch>]" >&2
	exit 2
fi
body="$1"
milestone="$2"
branch="${3:-}"
if [ -n "$branch" ] && ! [[ "$branch" =~ ^m[0-9]+- ]]; then
	echo "release-fixes-check.sh: ${branch} is not a milestone's branch, so the pull request releases no milestone; nothing to check."
	exit 0
fi
if [ -z "$milestone" ]; then
	echo "release-fixes-check.sh: the pull request into main has no milestone, so its issues cannot be checked." >&2
	echo "Set the milestone it releases (gh pr edit <number> --milestone \"Milestone N\"), then push or rerun." >&2
	exit 1
fi
here="$(dirname "$0")"
open="$(bash "$here/release-fixes.sh" "$milestone")"
# The numbers the body closes: "Fixes #N" (also Closes and Resolves) at the start of a line, a list marker allowed.
named="$(grep -Eio '^[[:space:]]*([-*][[:space:]]+)?(fixes|closes|resolves):?[[:space:]]+#[0-9]+' "$body" | grep -Eo '[0-9]+$' || true)"
missing=''
count=0
while IFS= read -r line; do
	[ -n "$line" ] || continue
	number="${line#Fixes #}"
	number="${number%%:*}"
	if ! grep -qx "$number" <<< "$named"; then
		missing+="${line}"$'\n'
		count=$((count + 1))
	fi
done <<< "$open"
if [ "$count" -gt 0 ]; then
	echo "release-fixes-check.sh: ${count} open issue(s) of milestone \"${milestone}\" are not named on a \"Fixes #N\" line of the body:" >&2
	printf '%s' "$missing" >&2
	echo "Paste: bash tools/release-fixes.sh \"${milestone}\"; or move the issue to another milestone." >&2
	exit 1
fi
echo "release-fixes-check.sh: every open issue of milestone \"${milestone}\" is named on a Fixes line."
