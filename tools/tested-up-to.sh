#!/usr/bin/env bash
# readme.txt's "Tested up to" against WordPress's newest release and its betas and release candidates (pipeline item 8,
# D-2607). WordPress 7.2 shipped on 8 December mid-landing and Plugin Check failed every head on the line; the weekly
# canary tests trunk's code, not this line. Run by the canary alone, so a release candidate opens the canary's issue and
# the pin move (D-145) is planned before the release turns CI red, and no pull request is held up by WordPress's
# calendar.
#
# It reads api.wordpress.org's public version check twice, its stable answer and its beta channel's, and takes every
# version offered in either: a release is digits alone, a beta or candidate has -beta or -RC. "Tested up to" names a
# major and minor, so a point release of the same pair passes. Exit 0 when the readme is on the newest; 1 when a newer
# release, beta or candidate is out, naming it; 2 when an answer or the readme can't be read. A tool's request, not the
# plugin's: the plugin's no-outbound rule covers the plugin's code. CBUILD_VERSION_CHECK (a folder holding stable.json
# and beta.json) and CBUILD_README stand in for the two in tools/tested-up-to-selftest.sh.
set -euo pipefail
cd "$(dirname "$0")/.."
readme="${CBUILD_README:-readme.txt}"
tested="$(sed -n 's/^Tested up to:[[:space:]]*\([0-9][0-9.]*\)[[:space:]]*$/\1/p' "$readme" | sed -n 1p)"
if [ -z "$tested" ]; then
	echo "tested-up-to: ${readme} has no Tested up to line." >&2
	exit 2
fi
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
for channel in stable beta; do
	if [ -n "${CBUILD_VERSION_CHECK:-}" ]; then
		cp "$CBUILD_VERSION_CHECK/${channel}.json" "$work/${channel}.json"
	else
		query=''
		[ "$channel" = stable ] || query='?channel=beta'
		curl -fsS --max-time 30 --retry 2 -o "$work/${channel}.json" "https://api.wordpress.org/core/version-check/1.7/${query}" || true
	fi
	if ! jq -e '.offers | type == "array"' "$work/${channel}.json" > /dev/null 2>&1; then
		echo "tested-up-to: could not read WordPress's version check (${channel}); nothing is known, so nothing passes." >&2
		exit 2
	fi
	jq -r '.offers[].version // empty' "$work/${channel}.json" >> "$work/versions"
done
# major.minor of a version, and whether a is past b.
pair() { sed -E 's/^([0-9]+\.[0-9]+).*/\1/' <<< "$1"; }
past() { [ "$1" != "$2" ] && [ "$(printf '%s\n%s\n' "$1" "$2" | sort -V | tail -n 1)" = "$1" ]; }
newest="$(grep -E '^[0-9]+(\.[0-9]+)+$' "$work/versions" | sort -V | tail -n 1 || true)"
coming="$(grep -E '^[0-9]+(\.[0-9]+)+-(beta|RC)[0-9]*$' "$work/versions" | sort -V | tail -n 1 || true)"
echo "readme.txt: Tested up to: ${tested}. WordPress's newest release: ${newest:-none read}; its newest beta or candidate: ${coming:-none}."
status=0
if [ -n "$newest" ] && past "$(pair "$newest")" "$tested"; then
	echo "WordPress $(pair "$newest") is out (${newest}) and readme.txt says Tested up to: ${tested}. Move the wp-env pins to it (D-145), run the suites on it, and raise the line." >&2
	status=1
fi
if [ -n "$coming" ] && past "$(pair "$coming")" "$tested" && { [ -z "$newest" ] || past "$(pair "$coming")" "$(pair "$newest")"; }; then
	echo "WordPress ${coming} is out, ahead of readme.txt's Tested up to: ${tested}. Plan the move to $(pair "$coming") before its release fails Plugin Check." >&2
	status=1
fi
exit "$status"
