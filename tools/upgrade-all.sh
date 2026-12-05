#!/usr/bin/env bash
# The update from published releases below this one, each from its own zip on a site with the shop's data made on it
# (D-232). Each run is tools/upgrade.sh's, which puts the site back as it found it.
# Which releases is tools/upgrade-releases.sh's answer: routine, those a shop could update from by its support floor,
# which while unset is the previous release alone (D-549); with --release, before every release tag, the set chosen by
# risk from 1.0.0, the oldest supported release, as WordPress core chooses its own (D-2046). --every is its old name.
# Run: npm run upgrade:all [-- --release] (wp-env up, Playwright's Chromium installed, gh signed in).
set -euo pipefail
cd "$(dirname "$0")/.."
mode="${1:-}"
case "$mode" in
	'' | --release | --every) ;;
	*) echo "upgrade:all: unknown option '$mode'; the option is --release" >&2; exit 2 ;;
esac
slug=creative-skateboard-builder
releases=zachatkinson/creative-releases
version="$(sed -n "s/^define( 'CBUILD_VERSION', '\([^']*\)' );/\1/p" "$slug.php")"
mkdir -p tmp/releases
# Every release the repository holds, of every plugin, so the limit is well above their count.
published="$(gh release list -R "$releases" --limit 1000 --json tagName --jq '.[].tagName' | sed -n "s/^$slug-//p")"
# shellcheck disable=SC2086 # The mode is one word or none.
tags="$(printf '%s\n' "$published" | bash tools/upgrade-releases.sh "$version" $mode)"
echo "upgrade:all updates from: $(printf '%s' "$tags" | tr '\n' ' ')"
done=0
for tag in $tags; do
	echo "== From $tag to $version"
	gh release download "$slug-$tag" -R "$releases" -p "$slug-$tag.zip" -D tmp/releases --clobber
	bash tools/upgrade.sh "tmp/releases/$slug-$tag.zip"
	done=$((done + 1))
done
if [ -n "$mode" ]; then
	echo "Upgrade: the release run's $done releases below $version ($(printf '%s\n' "$tags" | paste -sd ' ' -)) update to it with their data (D-2046)."
else
	echo "Upgrade: the $done supported releases below $version ($(printf '%s\n' "$tags" | paste -sd ' ' -)) update to it with their data."
fi
