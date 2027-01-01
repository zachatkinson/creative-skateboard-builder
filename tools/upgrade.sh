#!/usr/bin/env bash
# An update from the previous release, on wp-env's browser site, as a shop makes it (Cowork's M7 review, F3; D-208):
#   1. the previous release's own zip, as published to the releases repository, is installed on a site with none of
#      the plugin's data;
#   2. the graph check, once each for an admin request, a cron request (automatic updates) and a WP-CLI one: with the
#      previous release booted, this release's files are put in its place and its container is asked for every
#      service it can build, and each public method its callers use is compared (tools/upgrade/graph.php);
#   3. the update itself, through Plugins › Add New › Upload Plugin and "Replace current with uploaded", which deletes
#      the uploaded zip in the same request that replaced the files: the page must say the plugin was updated, with no
#      critical error, no PHP error naming the plugin, and no zip left in uploads; the next admin page, Plugins, migrates
#      to this release's schema.
# As zip-lifecycle.sh, both zips' folders are renamed to cbuild-zip, so the checkout wp-env mounts is never replaced.
# Run: npm run upgrade [-- <the previous release's zip>] (wp-env up, Playwright's Chromium installed). Without a zip,
# the newest release below this one is downloaded from the releases repository with gh.
set -euo pipefail
cd "$(dirname "$0")/.."
# The plugin loads nothing without Composer's autoloader: the first call that keeps the site's data would fail on "Class ...\Plugin not found"
# after the build and the downloads (D-3695). Worded as the plugin's own notice (creative-skateboard-builder.php).
[ -r vendor/autoload.php ] || { echo 'upgrade: vendor/ is missing: run "composer install" first.' >&2; exit 1; }
# shellcheck source=tools/ports.sh
source tools/ports.sh
slug=creative-skateboard-builder
# Every queue group the plugin files jobs in, as Install\QueueGroups::all() names them: its own and, from 1.7.0, the
# upkeep jobs' (D-1767), and from 1.10.0 the print files' (D-2835). The update runs and checks each; it read the
# plugin's own alone (the 1.9.0 audit's ALL-H-1, D-2322). tools/site-tools-selftest.sh holds the list to the class's.
groups=(creative-skateboard-builder creative-skateboard-builder-upkeep creative-skateboard-builder-print)
copy=cbuild-zip
releases=zachatkinson/creative-releases
# shellcheck source=tools/plugin-version.sh
. tools/plugin-version.sh
version="$(plugin_version "$slug.php")"
schema="$(plugin_schema)"
[ -n "$version" ] && [ -n "$schema" ] || { echo "upgrade: the version or the schema was not found" >&2; exit 1; }

previous="${1:-}"
if [ -z "$previous" ]; then
	# The newest published release a shop could be on: this version itself once it is published, as the tree after a
	# release's tag is past it until the next milestone moves the version (D-1037), and otherwise the newest below it, by
	# version, not by date. It is the release the update is made live from, so --live answers both (G-7, D-3603).
	published="$(bash tools/upgrade-releases.sh --published)"
	tag="$(printf '%s\n' "$published" | bash tools/upgrade-releases.sh --live "$version")" || { echo "upgrade: no release below $version" >&2; exit 1; }
	mkdir -p tmp/releases
	gh release download "$slug-$tag" -R "$releases" -p "$slug-$tag.zip" -D tmp/releases --clobber
	previous="tmp/releases/$slug-$tag.zip"
fi
[ -f "$previous" ] || { echo "upgrade: $previous is not there" >&2; exit 1; }

# Both zips, their folder renamed; this release's files also unzipped, for the graph check to copy in.
rm -rf tmp/upgrade && mkdir -p tmp/upgrade/old tmp/upgrade/new
unzip -q "$previous" -d tmp/upgrade/old
mv "tmp/upgrade/old/$slug" "tmp/upgrade/old/$copy"
( cd tmp/upgrade/old && zip -qr ../old.zip "$copy" )
zip="$(bash tools/build-zip.sh)"
unzip -q "$zip" -d tmp/upgrade/new
mv "tmp/upgrade/new/$slug" "tmp/upgrade/new/$copy"
upload="$copy-$version.zip"
( cd tmp/upgrade/new && zip -qr "../$upload" "$copy" )
from="$(plugin_version "tmp/upgrade/old/$copy/$slug.php")"

here=wp-content/plugins/$slug
noise_file="tmp/upgrade-noise.txt"
: > "$noise_file"
# WP-CLI's calls, wp() and wp_said(), and why one answered nothing (said_nothing(), F2): tools/upgrade/wp.sh.
# shellcheck source=tools/upgrade/wp.sh
source tools/upgrade/wp.sh
noise() {
	[ -s "$noise_file" ] || return 0
	# The plugin's own files, either copy: a notice from them fails the run. Another's (WordPress, WooCommerce, WP-CLI) is listed.
	# A notice is PHP's shape, "<kind>: <message> in <file> on line <n>": a WP-CLI line that only names a file of the plugin's,
	# with a stray "Deprecated: " in front of it, is not one.
	local own="(Deprecated|Warning|Notice|Fatal error): .* in [^ ]*/plugins/($slug|$copy)/[^ ]+ on line [0-9]+"
	if grep -qE "$own" "$noise_file"; then
		grep -E "$own" "$noise_file" | sort -u | sed 's/^/   /' >&2
		fail "a WP-CLI call printed the plugin's PHP notices above"
	fi
	sort -u "$noise_file" | sed 's/^/   not the plugin'"'"'s: /'
}
# The plugin's data on the site as the run finds it, kept in a file and checked as the run ends (D-1022): step 1's
# uninstall deletes every kit's documents, every part's specs and the plugin's options, the browser tests' among them.
kept="$here/tmp/upgrade-kept.txt"
# keep() and put_back(): tools/site-kept.sh, the zip lifecycle's too (ALL-N-8, D-2866).
# shellcheck source=tools/site-kept.sh
source tools/site-kept.sh
found=''
restore() {
	# What the seed made goes with the run, so a browser run after it meets the site as it was (audit of 1.0.0, M8).
	wp eval-file "$here/tools/upgrade/seed.php" clean >/dev/null
	wp plugin deactivate "$copy" >/dev/null
	wp plugin uninstall "$copy" --skip-delete >/dev/null
	npx wp-env run cli -- bash -c "rm -rf wp-content/plugins/$copy wp-content/mu-plugins/cbuild-loaded.php wp-content/mu-plugins/cbuild-quiet-queue.php" >/dev/null 2>&1 || true
	wp plugin activate "$slug" >/dev/null
	# Step 1's uninstall took every kit's documents, every part's specs and the plugin's options, the browser tests' among
	# them. The browser fixture makes its own again, and what the run kept puts back the rest, such as what a browser test
	# saved, so a browser run, a walkthrough or a look at the Catalogue check after this one meets the site it left (D-1022).
	[ -n "$found" ] || return 0
	put_back "$found" upgrade "$kept"
}
trap restore EXIT

# A PHP error naming the copy, or a database error on one of the plugin's tables, counted in the site's debug log: a
# queue runner the old release started keeps writing for up to 30 seconds after the update (D-378, D-1350).
errors() { wp eval '$log = WP_CONTENT_DIR . "/debug.log"; echo is_readable( $log ) ? preg_match_all( "#PHP (Fatal|Warning|Deprecated|Notice)[^\n]*cbuild-zip|WordPress database error[^\n]*cbuild_#", (string) file_get_contents( $log ) ) : 0;' | tail -n 1; }
# counted_errors: errors(), which must be a number: an empty answer would read as "no new error" (F2).
counted_errors() {
	local count
	count="$(errors)"
	case "$count" in '' | *[!0-9]*) said_nothing "the site's debug log could not be read: '$count'" ;; esac
	printf '%s' "$count"
}

# No queue runner in the middle of a batch. Action Scheduler's WP-CLI runner will not start while another batch holds a
# claim, of any group, one being the limit (WooCommerce 11.3.1, packages/action-scheduler/classes/WP_CLI/
# ActionScheduler_WPCLI_QueueRunner.php:87 to :91, and classes/abstracts/ActionScheduler_Abstract_QueueRunner.php:298),
# and the actions in that batch stay pending until it ends. A runner a page request started, an earlier release's above
# all, is waited for, up to three minutes (D-427).
settle() {
	local claims='' tries=0
	while :; do
		claims="$(wp eval 'echo (int) ActionScheduler::store()->get_claim_count();' | tail -n 1)"
		case "$claims" in '' | *[!0-9]*) said_nothing "the queue's batches could not be counted: '$claims'" ;; esac
		[ "$claims" = 0 ] && return 0
		tries=$((tries + 1))
		[ "$tries" -lt 90 ] || fail "a queue runner still held $claims batches after three minutes"
		sleep 2
	done
}
# The plugin's jobs, run as the queue runs them, until none is left: with `due`, those due now; with `all`, the waiting
# ones too, as the queue will run them once they are due (D-378), up to half a day on: the daily pruning of the
# composed pictures, which a build added to the cart queues, queues its next run a day on each time it runs (S14-8,
# D-1350). Each round waits for a runner in the middle of a batch, then runs every action listed: `action list` gives five unless asked for every one (as_get_scheduled_actions(),
# packages/action-scheduler/functions.php:433), and a job can queue the next (D-427).
jobs() {
	local ids='' round=0
	local when=()
	when=(--date=now --date_compare='<=')
	[ "$1" = all ] && when=(--date='+12 hours' --date_compare='<=')
	while :; do
		settle
		ids=''
		for group in "${groups[@]}"; do
			listed="$(wp action-scheduler action list --group="$group" --status=pending ${when[@]+"${when[@]}"} --per_page=-1 --field=id --format=ids | tail -n 1)"
			case "$listed" in '') wp_ok || said_nothing "the plugin's waiting jobs in $group could not be listed: ''" ;; *[!0-9\ ]*) said_nothing "the plugin's waiting jobs in $group could not be listed: '$listed'" ;; esac
			ids="${ids:+$ids }$listed"
		done
		[ -n "$ids" ] || return 0
		round=$((round + 1))
		[ "$round" -le 20 ] || fail "the plugin's jobs still queue more after 20 rounds: $ids"
		# shellcheck disable=SC2086 # One ID a word.
		wp action-scheduler action run $ids >/dev/null
	done
}

mkdir -p tmp
counted="$(keep save "$kept")"
case "$counted" in [0-9]*) found="$counted" ;; *) said_nothing "the plugin's data on the site could not be kept: '$counted'" ;; esac
echo "1. The site without the plugin's data, and $from from the releases repository."
# A runner the run before this one left working ends first, so each release's run starts from a still queue (D-427).
settle
wp plugin deactivate "$slug" >/dev/null
wp plugin uninstall "$slug" --skip-delete >/dev/null
wp plugin install "$here/tmp/upgrade/old.zip" --force --activate >/dev/null
[ "$(wp plugin get "$copy" --field=version | tail -n 1)" = "$from" ] || fail "$from did not install"

# The update is made live, in one request with both releases' code (D-208), from the previous release alone. From an
# older one it is made deactivated, as the readme's upgrade notice says, and the check of its container in the update's
# request is not made: an older release's code may call what later releases removed (D-2046, Zach 5 Dec). Before 0.6.0,
# the releases were the agency's own builds, updated deactivated as their readme said (D-208).
published="${published:-$(bash tools/upgrade-releases.sh --published)}"
live="$(printf '%s\n' "$published" | bash tools/upgrade-releases.sh --live "$version")" || fail "the release updated live to $version was not found"
clean=1
[ "$(printf '%s\n%s\n' "$from" "$live" | sort -V | sed -n 1p)" = "$live" ] || clean=0

# old_fixture: the previous release's own browser fixture, read from its tag and run on the site, its answer in `said`.
old_fixture() {
	rm -rf tmp/upgrade/fixture && mkdir -p tmp/upgrade/fixture
	git rev-parse -q --verify "refs/tags/v$from" >/dev/null || git fetch -q --depth=1 origin tag "v$from" 2>/dev/null || true
	said=''
	if git cat-file -e "v$from:tests/e2e/fixtures/shop.php" 2>/dev/null; then
		# Each file read from the tag itself: from 1.2.0, .gitattributes export-ignores tests/ (D-346), so git archive of
		# the tag gives nothing (D-414).
		git ls-tree -r --name-only "v$from" tests/e2e/fixtures | while IFS= read -r path; do
			mkdir -p "tmp/upgrade/fixture/$(dirname "$path")"
			git show "v$from:$path" > "tmp/upgrade/fixture/$path"
		done
		said="$(wp_said eval-file "$here/tmp/upgrade/fixture/tests/e2e/fixtures/shop.php")"
		# shellcheck disable=SC2001 # sed indents every line of the answer; a parameter expansion would miss the first.
		case "$said" in *"Fatal error"*|*"Error:"*) echo "$said" | sed 's/^/   /'; fail "$from's own fixture did not run" ;; esac
	fi
}

if [ "$clean" = 0 ]; then
	echo "2. From $from, before $live: updated deactivated, as the readme's upgrade notice says (D-2046)."
else
echo "2. $from's container, asked for each of its services from $version's files, and a shopper's page begun on it."
wp plugin install "$here/tmp/upgrade/old.zip" --force >/dev/null
said="$(wp_said --skip-plugins="$copy" eval-file "$here/tools/upgrade/graph.php" services "wp-content/plugins/$copy" "$here/tmp/upgrade/services.json")"
echo "$said" | grep . | sed 's/^/   /'
case "$said" in *Success:*) ;; *) fail "the services were not listed" ;; esac
# The unit suite asks the same of the newest release's container, with no site (tests/Unit/PreviousContainerTest.php,
# D-880): its copy of that container and of this list must be this release's, so it is checked when no zip is given.
# The list names the WooCommerce methods the old release calls, so it is the newest pair's: on the oldest
# (.wp-env.override.json, npm run env:oldest) WooCommerce 11.2 lacks 11.3's customs methods, and it is not checked (D-1023).
# From 1.7.0 the container reads its lists in src/Wiring/, kept beside it as Wiring/<class>.php.txt (D-1113, D-1950).
# The fixture's services are held to the list once narrowed as the list is: kept as its release made it, it may still
# name a class the narrowing now leaves off, which the next release's fixture drops (tools/upgrade/same-services.php, D-4166).
same_wiring() {
	local old="tmp/upgrade/old/$copy/src/Wiring" kept=tests/Fixtures/previous-release/Wiring file
	[ -d "$old" ] || { [ ! -d "$kept" ] && return 0; return 1; }
	[ -d "$kept" ] || return 1
	[ "$(find "$old" -name '*.php' | wc -l)" -eq "$(find "$kept" -name '*.php.txt' | wc -l)" ] || return 1
	for file in "$old"/*.php; do
		cmp -s "$file" "$kept/$(basename "$file").txt" || return 1
	done
}
if [ -z "${1:-}" ] && [ ! -f .wp-env.override.json ] && ! { cmp -s "tmp/upgrade/old/$copy/src/Container.php" tests/Fixtures/previous-release/Container.php.txt && same_wiring && php tools/upgrade/same-services.php "tmp/upgrade/old/$copy" tests/Fixtures/previous-release/services.json tmp/upgrade/services.json; }; then
	fail "tests/Fixtures/previous-release/ is not $from's: copy tmp/upgrade/old/$copy/src/Container.php to its Container.php.txt, each file of its src/Wiring/ to Wiring/<name>.php.txt and tmp/upgrade/services.json to its services.json, rebuild its constructions.json, members.json and receivers.json with php tools/upgrade/calls.php (D-1450, D-1351, D-4281) and its reaches.json with php tests/Support/write-previous-reaches.php, and run the unit suite (D-880)"
fi
# A shopper's page begun on the previous release and drawn after the files are replaced (tools/upgrade/straddle.php,
# D-1610, D-1611): its old BuilderPage::render() includes this release's templates, and its old StepShelf loads this
# release's classes. The script was run by hand once, for 1.7.0, and by nothing since (ALL-N-6, D-2866). It runs here,
# before the graph checks, while the copy's folder still holds the previous release's files and its schema is its own:
# on a kit that release's own fixture makes, which step 3's clean install removes with the rest.
old_fixture
deck="$(wp eval-file "$here/tools/upgrade/seed.php" deck | tail -n 1)"
case "$deck" in deck:[1-9]*) ;; *) said_nothing "$from's fixture made no published kit with a deck step to draw: '$deck'" ;; esac
said="$(wp_said --skip-plugins="$copy" eval-file "$here/tools/upgrade/straddle.php" "wp-content/plugins/$copy" "$here/tmp/upgrade/new/$copy" "${deck#deck:}")"
echo "$said" | grep . | sed 's/^/   /'
case "$said" in *Success:*) ;; *) fail "a shopper's page begun on $from does not draw on $version's files" ;; esac
for kind in admin cron cli; do
	wp plugin install "$here/tmp/upgrade/old.zip" --force >/dev/null
	said="$(wp_said --skip-plugins="$copy" eval-file "$here/tools/upgrade/graph.php" check "wp-content/plugins/$copy" "$here/tmp/upgrade/services.json" "$here/tmp/upgrade/new/$copy" "$kind")"
	echo "$said" | grep . | sed 's/^/   /'
	case "$said" in *Success:*) ;; *) fail "$from's container does not fit $version's files in a $kind request" ;; esac
done
fi

echo "3. $from updated to $version through the upload screen."
# The graph check left this release's files in the copy's folder, and WP-CLI booted them: a clean install of the
# previous release again, its data and schema its own.
wp plugin deactivate "$copy" >/dev/null
wp plugin uninstall "$copy" --skip-delete >/dev/null
wp plugin install "$here/tmp/upgrade/old.zip" --force --activate >/dev/null
[ "$(wp plugin get "$copy" --field=status | tail -n 1)" = active ] || fail "$from is not active before the update"
# The shop as it stood on that release (milestone 9): products with SKUs, prices and stock, which the old release's
# own jobs read into its tables, and a paid order holding them, so the update meets data and not an empty site.
seed="$(wp eval-file "$here/tools/upgrade/seed.php" | tail -n 1)"
case "$seed" in order:*) ;; *) fail "the shop's data was not made on $from: $seed" ;; esac
# The release's own kits, parts and specs, made by its own browser fixture with its own classes, so they are stored as
# that release stored them (D-232). Kits arrived in 0.4.0; before then, the fixture made none.
old_fixture
kits="$(wp eval-file "$here/tools/upgrade/seed.php" kits | tail -n 1)"
# The kits the old release reads, how many have the 3D view on, and how many of those show both views or open in 3D
# ("kits:8 3d:4 both:3 first:1"). A release before 1.5.0 has no board view, and seed.php counts its kits as D-690
# reads them: both views for each with 3D on, none in 3D first (D-1037).
first="${kits##* first:}"
both="${kits##* both:}"; both="${both%% *}"
three="${kits##* 3d:}"; three="${three%% *}"
kits="${kits%% *}"
kits="${kits#kits:}"
# A release from 0.4.0 on whose own fixture made no kit fails here, with what the fixture said, not later at the grip
# no kit offers: CI's run on #173 stopped there on 0.9.0 and said nothing of why (D-539).
if [ "$kits" = 0 ] && [ "$(printf '%s\n' 0.4.0 "$from" | sort -V | sed -n 1p)" = 0.4.0 ]; then
	answer="${said:-the fixture of v$from was not found, so it did not run}"
	# shellcheck disable=SC2001 # sed indents every line of the answer; a parameter expansion would miss the first.
	echo "$answer" | sed 's/^/   /'
	fail "the fixture of $from made no kit"
fi
saved="$(wp eval-file "$here/tools/upgrade/seed.php" saved | tail -n 1)"
user="${saved#saved:}"; [ "$user" = none ] && user=0
# A grip with a layer image and no spec, as the demo's were, from 0.7.0 (#129, D-373): until 1.2.0 it got no copies.
layer="$(wp eval-file "$here/tools/upgrade/seed.php" layer | tail -n 1)"
case "$layer" in layer:*) ;; *) fail "the grip with a layer image was not made on $from: $layer" ;; esac
layer="${layer#layer:}"; [ "$layer" = none ] && layer=0
# A build placed through the old release's own cart and checkout, from 0.5.0 (S14-8, O7): the update must read the
# order's build as the old release wrote it.
placed="$(wp eval-file "$here/tools/upgrade/seed.php" placed | tail -n 1)"
case "$placed" in placed:[0-9]*|placed:none) ;; *) fail "the build was not placed through $from's cart: $placed" ;; esac
placed="${placed#placed:}"; [ "$placed" = none ] && placed=0
# From 1.8.0, a build whose bolts' photo the old release read and kept, its state asked for on the old release (#259,
# D-2191): the brass photo 1.8.0 read black (#255). The update must read it again, not keep 1.8.0's reading for 30 days.
bolts="$(wp eval-file "$here/tools/upgrade/seed.php" bolts | tail -n 1)"
case "$bolts" in bolts:none | "bolts:"[0-9]*" "[0-9]*" "*) ;; *) fail "the build with brass bolts was not read on $from: $bolts" ;; esac
bolts="${bolts#bolts:}"
# From 1.5.0, a build whose pale wheel's photo the old release refused and kept (#266, D-2198): this release reads it,
# its wheel face reader the second, so the refusal is read again with the update, not kept for 30 days.
wheel="$(wp eval-file "$here/tools/upgrade/seed.php" wheel | tail -n 1)"
case "$wheel" in wheel:none | "wheel:"[0-9]*" "[0-9]*" "*) ;; *) fail "the build with a pale wheel was not read on $from: $wheel" ;; esac
wheel="${wheel#wheel:}"
# From 1.9.0, a shopper's graphic the old release recorded, its file by its token (D-2700): the update renames nothing,
# so it is found and served by that name and goes with the retention.
graphic="$(wp eval-file "$here/tools/upgrade/seed.php" graphic | tail -n 1)"
case "$graphic" in graphic:none | "graphic:"[0-9a-f]*) ;; *) fail "the graphic was not recorded on $from: $graphic" ;; esac
graphic="${graphic#graphic:}"
# From 1.10.0, a graphic placed, saved and ordered, each at one placement, and 1.11.0's floor in the settings the old
# release reads, as after a rollback (the 1.11.0 spec review's SR-2, D-3608): the old release reads its own print
# settings as before, and the update reads back both placements as written and the floor.
art_kept="$(wp eval-file "$here/tools/upgrade/seed.php" graphic-kept | tail -n 1)"
case "$art_kept" in graphic-kept:none | "graphic-kept:"[0-9a-f]*" "*) ;; *) fail "the placed, saved and ordered graphic was not kept on $from: $art_kept" ;; esac
art_kept="${art_kept#graphic-kept:}"
floor="$(wp eval-file "$here/tools/upgrade/seed.php" least-dpi | tail -n 1)"
case "$floor" in least-dpi:none | least-dpi:kept) ;; *) fail "$from read its print settings otherwise with 1.11.0's floor beside them: $floor" ;; esac
# From here to the update, the classes of the old release's that its requests load are recorded (D-1352): its queue
# run, a request to its state route for each published kit, its admin screens (B11, D-1540), and the update's own
# request (tools/upgrade/loaded.php).
# The recorder hears a request only while it runs the old release on that release's own files: the release is named
# beside it (CI's run 47152979296).
printf '%s' "$from" > tmp/upgrade/loaded-from.txt
[ "$clean" = 0 ] || npx wp-env run cli -- bash -c "mkdir -p wp-content/mu-plugins && cp $here/tools/upgrade/loaded.php wp-content/mu-plugins/cbuild-loaded.php" >/dev/null 2>&1 || fail "the recorder of loaded classes was not put in place"
# The old release's jobs, not run here: they wait through the update, which no runner works across (#252, D-2186), and
# run after it on this release's code. WP-CLI's runner does nothing while a page request's holds a batch.
if [ "$clean" = 1 ]; then
	# The measure's queue run is made to happen (#232, D-1532): while it runs, no runner but WP-CLI's takes a job, and a
	# probe job of the harness's own, with a handler that does nothing, runs beside the old release's. Then a queue kind
	# with no class means the recorder broke, never that another runner took the jobs first. The quiet queue goes before
	# the state route's requests and the update, which meet the queue as a shop's do (D-378).
	npx wp-env run cli -- bash -c "cp $here/tools/upgrade/quiet-queue.php wp-content/mu-plugins/cbuild-quiet-queue.php" >/dev/null 2>&1 || fail "the quiet queue was not put in place"
	# A runner a request started before it is waited for.
	settle
	queued="$(wp eval-file "$here/tools/upgrade/seed.php" jobs | tail -n 1)"
	# An empty answer names the WP-CLI call, its exit code and its stderr: CI's run 50571423547 failed here with an empty
	# answer and nothing said why, and the same update passed on a lane at the same commit.
	case "$queued" in
		jobs:*cbuild_*'|'[0-9]*) ;;
		'') said_nothing "the old release's jobs were not queued for the measure: ''" ;;
		*) fail "the old release's jobs were not queued for the measure: $queued" ;;
	esac
	probe="$(wp eval 'echo (int) as_enqueue_async_action( "cbuild_upgrade_probe", array(), "cbuild-upgrade-probe" );' | tail -n 1)"
	case "$probe" in '' | 0 | *[!0-9]*) said_nothing "the queue's probe job was not queued on $from: '$probe'" ;; esac
	# Run by ID, the probe's last.
	# shellcheck disable=SC2086 # One ID a word.
	wp action-scheduler action run ${queued#*|} "$probe" >/dev/null
	npx wp-env run cli -- bash -c "rm -f wp-content/mu-plugins/cbuild-quiet-queue.php" >/dev/null 2>&1 || true
	[ -s tmp/upgrade/loaded-queue.json ] || fail "the queue run on $from recorded no class, though WP-CLI ran its jobs and the probe: the recorder (tools/upgrade/loaded.php) is broken (#232)"
fi
for group in "${groups[@]}"; do
	wp action-scheduler run --group="$group" >/dev/null
done
echo "   on $from: $seed; kits $from reads: $kits; $saved; layer image $layer; placed order $placed; brass bolts (kit, hardware, colour) $bolts; pale wheel (kit, wheels, face) $wheel"
if [ "$clean" = 1 ]; then
	# The kits the old release reads, not every kit product: one only a newer fixture made has no documents after step 1
	# and is rightly no kit to the old release (D-2177).
	kit_ids="$(wp eval-file "$here/tools/upgrade/seed.php" kit-ids | tail -n 1)"
	case "$kit_ids" in kit-ids:*) kit_ids="${kit_ids#kit-ids:}" ;; *) fail "the kits $from reads could not be listed: '$kit_ids'" ;; esac
	[ -n "$kit_ids" ] || fail "$from reads no published kit to ask its state route of"
	for kit in $kit_ids; do
		curl -sf -o /dev/null "http://localhost:${CBUILD_PORT}/?rest_route=/cbuild/v1/kits/$kit/state" || fail "$from's state route did not answer for the kit $kit"
	done
	# The admin screens that build the admin's form on the old release, opened as the shop's admin while the recorder
	# hears them (B11, D-1540): the Builder page's tabs (Spec tables and a table's own page, Import and export, the
	# Catalogue check), the Builder settings tab, a part's edit screen with its Part specs panel, and each kit's with its
	# Build tab. never-loaded.json exempts a class that no admin request loads; these are the requests that would.
	part="$(wp eval 'echo implode( " ", wc_get_products( array( "type" => "simple", "limit" => 1, "return" => "ids", "status" => "publish" ) ) );' | tail -n 1)"
	case "$part" in '' | *[!0-9]*) said_nothing "$from has no part whose edit screen opens the Part specs panel: '$part'" ;; esac
	screens=("admin.php?page=cbuild" "admin.php?page=cbuild&tab=import" "admin.php?page=cbuild&tab=check" "admin.php?page=wc-settings&tab=cbuild" "post.php?post=${part}&action=edit")
	for kit in $kit_ids; do screens+=("post.php?post=${kit}&action=edit"); done
	node tools/upgrade/screens.mjs "${screens[@]}" > tmp/upgrade/screens.txt || fail "$from's admin screens did not open as its admin's (tmp/upgrade/screens.txt)"
	[ -s tmp/upgrade/loaded-screens.json ] || fail "the admin screens opened on $from recorded no class: the recorder (tools/upgrade/loaded.php) did not hear them (B11)"
fi
# No queue runner works through the upload (#252, D-2186). WordPress replaces an uploaded plugin's files in place, its
# folder deleted and the new one copied, with no maintenance mode outside cron (WordPress 7.1.5,
# wp-admin/includes/class-plugin-upgrader.php, active_before()), so a runner the old release started that loads one of
# its classes mid-copy meets a file that is gone, as CI's run 47700213597 logged. The quiet queue stops page requests
# and WP-Cron starting one, and a runner already working is waited for; the jobs wait, and run after the update.
npx wp-env run cli -- bash -c "mkdir -p wp-content/mu-plugins && cp $here/tools/upgrade/quiet-queue.php wp-content/mu-plugins/cbuild-quiet-queue.php" >/dev/null 2>&1 || fail "the quiet queue was not put in place for the upload"
settle
before="$(counted_errors)"
[ "$clean" = 1 ] || wp plugin deactivate "$copy" >/dev/null
page="$(node tools/upgrade/upload.mjs "tmp/upgrade/$upload")"
npx wp-env run cli -- bash -c "rm -f wp-content/mu-plugins/cbuild-quiet-queue.php" >/dev/null 2>&1 || true
# The recorder goes before this release's jobs run, so it holds the old release's classes alone.
npx wp-env run cli -- bash -c "rm -f wp-content/mu-plugins/cbuild-loaded.php" >/dev/null 2>&1 || true
echo "$page" | grep -E 'updated successfully|critical error' | sed 's/^/   /' || true
case "$page" in *"critical error"*) fail "the update page ended in a critical error" ;; esac
case "$page" in *"Plugin updated successfully"*) ;; *) fail "the update page did not say the plugin was updated" ;; esac
after="$(counted_errors)"
[ "$after" = "$before" ] || fail "the update logged a PHP error naming the plugin or a database error on its tables ($before before, $after after)"
if [ "$clean" = 0 ]; then
	wp plugin activate "$copy" >/dev/null
	jobs due
fi
state="$(wp plugin get "$copy" --field=version | tail -n 1)|$(wp plugin get "$copy" --field=status | tail -n 1)|$(wp option get cbuild_db_version | tail -n 1)"
[ "$state" = "$version|active|$schema" ] || fail "after the update: $state (version|status|schema)"
# WordPress keeps the upload under its own name, as an attachment, until the update's request deletes both.
left="$(wp post list --post_type=attachment --post_mime_type=application/zip --format=count | tail -n 1)|$(npx wp-env run cli -- find wp-content/uploads -name "$upload" 2>/dev/null | tr -d '\r' | grep -c . || true)"
[ "$left" = "0|0" ] || fail "the uploaded zip was left behind: $left (attachments|files)"
echo "   version|status|schema: $state; no zip left in uploads."
if [ "$clean" = 1 ]; then
	# No class of never-loaded.json is loaded by the old release before the swap, in any kind of request. With no zip
	# given, a class it loaded that the fixture does not list is a note, not a failure: CI's runs load some a lane's do
	# not (CI's run 47162605155). The run's own list is printed on one line, so the fixture can be topped up from CI's
	# log (D-1352).
	fixture=()
	[ -n "${1:-}" ] || [ -f .wp-env.override.json ] || fixture=(tests/Fixtures/previous-release/loaded.json tests/Fixtures/previous-release/members.json)
	# shellcheck disable=SC2001 # sed indents every line of the answer; a parameter expansion would miss the first.
	said="$(php tools/upgrade/loaded-check.php tmp/upgrade tests/Fixtures/previous-release/never-loaded.json ${fixture[@]+"${fixture[@]}"})" || { echo "$said" | sed 's/^/   /' >&2; fail "$from's loaded classes do not hold the exemptions or the fixture (D-1352)"; }
	# shellcheck disable=SC2001 # as above.
	echo "$said" | sed 's/^/   /'
	echo "   Remaking the fixture: the list below is tests/Fixtures/previous-release/loaded.json, and loaded.release names $from."
	echo "   This run's loaded classes: $(php -r 'echo json_encode( json_decode( (string) file_get_contents( $argv[1] ) ) );' tmp/upgrade/loaded.json)"
fi
# The release's own jobs after the update, then the data read by this release: the order with its lines, the old
# release's kits and their presets, its saved build, and no failed job of the plugin's. The update's own jobs are due a
# few minutes on, past any runner the old release started (D-378), so every waiting job is run, as the queue will once
# they are due, and only once the old release's runner has let go of its batch (D-427).
jobs all
read="$(wp eval-file "$here/tools/upgrade/seed.php" read "${seed#order:}" "$user" "$layer" "$placed" | tail -n 1)"
# The specs index has lost its source columns (D-1344, D-1955) and kept its rows.
index="$(wp eval 'global $wpdb; $t = $wpdb->prefix . "cbuild_specs"; echo implode( ",", $wpdb->get_col( "SHOW COLUMNS FROM $t" ) ), "|", (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" );' | tail -n 1)"
case "$index" in "part_id,spec,number,text,indexed_at|0" | "part_id,spec,number,text,indexed_at|") fail "after the update, the specs index is empty: $index" ;; "part_id,spec,number,text,indexed_at|"*) ;; *) fail "after the update, the specs index has the columns $index (columns|rows)" ;; esac
# A read that answers nothing says why: the call, its exit code and its stderr (said_nothing(); CI run 50996662641's
# oldest leg failed here with an empty answer and no reason).
case "$read" in read:*) ;; *) said_nothing "after the update, the shop's data did not read: $read" ;; esac
# The brass bolts the old release read are gold, read again by this release's colour reader (#255, #259).
if [ "$bolts" != none ]; then
	read -r bolts_kit bolts_part _ <<< "$bolts"
	again="$(wp eval-file "$here/tools/upgrade/seed.php" bolts-read "$bolts_kit" "$bolts_part" | tail -n 1)"
	[ "$again" = "bolts-read:#c9a54e gold" ] || fail "after the update, the brass bolts $from read as ${bolts#* * } are $again, not gold: a reading an older reader kept was used (#259)"
	echo "   brass bolts: ${bolts#* * } on $from, ${again#bolts-read:} after the update."
fi
# The pale wheel the old release refused has its face, read again by this release's reader (#266).
if [ "$wheel" != none ]; then
	read -r wheel_kit wheel_part _ <<< "$wheel"
	again="$(wp eval-file "$here/tools/upgrade/seed.php" wheel-read "$wheel_kit" "$wheel_part" | tail -n 1)"
	[ "$again" = "wheel-read:781,1250,8281,#e2dcd9" ] || fail "after the update, the pale wheel $from read as ${wheel#* * } is $again, not its face: a refusal an older reader kept was used (#266)"
	echo "   pale wheel: ${wheel#* * } on $from, ${again#wheel-read:} after the update."
fi
# The old release's graphic is read and served by the name it wrote it under, its token's up to 1.9.0 and its stem's from
# 1.10.0, and expires with its file (D-2700, D-3240).
if [ "$graphic" != none ]; then
	read -r graphic_token graphic_name <<< "$graphic"
	again="$(wp eval-file "$here/tools/upgrade/seed.php" graphic-read "$graphic_token" "$graphic_name" | tail -n 1)"
	[ "$again" = "graphic-read:found by its name, no new name, served, expired" ] || fail "after the update, $from's graphic $graphic was not read, served and expired by the name $from wrote: $again"
	echo "   graphic: $graphic, ${again#graphic-read:}."
fi
# The placements 1.10.0 saved and ordered are read as written, and the floor written beside its settings is read (SR-2).
if [ "$art_kept" != none ]; then
	read -r kept_token kept_uuid kept_order kept_at <<< "$art_kept"
	again="$(wp eval-file "$here/tools/upgrade/seed.php" graphic-kept-read "$kept_token" "$kept_uuid" "$kept_order" "$kept_at" | tail -n 1)"
	[ "$again" = "graphic-kept-read:saved kept, ordered kept" ] || fail "after the update, $from's saved and ordered placement $kept_at was not read as written: $again"
	echo "   placed, saved and ordered graphic: $kept_at, ${again#graphic-kept-read:}."
fi
if [ "$floor" != least-dpi:none ]; then
	again="$(wp eval-file "$here/tools/upgrade/seed.php" least-dpi-read | tail -n 1)"
	[ "$again" = "least-dpi-read:150" ] || fail "after the update, the floor $from kept beside its settings is not read: $again"
	echo "   floor beside $from's settings: ${floor#least-dpi:} there, ${again#least-dpi-read:} after the update."
fi
# My builds keeps its address: a shop that never saved the 1.9.0 field is at /my-builds/, its rules in place (#208,
# D-2192).
address="$(wp eval 'echo wc_get_account_endpoint_url( "my-builds" ), " ", isset( WC()->query->get_query_vars()["my-builds"] ) ? WC()->query->get_query_vars()["my-builds"] : "none", " ", (int) preg_grep( "#(^|/)my-builds\\(#", array_keys( (array) get_option( "rewrite_rules" ) ) );' | tail -n 1)"
case "$address" in *"/my-builds/ my-builds "[1-9]*) echo "   My builds: $address" ;; *) fail "after the update, My builds is not at its address: $address" ;; esac
# Every preset is priced, and the old release's saved build is listed.
# Every kit the old release read, this one reads too.
kitsread="$(sed -n 's/.*; kits \([0-9]*\) of [0-9]*,.*/\1/p' <<<"$read")"
[ "$kitsread" = "$kits" ] || fail "after the update, $kitsread kits read where $from read $kits: $read"
presets="$(sed -n 's/.*presets \([0-9]*\) of \([0-9]*\) priced.*/\1 \2/p' <<<"$read")"
[ "${presets% *}" = "${presets#* }" ] || fail "after the update, not every preset was priced: $read"
# Every kit keeps its 3D view as the old release saved it: off for one saved before 1.4.0 (D-476), and as it was for
# one saved since, on where the shop turned it on (D-605). A kit saved before 1.5.0 with it on has both views, the 2D
# picture with View in 3D, as it had, and none opens in 3D, so no live page changes (D-690); one saved on 1.5.0 or
# later keeps the board view it was saved with (D-1037).
case "$read" in *"kits with 3D on $three, both $both, in 3D first $first;"*) ;; *) fail "after the update, $from's kits had the 3D view on $three times, both views $both and 3D first $first, and now: $read" ;; esac
[ "$user" = 0 ] || case "$read" in *"saved builds 1"*) ;; *) fail "after the update, $from's saved build was not listed: $read" ;; esac
# A build saved before 1.0.0 kept no prices; one saved by 1.0.0 or later kept them, and shows the total it kept (D-254).
if [ "$(printf '%s\n' 1.0.0 "$from" | sort -V | sed -n 1p)" = 1.0.0 ]; then
	[ "$user" = 0 ] || case "$read" in *"saved builds 1, 0 reopened with no prices then, 1 with the prices kept"*) ;; *) fail "after the update, $from's saved build did not reopen with the prices it kept: $read" ;; esac
else
	[ "$user" = 0 ] || case "$read" in *"saved builds 1, 1 reopened with no prices then"*) ;; *) fail "after the update, $from's saved build reopened with prices it never kept: $read" ;; esac
fi
# The update leaves no part without its resized copies, and the old release's grip has its own (#129, D-373).
case "$read" in *"parts missing copies 0"*) ;; *) fail "after the update, a part has no resized copies of its layer image: $read" ;; esac
[ "$placed" = 0 ] || case "$read" in *"placed builds 1, out of place 0"*) ;; *) fail "after the update, the build $from's cart placed did not read as one build: $read" ;; esac
[ "$layer" = 0 ] || case "$read" in *"layer copies 0,"*) fail "after the update, $from's grip has no resized copies: $read" ;; esac
failed=0
for group in "${groups[@]}"; do
	in_group="$(wp action-scheduler action list --group="$group" --status=failed --per_page=-1 --format=count | tail -n 1)"
	case "$in_group" in ''|*[!0-9]*) said_nothing "the plugin's failed jobs in $group could not be counted: '$in_group'" ;; esac
	[ "$in_group" = 0 ] && continue
	failed=$((failed + in_group))
	# Which, and why: each failed job's hook and arguments, and the log Action Scheduler kept of it.
	wp_said action-scheduler action list --group="$group" --status=failed --per_page=-1 --fields=id,hook,args >&2
	for one in $(wp action-scheduler action list --group="$group" --status=failed --per_page=-1 --field=id --format=ids | tail -n 1); do
		wp_said action-scheduler action logs "$one" >&2
	done
done
[ "$failed" = 0 ] || fail "after the update, $failed of the plugin's jobs failed"
after="$(counted_errors)"
[ "$after" = "$before" ] || fail "the jobs after the update logged a PHP error naming the plugin or a database error on its tables ($before before, $after after)"
noise
echo "   after: $read; no failed job."
if [ "$clean" = 1 ]; then
	echo "Upgrade: $from updates to $version through the upload screen, and its container fits $version's files."
else
	echo "Upgrade: $from updates to $version through the upload screen, deactivated first (D-208, D-2046)."
fi
