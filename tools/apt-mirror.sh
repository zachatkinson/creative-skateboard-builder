#!/usr/bin/env bash
# Switches every regional Ubuntu mirror in apt's sources to Ubuntu's own, after a failed try of Playwright's system
# packages (.github/actions/playwright/action.yml). The hosted runners point apt at their cloud's regional mirror, and
# when that mirror is slow every try meets it again: D-126 switched Azure's, and run 48241061130's runner was on EC2's
# us-west-2.ec2.archive.ubuntu.com, which it left, so all three tries fetched from it at a crawl (#290, D-2604).
#
# Any <region>.archive.ubuntu.com becomes archive.ubuntu.com and any <region>.ports.ubuntu.com becomes
# ports.ubuntu.com, in every file under apt's folder: the one-line lists, the deb822 .sources files and the mirror list
# a runner's sources name (apt-mirrors.txt). Ubuntu's own archive, its security archive and any other source are left.
#
# First, when no source apt reads names Ubuntu's archive, it writes one (#306, D-2772). Image ubuntu-26.04 20261207 on
# an EC2 runner read only packages.microsoft.com: its apt-mirrors.txt named us-west-2.ec2.archive.ubuntu.com, but no
# enabled source pointed at it, so every try found no fonts-unifont. A source counts when it is a `deb` line or an
# enabled deb822 stanza of type deb whose URI is <any>.archive.ubuntu.com or <any>.ports.ubuntu.com, or a mirror+file:
# list holding one; a remote mirror list (mirror+http) is taken on trust. The security archive alone does not count:
# it has no release pocket. Then `sources.list.d/ubuntu.sources` is written as Ubuntu ships it for the release and arch
# (archive.ubuntu.com and security.ubuntu.com on amd64 and i386, ports.ubuntu.com otherwise), the file it replaces
# kept as ubuntu.sources.orig, which apt ignores. Sources that name Ubuntu's archive are never touched.
#
# CBUILD_APT_DIR, CBUILD_SUDO, CBUILD_OS_RELEASE and CBUILD_APT_ARCH stand in for /etc/apt, sudo, /etc/os-release and
# dpkg's architecture in tools/apt-mirror-selftest.sh.
set -euo pipefail
apt="${CBUILD_APT_DIR:-/etc/apt}"
read -r -a sudo <<< "${CBUILD_SUDO-sudo}"

# A source the failed try could not fetch, named by its log ($1), is set aside (D-3681): apt-get update refuses every
# try while any source fails, as packages.microsoft.com's did on run 49605071222 (403, "is no longer signed"), and
# Playwright's packages come from Ubuntu's archive alone. A file under sources.list.d naming the host becomes
# <file>.set-aside, which apt does not read. Ubuntu's own archive, ports and security hosts are never set aside: a
# regional mirror of theirs is switched below.
tried="${1:-}"
if [ -n "$tried" ] && [ -f "$tried" ]; then
	failed="$(grep -oE 'Failed to fetch https?://[^/ ]+' "$tried" | sed -E 's#.*://##' | sort -u || true)"
	for host in $failed; do
		[[ "$host" =~ (^|\.)(archive|ports|security)\.ubuntu\.com$ ]] && continue
		for file in "$apt"/sources.list.d/*.list "$apt"/sources.list.d/*.sources; do
			[ -f "$file" ] || continue
			if grep -qF "://$host/" "$file"; then
				${sudo[@]+"${sudo[@]}"} mv "$file" "$file.set-aside"
				echo "apt: set aside $file, whose $host the failed try could not fetch."
			fi
		done
	done
fi

# The URIs of the binary sources apt reads: `deb` lines, and deb822 stanzas of type deb that are not `Enabled: no`.
source_uris() {
	local file
	for file in "$apt/sources.list" "$apt"/sources.list.d/*.list; do
		[ -f "$file" ] || continue
		awk '$1 == "deb" { i = 2; if ($2 ~ /^\[/) { while (i <= NF && $i !~ /\]$/) i++; i++ } if (i <= NF) print $i }' "$file"
	done
	for file in "$apt"/sources.list.d/*.sources; do
		[ -f "$file" ] || continue
		awk '
			function flush(i) { if (deb && on) for (i = 1; i <= n; i++) print uri[i]; deb = 0; on = 1; n = 0; field = "" }
			BEGIN { on = 1 }
			/^[ \t]*#/ { next }
			/^[ \t]*$/ { flush(); next }
			/^[ \t]/ { if (field == "uris:") for (i = 1; i <= NF; i++) uri[++n] = $i; next }
			{
				field = tolower($1)
				if (field == "types:") for (i = 2; i <= NF; i++) { if ($i == "deb") deb = 1 }
				if (field == "enabled:") on = (tolower($2) != "no")
				if (field == "uris:") for (i = 2; i <= NF; i++) uri[++n] = $i
			}
			END { flush() }
		' "$file"
	done
}

ubuntu='^https?://([A-Za-z0-9.-]+\.)?(archive|ports)\.ubuntu\.com(/|$)'
names_ubuntu() {
	local uri list mirror _
	while IFS= read -r uri; do
		case "$uri" in
			mirror+file:*)
				list="${uri#mirror+file:}"
				case "$list" in /etc/apt/*) list="$apt/${list#/etc/apt/}" ;; esac
				[ -f "$list" ] || continue
				while read -r mirror _; do
					[[ "$mirror" =~ $ubuntu ]] && return 0
				done < "$list"
				;;
			mirror:* | mirror+*) return 0 ;;
			*) [[ "$uri" =~ $ubuntu ]] && return 0 ;;
		esac
	done < <(source_uris)
	return 1
}

if ! names_ubuntu; then
	os_release="${CBUILD_OS_RELEASE:-/etc/os-release}"
	release="$(awk -F= '$1 == "VERSION_CODENAME" || $1 == "UBUNTU_CODENAME" { gsub(/"/, "", $2); if ($2 != "") { print $2; exit } }' "$os_release" 2> /dev/null || true)"
	if [ -z "$release" ]; then
		echo "apt: no source names Ubuntu's archive, and $os_release names no release to write one for." >&2
		exit 1
	fi
	arch="${CBUILD_APT_ARCH:-$(dpkg --print-architecture)}"
	keyring=/usr/share/keyrings/ubuntu-archive-keyring.gpg
	components='main universe restricted multiverse'
	case "$arch" in
		amd64 | i386)
			archive=http://archive.ubuntu.com/ubuntu/
			stanzas="Types: deb
URIs: $archive
Suites: $release $release-updates $release-backports
Components: $components
Signed-By: $keyring

Types: deb
URIs: http://security.ubuntu.com/ubuntu/
Suites: $release-security
Components: $components
Signed-By: $keyring"
			;;
		*)
			archive=http://ports.ubuntu.com/ubuntu-ports/
			stanzas="Types: deb
URIs: $archive
Suites: $release $release-updates $release-backports $release-security
Components: $components
Signed-By: $keyring"
			;;
	esac
	target="$apt/sources.list.d/ubuntu.sources"
	read_files="$({ find "$apt" -maxdepth 2 \( -name sources.list -o -name '*.list' -o -name '*.sources' \) 2> /dev/null || true; } | sort | tr '\n' ' ')"
	${sudo[@]+"${sudo[@]}"} mkdir -p "$apt/sources.list.d"
	if [ -e "$target" ]; then
		${sudo[@]+"${sudo[@]}"} cp "$target" "$target.orig"
	fi
	printf '%s\n' "$stanzas" | ${sudo[@]+"${sudo[@]}"} tee "$target" > /dev/null
	echo "apt: no source names Ubuntu's archive (read: ${read_files:-none}); wrote $target for $release $arch from $archive"
fi

regional='[A-Za-z0-9.-]*[A-Za-z0-9-]\.(archive|ports)\.ubuntu\.com'
mirrors="$(grep -rhoE "$regional" "$apt" 2> /dev/null | sort -u || true)"
if [ -z "$mirrors" ]; then
	echo "apt: no regional mirror to switch."
	exit 0
fi
grep -rlE "$regional" "$apt" | while IFS= read -r file; do
	${sudo[@]+"${sudo[@]}"} sed -i.bak -E 's#[A-Za-z0-9.-]*[A-Za-z0-9-]\.(archive|ports)\.ubuntu\.com#\1.ubuntu.com#g' "$file"
	${sudo[@]+"${sudo[@]}"} rm -f "$file.bak"
done
echo "apt: switched to Ubuntu's own mirrors from $(echo "$mirrors" | tr '\n' ' ')"
