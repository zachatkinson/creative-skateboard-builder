#!/usr/bin/env bash
# The canary's issue (D-2881): a red run of .github/workflows/canary.yml comments on the open issue labelled `canary`
# with the canary's title, which is issue #95, kept open as the canary's home, and opens one where none is open. The
# comment says how far the run got. A run that failed before its tests tested nothing of WordPress trunk, and says so
# with the step it stopped at; a run that reached them says a test or a check failed.
#
# The workflow gives each of the three steps before the tests by its outcome (`success`, `failure`, `skipped` or
# `cancelled`), in CANARY_PINS_STEP, CANARY_START_STEP and CANARY_TRUNK_STEP, the pins' line in CANARY_PINS and the
# run's address in CANARY_RUN. gh reads GH_TOKEN and GH_REPO. CBUILD_GH stands in for gh, and CBUILD_CANARY_DAY for
# today, in tools/canary-issue-selftest.sh.
set -euo pipefail
gh="${CBUILD_GH:-gh}"
title='Canary: red on WordPress trunk or WooCommerce pre-release'
day="${CBUILD_CANARY_DAY:-$(date -u +%F)}"

# The first step before the tests that did not pass, in words; nothing where all three passed.
stopped=''
case "${CANARY_PINS_STEP:-skipped}" in
	success) ;;
	failure) stopped='the override files for WordPress trunk were not written (tools/wp-env-canary.sh)' ;;
	*) stopped='a step before the sites failed: the checkout, the packages or the build' ;;
esac
if [ -z "$stopped" ] && [ "${CANARY_START_STEP:-skipped}" != success ]; then
	stopped='the sites did not start on the override (npm run env:start)'
fi
if [ -z "$stopped" ] && [ "${CANARY_TRUNK_STEP:-skipped}" != success ]; then
	stopped='the site was not running WordPress trunk'
fi

if [ -n "$stopped" ]; then
	said="The weekly canary failed on ${day} before it reached the tests, so WordPress trunk was not tested this week: ${stopped}."
else
	said="The weekly canary failed on ${day}. The sites ran WordPress trunk, and a test or a check after they started failed."
fi
body="${said}"$'\n\n'"${CANARY_PINS:-No pins were written.}"$'\n\n'"Run: ${CANARY_RUN:-not given}"

# A list that can't be read fails the step: a comment must not go to a second issue because the first was not seen.
open="$("$gh" issue list --state open --label canary --limit 100 --json number,title --jq ".[] | select(.title == \"${title}\") | .number")"
number="$(sed -n 1p <<<"$open")"
if [ -n "$number" ]; then
	"$gh" issue comment "$number" --body "$body"
else
	"$gh" issue create --title "$title" --label canary --body "$body"
fi
