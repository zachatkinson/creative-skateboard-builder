#!/usr/bin/env bash
# The cases of tools/upgrade-releases.sh (D-414, D-549, D-2046): the releases on creative-releases, this build's version,
# the mode, and the script's values each given in place of its own (CBUILD_SUPPORT_FLOOR, CBUILD_SUPPORTED_FROM and
# CBUILD_SCHEMAS), then the releases `npm run upgrade:all` must update from, in order. Last, the script's own list of
# schema versions is held to each release's tag. Part of composer gates.
set -euo pipefail
cd "$(dirname "$0")"
status=0
count=0
published='0.1.0 0.2.0 0.3.0 0.3.1 0.4.0 0.6.0 0.7.0 0.8.0 0.9.0 1.0.0 1.1.0 1.2.0'
check() { # what, version, mode, the releases, the answer
	local got
	# shellcheck disable=SC2086 # The mode is one word or none.
	got="$(printf '%s\n' $4 | bash upgrade-releases.sh "$2" $3 2>/dev/null | tr '\n' ' ' | sed 's/ $//' || true)"
	count=$((count + 1))
	if [ "$got" != "$5" ]; then
		echo "upgrade-releases, $1: got '${got}', want '$5'"; status=1
	fi
}
refuse() { # what, version, mode, the releases
	# shellcheck disable=SC2086 # The mode is one word or none.
	if printf '%s\n' $4 | bash upgrade-releases.sh "$2" $3 >/dev/null 2>&1; then
		echo "upgrade-releases accepted $1."; status=1
	fi
	count=$((count + 1))
}

# The routine run, every CI run: with no support floor, the previous release alone (D-549).
export CBUILD_SUPPORT_FLOOR=''
check 'no floor: the previous release alone' 1.3.0 '' "$published" '1.2.0'
check 'no floor: the previous release, in version order' 1.3.0 '' '1.2.0 0.10.0 1.10.0 1.0.0' '1.2.0'
check 'no floor: not this one, nor a later one' 1.1.0 '' "$published" '1.0.0'
# With a floor: every release of this major from the floor, and the last of each major before.
later="$published 1.3.0 1.4.0 1.5.0 1.5.1 1.6.0 2.0.0 2.1.0"
CBUILD_SUPPORT_FLOOR=1.5.0 check 'floor 1.5.0 at 1.7.0: 1.5.0 on' 1.7.0 '' "$later" '1.5.0 1.5.1 1.6.0'
CBUILD_SUPPORT_FLOOR=1.5.0 check 'floor 1.5.0 at 2.1.0: the last 1.x and 2.0.0' 2.1.0 '' "$later" '1.6.0 2.0.0'
CBUILD_SUPPORT_FLOOR=1.5.0 check 'floor 1.5.0 at 1.5.1: 1.5.0 alone' 1.5.1 '' "$later" '1.5.0'
CBUILD_SUPPORT_FLOOR=2.0.0 check 'a floor in this major leaves the last major out' 2.1.0 '' "$later" '2.0.0'

# The release run (D-2046), before every release tag: a set chosen by risk, as WordPress core's update tests choose
# theirs. These releases' schema versions change at 1.2.0, 1.5.1 and 2.0.0.
export CBUILD_SUPPORTED_FROM=1.0.0
export CBUILD_SCHEMAS='1.0.0:7 1.1.0:7 1.2.0:8 1.3.0:8 1.4.0:8 1.5.0:8 1.5.1:9 1.6.0:9 2.0.0:10 2.0.1:10 2.1.0:10'
check 'release: (a) the two most recent, (d) the oldest supported' 1.4.0 --release "$later" '1.0.0 1.2.0 1.3.0'
check 'release: (a) one release alone' 1.1.0 --release '1.0.0' '1.0.0'
check 'release: (b) each release whose schema changed from the one before' 1.6.0 --release "$later" '1.0.0 1.2.0 1.5.0 1.5.1'
check 'release: (c) the last release of each earlier major' 2.1.0 --release "$later 2.0.1" '1.0.0 1.2.0 1.5.1 1.6.0 2.0.0 2.0.1'
check 'release: (d) the oldest supported, always' 1.3.0 --release "$published" '1.0.0 1.1.0 1.2.0'
check 'release: nothing below the oldest supported' 1.3.0 --release "$published 0.10.0" '1.0.0 1.1.0 1.2.0'
check 'release: each once, in version order' 1.3.0 --release '1.2.0 1.1.0 1.0.0 1.2.0' '1.0.0 1.1.0 1.2.0'
check 'release: no release at or above this build' 1.5.0 --release "$later" '1.0.0 1.2.0 1.3.0 1.4.0'
CBUILD_SUPPORTED_FROM=1.2.0 check 'release: (d) the oldest supported moves with it' 1.6.0 --release "$later" '1.2.0 1.5.0 1.5.1'
CBUILD_SUPPORTED_FROM=1.3.0 CBUILD_SUPPORT_FLOOR=1.5.0 check 'release: a floor later than the oldest supported starts it' 1.6.0 --release "$later" '1.5.0 1.5.1'
check '--every: the release run, by its old name' 1.6.0 --every "$later" '1.0.0 1.2.0 1.5.0 1.5.1'
# shellcheck disable=SC2086 # One release a line.
said="$(printf '%s\n' $later | bash upgrade-releases.sh 1.6.0 --every 2>&1 >/dev/null || true)"
count=$((count + 1))
case "$said" in *'--every is deprecated'*'--release'*) ;; *) echo "upgrade-releases, --every says nothing of --release: '$said'"; status=1 ;; esac

# The release updated live, in one request with both releases' code: the previous one, or this one once it is
# published (D-1037). An update from any older release is made deactivated (D-2046, Zach 5 Dec).
check 'live: the previous release' 1.3.0 '' "$published" '1.2.0'
live() { # what, version, the releases, the answer
	local got
	# shellcheck disable=SC2086 # One release a line.
	got="$(printf '%s\n' $3 | bash upgrade-releases.sh --live "$2" 2>/dev/null || true)"
	count=$((count + 1))
	if [ "$got" != "$4" ]; then echo "upgrade-releases --live, $1: got '${got}', want '$4'"; status=1; fi
}
live 'the newest release below this build' 1.8.0 "$later" '1.6.0'
live 'below this build, by version' 1.6.0 '1.5.1 1.10.0 1.2.0 1.5.0' '1.5.1'
live 'this build itself, once it is published' 1.5.0 "$later" '1.5.0'
live 'none below this build' 0.0.9 "$published" ''

refuse 'no release below this one' 0.1.0 '' "$published"
refuse 'no release from the oldest supported below this one' 1.0.0 --release "$published"
CBUILD_SUPPORT_FLOOR=1.5.0 refuse 'a floor with no release from it below this one' 1.5.0 '' "$published 1.5.0"
CBUILD_SUPPORT_FLOOR=v1.5 refuse 'a floor that is no version' 1.7.0 '' "$published"
CBUILD_SUPPORTED_FROM=v1.0 refuse 'an oldest supported that is no version' 1.7.0 --release "$published"
CBUILD_SUPPORTED_FROM='' refuse 'no oldest supported' 1.7.0 --release "$published"
CBUILD_SCHEMAS='1.0.0:7 1.2.0:8' refuse 'a release in the window with no schema version listed' 1.3.0 --release "$published"
CBUILD_SCHEMAS='1.0.0:7 1.1.0:seven 1.2.0:8' refuse 'a schema version that is no number' 1.3.0 --release "$published"
refuse 'an unknown option' 1.3.0 --sample "$published"
refuse 'a version that is no version' v1.3.0 '' "$published"

# The script's own list against each release's own code, where its tag is here: the schema version
# (`MigrationRegistry::VERSION`) at the tag, and every tag from the oldest supported to below this build listed.
unset CBUILD_SUPPORT_FLOOR CBUILD_SUPPORTED_FROM CBUILD_SCHEMAS
listed="$(bash upgrade-releases.sh --schemas)" || { echo "upgrade-releases.sh --schemas failed."; status=1; listed=""; }
oldest="$(bash upgrade-releases.sh --supported-from)" || { echo "upgrade-releases.sh --supported-from failed."; status=1; oldest=0.0.0; }
# shellcheck source=tools/plugin-version.sh
build="$(. ./plugin-version.sh && plugin_header_version ../creative-skateboard-builder.php)"
schema_at() { git show "v$1:src/Install/Migrations/MigrationRegistry.php" 2>/dev/null | grep -E 'const (int )?VERSION' | sed -n 1p | sed -E "s/.*= *'?([0-9]+)'?;.*/\1/" || true; }
at_or_above() { [ "$(printf '%s\n%s\n' "$1" "$2" | sort -V | sed -n 1p)" = "$2" ]; }
for pair in $listed; do
	tag="${pair%%:*}"
	at="$(schema_at "$tag")"
	count=$((count + 1))
	if [ -n "$at" ] && [ "$at" != "${pair#*:}" ]; then
		echo "upgrade-releases lists $tag's schema version as ${pair#*:}, and its tag has $at."; status=1
	fi
done
for tag in $(git tag -l 'v*' | sed 's/^v//' | grep -E '^[0-9]+\.[0-9]+\.[0-9]+$' || true); do
	at_or_above "$tag" "$oldest" || continue
	{ [ "$tag" != "$build" ] && ! at_or_above "$tag" "$build"; } || continue
	count=$((count + 1))
	case " $listed " in *" $tag:"*) ;; *) echo "upgrade-releases lists no schema version for $tag, below $build: add it to schemas."; status=1 ;; esac
done
# The readme's upgrade notice for this build names the release below which an update is made deactivated: the newest
# tag below this build, the release updated live (D-2046).
newest=''
for tag in $(git tag -l 'v*' | sed 's/^v//' | grep -E '^[0-9]+\.[0-9]+\.[0-9]+$' || true); do
	{ [ "$tag" != "$build" ] && ! at_or_above "$tag" "$build"; } || continue
	{ [ -z "$newest" ] || at_or_above "$tag" "$newest"; } && newest="$tag"
done
if [ -n "$newest" ]; then
	notice="$(awk -v head="= $build =" 'f && /^= / { exit } f { print } $0 == head && seen { f = 1 } /^== Upgrade Notice ==/ { seen = 1 }' ../readme.txt)"
	count=$((count + 1))
	case "$notice" in
		*"From a release before $newest, deactivate the plugin before updating, then activate it again."*) ;;
		*) echo "readme.txt's $build upgrade notice does not say: From a release before $newest, deactivate the plugin before updating, then activate it again."; status=1 ;;
	esac
fi
# ALL-N-11 (D-2866): one list of the published releases, read in one place. The repository holds every plugin's
# releases, and a list cut at 100 lost this plugin's older ones in upgrade.sh while upgrade-all.sh asked for 1000. A
# stand-in for gh holds 130 releases of another plugin, newer than this one's three.
stand_in="$(mktemp -d)"
cat > "$stand_in/gh" << 'STUB'
#!/usr/bin/env bash
echo "$*" >> "$(dirname "$0")/gh.log"
limit=30
while [ $# -gt 0 ]; do
	case "$1" in --limit) limit="$2"; shift ;; esac
	shift
done
{
	for n in $(seq 1 130); do echo "creative-search-9.$n.0"; done
	printf 'creative-skateboard-builder-%s\n' 1.2.0 1.1.0 1.0.0
} | sed -n "1,${limit}p"
STUB
chmod +x "$stand_in/gh"
count=$((count + 1))
got="$(CBUILD_GH="$stand_in/gh" bash upgrade-releases.sh --published 2> /dev/null | tr '\n' ' ' || true)"
if [ "$got" != '1.2.0 1.1.0 1.0.0 ' ]; then
	echo "upgrade-releases, --published past 100 releases of other plugins: got '${got}', want '1.2.0 1.1.0 1.0.0 ' (ALL-N-11)"; status=1
fi
count=$((count + 1))
asked="$(grep -l 'gh release list' upgrade.sh upgrade-all.sh | tr '\n' ' ' || true)"
if [ -n "$asked" ]; then
	echo "The published releases are listed outside upgrade-releases.sh --published, in: ${asked}(ALL-N-11)"; status=1
fi
# G-7 (the 1.11.0 audit, D-3603): upgrade.sh worked out the release below this build again, by a sort of its own, beside
# the --live it asks later for the same answer. The release below is --live's alone: upgrade.sh sorts no list of
# published releases, and asks --live for both.
count=$((count + 1))
sorted="$(grep -nE '[$]published.*sort|grep -B1' upgrade.sh || true)"
lived="$(grep -c 'upgrade-releases.sh --live' upgrade.sh || true)"
if [ -n "$sorted" ] || [ "$lived" -lt 2 ]; then
	echo "upgrade.sh works out the release below outside upgrade-releases.sh --live (asked ${lived} times): ${sorted} (G-7)"; status=1
fi
rm -rf "$stand_in"
if [ "$status" -eq 0 ]; then echo "Upgrade releases self-test: ${count} cases."; fi
exit "$status"
