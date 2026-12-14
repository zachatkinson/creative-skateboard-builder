#!/usr/bin/env bash
# Builds tmp/creative-skateboard-builder-<version>.zip without dev files, with a production vendor/ autoloader.
# (tmp/ is outside what Plugin Check scans; a zip inside the plugin folder would be flagged.) The version must agree
# across the plugin header, the constant, readme.txt's stable tag and package.json (docs/STANDARDS.md: Versions).
set -euo pipefail
cd "$(dirname "$0")/.."
main=creative-skateboard-builder.php
version="$(grep -E '^ \* Version:' "$main" | awk '{print $3}')"
# shellcheck source=tools/plugin-version.sh
. tools/plugin-version.sh
constant="$(plugin_version "$main")"
stable="$(grep -E '^Stable tag:' readme.txt | awk '{print $3}')"
package="$(node -p "require('./package.json').version")"
for other in "$constant" "$stable" "$package"; do
	if [ "$other" != "$version" ]; then
		echo "Version mismatch: header ${version}, constant ${constant}, readme ${stable}, package.json ${package}." >&2
		exit 1
	fi
done
# A release's zip, which release.yml's build job asks for with CBUILD_RELEASE=1, is made only from an assembled
# changelog: CHANGELOG.md has the version's entry, and no fragment is left in changelog.d/ (`php tools/changelog.php
# --assemble`, D-464). Nothing else checked it before a tag (the 1.9.0 audit's ALL-H-5, D-2320). Any other build, as
# /verify's and CI's dry run, is made from a tree whose fragments wait, and is not held to it.
if [ "${CBUILD_RELEASE:-}" = 1 ]; then
	unassembled=""
	if ! grep -qE "^## \[${version//./\\.}\]" CHANGELOG.md 2> /dev/null; then
		unassembled+="CHANGELOG.md has no entry for ${version}; assemble the fragments with php tools/changelog.php --assemble ${version} <date>."$'\n'
	fi
	for fragment in changelog.d/*.md; do
		[ -e "$fragment" ] || continue
		unassembled+="${fragment} is not assembled into CHANGELOG.md."$'\n'
	done
	if [ -n "$unassembled" ]; then
		printf '%s' "$unassembled" >&2
		exit 1
	fi
fi
# The build's output goes to a log, printed when it fails: webpack writes its errors to stdout, which this script keeps
# for the zip's path, and `>/dev/null` hid them (F9, D-1527). CBUILD_BUILT=1 says the caller has just built this tree,
# as /verify has, and the build is not made again (S6, D-1528).
if [ "${CBUILD_BUILT:-}" != 1 ]; then
	mkdir -p tmp
	if ! npm run build > tmp/build-zip-build.log 2>&1; then
		tail -n 60 tmp/build-zip-build.log >&2
		echo "npm run build failed (its whole output: tmp/build-zip-build.log)." >&2
		exit 1
	fi
fi
# A zip made from this very tree is reused: plugin-check.sh and upgrade.sh each ask for one in a --full /verify, and
# the second made the same zip again (S6, D-1528). The tree is its commit, the changes to it, the untracked files and
# build/, which git ignores. Outside a git checkout there is no key, and nothing is reused.
zip="tmp/creative-skateboard-builder-${version}.zip"
key=""
if git rev-parse --verify --quiet HEAD > /dev/null 2>&1; then
	key="$({
		git rev-parse HEAD
		git diff HEAD --binary
		git ls-files --others --exclude-standard -z | xargs -0 shasum 2> /dev/null
		[ ! -d build ] || find build -type f -print0 | sort -z | xargs -0 shasum 2> /dev/null
	} | shasum | cut -d' ' -f1)"
fi
if [ -n "$key" ] && [ -s "$zip" ] && [ "$(cat "$zip.key" 2> /dev/null || true)" = "$key" ]; then
	echo "$zip"
	exit 0
fi
rm -f "$zip.key"
stage="$(mktemp -d)/creative-skateboard-builder"
mkdir -p "$stage"
# No dotfile ships, whatever tool left it: caches and configs are all dot-prefixed. .distignore lists the rest.
# In a git checkout the stage is made from the files git tracks or does not ignore, as they stand in the tree, and
# build/, which git ignores: a run's log or a coverage report left in the tree, ignored by git and not named in
# .distignore, used to ship in a local zip, and the reuse key above never read it (ALL-J-3, D-2866). Outside a git
# checkout the tree is all there is.
from=.
if [ -n "$key" ]; then
	# The files first, by name, into a folder of their own; the leave-outs then read that folder as they read the
	# tree, since rsync's excludes do not hold the same way for a list of files on every rsync.
	from="$(dirname "$stage")/tree"
	mkdir -p "$from"
	{
		git ls-files -z --cached --others --exclude-standard
		find build -type f -print0 2> /dev/null
	} | while IFS= read -r -d '' file; do
		# A tracked file deleted in the tree is not there to ship.
		if [ -e "$file" ] || [ -L "$file" ]; then printf '%s\0' "$file"; fi
	done | rsync -a --from0 --files-from=- ./ "$from/"
fi
rsync -a --exclude='.*' --exclude-from=.distignore "$from/" "$stage/"
[ "$from" = . ] || rm -rf "$from"
# Checked as well as excluded, so a change to the line above cannot let one through.
dotfiles="$(find "$stage" -mindepth 1 -name '.*' -print)"
if [ -n "$dotfiles" ]; then
	echo "Dev files would ship; add them to .distignore:" >&2
	echo "$dotfiles" >&2
	exit 1
fi
# Every script the plugin enqueues from build/ is in the zip, built: a zip without one would lose it silently (D-086).
# A path that ends in a slash is a block's directory, registered from its block.json (D-144), with each script its
# block.json names as a file (the builder's store, D-148).
for built in $(grep -rhoE "'build/[a-z0-9/-]+'" src | tr -d "'" | sort -u); do
	files="$built.js $built.asset.php"
	case "$built" in
		build/inline/)
			# What the plugin prints inline (Support\Inline, D-1146): each source in assets/src/inline/, built to a PHP
			# file that returns it.
			files=""
			for source in assets/src/inline/*; do
				files="$files build/inline/${source##*/}.php"
			done
			;;
		*/)
			files="${built}block.json"
			# shellcheck disable=SC2013 # the grep matches [a-z0-9-]+ names only, so a word is a whole name.
			for script in $(grep -oE '"file:\./[a-z0-9-]+\.js"' "assets/src/${built#build/}block.json" | sed -E 's/"file:\.\/([a-z0-9-]+)\.js"/\1/'); do
				files="$files ${built}${script}.js ${built}${script}.asset.php"
			done
			;;
	esac
	for file in $files; do
		if [ ! -s "$stage/$file" ]; then
			echo "The zip would ship without $file, which src/ loads. Run npm run build and look at its output." >&2
			exit 1
		fi
	done
done
# Every stylesheet src/ names from build/ in full, as the admin kit's (D-571).
for file in $(grep -rhoE "'build/[a-z0-9/-]+\.css'" src | tr -d "'" | sort -u); do
	if [ ! -s "$stage/$file" ]; then
		echo "The zip would ship without $file, which src/ loads. Run npm run build and look at its output." >&2
		exit 1
	fi
done
cp composer.json composer.lock "$stage/"
# composer.json stays beside vendor/ so a reviewer (and Plugin Check's missing_composer_json_file) can see what it holds.
( cd "$stage" && composer install --no-dev --no-interaction --quiet --optimize-autoloader && rm -f composer.lock )
# No empty folder ships, vendor/ as installed included: one is what an ignore line leaves when it names a folder's
# contents, not the folder (D-1555).
empty="$(find "$stage" -mindepth 1 -type d -empty -print)"
if [ -n "$empty" ]; then
	echo "Empty folders would ship; leave the folder out whole in .distignore and .gitattributes:" >&2
	parent="$(dirname "$stage")/"
	echo "${empty//"$parent"/}" >&2
	exit 1
fi
mkdir -p tmp
rm -f "$zip"
# Reproducible (D-2645): every entry at the commit's time in UTC, files 0644 and folders 0755, listed in byte order,
# and no extra field (-X: no owner, no second clock), so two builds of one tree are the same bytes
# (tools/zip-reproducible.sh). Outside a git checkout, zip's earliest time, 1980.
stamp="$(TZ=UTC0 git log -1 --format=%cd --date=format-local:%Y%m%d%H%M.%S 2> /dev/null || echo 198001010000.00)"
find "$stage" -type d -exec chmod 0755 {} +
find "$stage" -type f -exec chmod 0644 {} +
TZ=UTC0 find "$stage" -exec touch -h -t "$stamp" {} +
( cd "$(dirname "$stage")" && find creative-skateboard-builder -print | LC_ALL=C sort | TZ=UTC0 zip -q -X -@ "$OLDPWD/$zip" )
rm -rf "$(dirname "$stage")"
[ -z "$key" ] || echo "$key" > "$zip.key"
echo "$zip"
