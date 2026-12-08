#!/usr/bin/env bash
# Everything release.yml does short of publishing: the zip, its SBOMs and its manifest, and the manifest read back by
# the class a shop's site reads it with (Updates\Manifest), so a release never meets a step for the first time and
# never publishes a manifest its own updater would refuse. release.yml's build job runs this very script; CI runs
# it on every full run, and by hand:
# bash tools/release-dry-run.sh
set -euo pipefail
cd "$(dirname "$0")/.."
zip="$(bash tools/build-zip.sh)"
version="$(basename "$zip" .zip | sed 's/^creative-skateboard-builder-//')"
# The SBOM tools are fetched as they run, with their own dependencies unlocked (D-1635): the zip is hashed before they
# run and checked after, so nothing they run can change what is hashed, signed and published after them (the 1.9.0
# audit's ALL-H-4, D-2321).
built="$(shasum -a 256 "$zip" | cut -d' ' -f1)"
bash tools/sbom.sh "$version"
if [ "$(shasum -a 256 "$zip" | cut -d' ' -f1)" != "$built" ]; then
	echo "${zip} changed while the SBOMs were made; nothing is published from it." >&2
	exit 1
fi
php tools/release-manifest.php "$zip" > tmp/info.json
# Every class file of the plugin exits unless WordPress is loaded, so the check says ABSPATH is defined, and the script
# insists on the check's own last line: a check that ended early and quietly would otherwise pass.
checked="$(php -r '
define( "ABSPATH", getcwd() . "/" );
require "vendor/autoload.php";
$data     = json_decode( (string) file_get_contents( "tmp/info.json" ), true );
$manifest = \CreativeBranding\SkateboardBuilder\Updates\Manifest::fromArray( $data );
if ( null === $manifest ) {
	fwrite( STDERR, "The updater would refuse the manifest release.yml would publish (tmp/info.json).\n" );
	exit( 1 );
}
if ( hash_file( "sha256", $argv[1] ) !== $manifest->sha256 ) {
	fwrite( STDERR, "The manifest does not carry the zip checksum.\n" );
	exit( 1 );
}
echo "Manifest: ", $manifest->version, ", ", count( $manifest->changelog ), " changelog line(s), accepted by Updates\\Manifest.\n";
' "$zip")"
echo "$checked"
grep -q 'accepted by Updates' <<<"$checked" || { echo "The manifest was not checked." >&2; exit 1; }
# The release's notes, from the manifest's changelog: release.yml's publish job has no PHP and no checkout, so they
# are written here and handed on with the other files.
php -r '$m = json_decode( (string) file_get_contents( "tmp/info.json" ), true ); echo "- ", implode( "\n- ", $m["changelog"] ), "\n";' > tmp/release-notes.md
grep -q '^- .' tmp/release-notes.md || { echo "The release notes are empty." >&2; exit 1; }
echo "Release dry run: ${zip}, two SBOMs, info.json and the release notes are ready; nothing was published."
