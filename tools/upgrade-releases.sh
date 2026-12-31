#!/usr/bin/env bash
# The releases `npm run upgrade:all` updates from (D-232, D-414, D-549, D-2046). Reads the published versions, one a
# line, and prints the ones to update from, below this build's, each once and in version order:
# - routine, every CI run: with no support floor (support_floor below empty, while no shop but the demo runs the
#   plugin), the previous release alone, the demo's own path; with one, every release of this build's major from the
#   floor on, and the last release of each earlier major from the floor on, the one a shop on that major is offered
#   first;
# - with --release, before every release tag: a set chosen by risk, as WordPress core's update tests choose theirs
#   (wordpress-develop's .github/workflows/upgrade-testing.yml), never every release. From supported_from on (or the
#   floor, where that is later): (a) the two most recent releases; (b) each release whose schema version differs from
#   the release before it; (c) the last release of each earlier major; (d) the oldest supported release, always.
#   --every is its old name, deprecated.
# Its cases are tools/upgrade-releases-selftest.sh, which gives the script's values through CBUILD_SUPPORT_FLOOR,
# CBUILD_SUPPORTED_FROM and CBUILD_SCHEMAS, and holds schemas below to each release's tag.
# Run: printf '%s\n' 1.0.0 1.1.0 | bash tools/upgrade-releases.sh 1.3.0 [--release]
#      bash tools/upgrade-releases.sh --schemas | --supported-from | --published
#      printf '%s\n' 1.6.0 1.7.0 | bash tools/upgrade-releases.sh --live 1.8.0
set -euo pipefail

# The oldest release a shop still runs and must update from. Set it once a shop other than the demo runs the plugin
# (`no-outside-shops-yet`, 27 November 2026), and raise it as they update.
support_floor=''
# The oldest release an update is supported from: the support window's start, raised by Zach's call (5 December 2026:
# no update from a 0.x release is supported). An install older than it updates in steps.
supported_from=1.0.0
# Each release's schema version (`Install\Migrations\MigrationRegistry::VERSION`), from supported_from on, kept by hand
# as WordPress keeps its own lists. Add each release as it is tagged; the self-test holds the list to the tags.
schemas='1.0.0:7 1.1.0:7 1.2.0:8 1.3.0:8 1.4.0:8 1.5.0:8 1.6.0:8 1.7.0:10 1.8.0:11 1.9.0:11 1.10.0:12 1.11.0:12 1.12.0:12 1.13.0:12 1.14.0:13 1.15.0:13'

floor="${CBUILD_SUPPORT_FLOOR-$support_floor}"
from="${CBUILD_SUPPORTED_FROM-$supported_from}"
known="${CBUILD_SCHEMAS-$schemas}"
case "${1:-}" in
	--published)
		# This plugin's published versions, one a line, as creative-releases lists them: the one place they are read,
		# for upgrade.sh and upgrade-all.sh alike. The repository holds every plugin's releases, so the limit is well
		# above their count: upgrade.sh asked for 100 of them, and would have lost this plugin's older releases behind
		# the others' newer ones (ALL-N-11, D-2866). CBUILD_GH stands in for gh in the self-test.
		listed="$("${CBUILD_GH:-gh}" release list -R zachatkinson/creative-releases --limit 1000 --json tagName --jq '.[].tagName')"
		sed -n 's/^creative-skateboard-builder-//p' <<< "$listed"
		exit 0
		;;
	--schemas) printf '%s\n' "$known"; exit 0 ;;
	--supported-from) printf '%s\n' "$from"; exit 0 ;;
	--live)
		# The release updated live, in one request with both releases' code: this build itself once it is published
		# (D-1037), and otherwise the newest release below it. An update from any older release is made deactivated, so
		# no older release's code runs beside this one's (D-2046).
		[[ "${2:-}" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "upgrade-releases: '${2:-}' is no version" >&2; exit 2; }
		all="$(grep -E '^[0-9]+\.[0-9]+\.[0-9]+$' || true)"
		if grep -qx -- "$2" <<< "$all"; then printf '%s\n' "$2"; exit 0; fi
		live="$(printf '%s\n%s\n' "$all" "$2" | grep . | sort -uV | grep -B1 -x -- "$2" | sed -n 1p)"
		[ -n "$live" ] && [ "$live" != "$2" ] || { echo "upgrade-releases: no release below $2" >&2; exit 1; }
		printf '%s\n' "$live"
		exit 0
		;;
esac
version="${1:-}"
release=0
case "${2:-}" in
	'') ;;
	--release) release=1 ;;
	--every)
		echo "upgrade-releases: --every is deprecated; it runs --release, the set chosen by risk (D-2046)." >&2
		release=1
		;;
	*) echo "upgrade-releases: unknown option '$2'; the option is --release" >&2; exit 2 ;;
esac
is_version() { [[ "$1" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; }
is_version "$version" || { echo "upgrade-releases: '$version' is no version" >&2; exit 2; }
if [ -n "$floor" ] && ! is_version "$floor"; then
	echo "upgrade-releases: the support floor '$floor' is no version" >&2
	exit 2
fi
below() { [ "$1" != "$2" ] && [ "$(printf '%s\n%s\n' "$1" "$2" | sort -V | sed -n 1p)" = "$1" ]; }
start="$floor"
if [ "$release" -eq 1 ]; then
	is_version "$from" || { echo "upgrade-releases: the oldest supported release, '$from', is no version" >&2; exit 2; }
	if [ -z "$floor" ] || below "$floor" "$from"; then start="$from"; fi
fi
kept=""
while read -r tag; do
	if [ -z "$tag" ] || ! below "$tag" "$version"; then continue; fi
	if [ -n "$start" ] && below "$tag" "$start"; then continue; fi
	kept="${kept}${tag}
"
done
kept="$(printf '%s' "$kept" | sort -uV)"
[ -n "$kept" ] || { echo "upgrade-releases: no release below $version${start:+ from $start}" >&2; exit 1; }
if [ "$release" -eq 1 ]; then
	schema_of() {
		local pair
		for pair in $known; do
			if [ "${pair%%:*}" = "$1" ]; then
				[[ "${pair#*:}" =~ ^[0-9]+$ ]] || { echo "upgrade-releases: $1's schema version '${pair#*:}' is no number" >&2; exit 2; }
				printf '%s' "${pair#*:}"
				return 0
			fi
		done
		echo "upgrade-releases: no schema version is listed for $1: add it to schemas in tools/upgrade-releases.sh" >&2
		exit 2
	}
	major="${version%%.*}"
	chosen="$(printf '%s\n' "$kept" | tail -n 2)"$'\n'"$(printf '%s\n' "$kept" | sed -n 1p)"
	before=''
	while read -r tag; do
		schema="$(schema_of "$tag")"
		if [ -n "$before" ] && [ "$schema" != "$before" ]; then chosen="${chosen}"$'\n'"${tag}"; fi
		before="$schema"
	done <<< "$kept"
	chosen="${chosen}"$'\n'"$(printf '%s\n' "$kept" | awk -F. -v major="$major" '$1 != major { last[$1] = $0 } END { for (m in last) print last[m] }')"
	printf '%s\n' "$chosen" | grep . | sort -uV
elif [ -z "$floor" ]; then
	printf '%s\n' "$kept" | tail -n 1
else
	# This major's releases whole; of each earlier major, its last.
	major="${version%%.*}"
	printf '%s\n' "$kept" | awk -F. -v major="$major" '
		$1 == major { print; next }
		{ last[$1] = $0; if (!($1 in seen)) { order[++n] = $1; seen[$1] = 1 } }
		END { for (i = 1; i <= n; i++) print last[order[i]] }
	' | sort -V
fi
