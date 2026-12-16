#!/usr/bin/env bash
# CI's check on a pull request into main (D-3693): every open issue of the pull request's milestone is named on a
# "Fixes #N" line of its body, or has been moved to another milestone (and so is no longer in the milestone's open
# issues). Otherwise the merge would leave the fixed issues open, as v1.11.0's did.
#
# Usage: bash tools/release-fixes-check.sh <body file> <milestone title>
# A pull request with no milestone has nothing to check; the caller passes an empty title and the check says so.
# CBUILD_RELEASE_FIXES_ISSUES is passed on to tools/release-fixes.sh (a file of issues, for the self-test).
set -euo pipefail
if [ "$#" -ne 2 ]; then
	echo "Usage: bash tools/release-fixes-check.sh <body file> <milestone title>" >&2
	exit 2
fi
body="$1"
milestone="$2"
if [ -z "$milestone" ]; then
	echo "release-fixes-check.sh: the pull request has no milestone, so there is nothing to check."
	exit 0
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
