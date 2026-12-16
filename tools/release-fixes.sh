#!/usr/bin/env bash
# A "Fixes #N: <title>" line for each open issue of a GitHub milestone, one a line, sorted by number (D-3693). A release
# pull request into main pastes them in its body: lanes' pull requests go to the milestone branch, where GitHub's
# closing keywords do nothing, so the release pull request is the one place they close the issues (v1.11.0's #356 named
# none and left its fixed issues open).
#
# Usage: bash tools/release-fixes.sh "<milestone title>"
# CBUILD_RELEASE_FIXES_ISSUES names a file holding gh's JSON for the issues ([{"number":1,"title":"..."}]) in place of
# gh, so tools/release-fixes-selftest.sh needs no network. The file is read as if every issue in it were open.
set -euo pipefail
if [ "$#" -ne 1 ] || [ -z "$1" ]; then
	echo "Usage: bash tools/release-fixes.sh \"<milestone title>\"" >&2
	exit 2
fi
milestone="$1"
if [ -n "${CBUILD_RELEASE_FIXES_ISSUES:-}" ]; then
	issues="$(cat "$CBUILD_RELEASE_FIXES_ISSUES")"
else
	issues="$(gh issue list --milestone "$milestone" --state open --json number,title --limit 200)"
fi
jq -r 'sort_by(.number)[] | "Fixes #\(.number): \(.title)"' <<< "$issues"
