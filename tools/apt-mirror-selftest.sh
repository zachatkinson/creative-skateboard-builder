#!/usr/bin/env bash
# tools/apt-mirror.sh (#290, D-2604): after a failed try of Playwright's system packages, every regional Ubuntu mirror
# in apt's sources is switched to Ubuntu's own, whichever cloud's it is, in a copy of apt's folder (CBUILD_APT_DIR):
# - Azure's, as before (D-126), and EC2's regional ones (us-west-2.ec2.archive.ubuntu.com), in the old one-line list,
#   in deb822 .sources files and in the mirror list GitHub's runners point at (apt-mirrors.txt);
# - the ARM ports' regional mirrors, to ports.ubuntu.com;
# - Ubuntu's own archive, its security archive and a PPA are left as they are;
# - the Playwright action runs it after a failed try.
# When no source apt reads names Ubuntu's archive (#306, D-2772), it writes a deb822 ubuntu.sources for the release
# and arch, in each layout: the file missing, empty, all stanzas off, a mirror+file: list missing or empty, only the
# security archive; and it leaves a working one-line list or mirror+file: layout as it is.
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
apt="$work/apt"
mkdir -p "$apt/sources.list.d"
cat > "$apt/sources.list" << 'LIST'
deb http://azure.archive.ubuntu.com/ubuntu/ noble main restricted
deb http://security.ubuntu.com/ubuntu noble-security main
LIST
cat > "$apt/sources.list.d/ubuntu.sources" << 'LIST'
Types: deb
URIs: http://us-west-2.ec2.archive.ubuntu.com/ubuntu/
Suites: noble noble-updates
Components: main universe

Types: deb
URIs: http://azure.ports.ubuntu.com/ubuntu-ports/
Suites: noble
Components: main
LIST
cat > "$apt/apt-mirrors.txt" << 'LIST'
http://eu-central-1.ec2.archive.ubuntu.com/ubuntu/	priority:1
https://archive.ubuntu.com/ubuntu/	priority:2
https://security.ubuntu.com/ubuntu/	priority:3
LIST
echo "deb https://ppa.launchpadcontent.net/ondrej/php/ubuntu noble main" > "$apt/sources.list.d/php.list"
cp -R "$apt" "$work/before"
printf 'NAME="Ubuntu"\nVERSION_CODENAME=resolute\nUBUNTU_CODENAME=resolute\n' > "$work/os-release"
export CBUILD_OS_RELEASE="$work/os-release" CBUILD_APT_ARCH=amd64

set +e
CBUILD_APT_DIR="$apt" CBUILD_SUDO='' bash tools/apt-mirror.sh > "$work/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "the switch ends well" '[ "$code" = 0 ]'
check "Azure's mirror is switched to Ubuntu's own" 'grep -q "^deb http://archive.ubuntu.com/ubuntu/ noble main restricted$" "$apt/sources.list"'
check "an EC2 regional mirror in a .sources file is switched (#290)" 'grep -q "^URIs: http://archive.ubuntu.com/ubuntu/$" "$apt/sources.list.d/ubuntu.sources"'
check "and one in the runner's mirror list (#290)" 'grep -q "^http://archive.ubuntu.com/ubuntu/	priority:1$" "$apt/apt-mirrors.txt"'
check "a regional ports mirror goes to ports.ubuntu.com" 'grep -q "^URIs: http://ports.ubuntu.com/ubuntu-ports/$" "$apt/sources.list.d/ubuntu.sources"'
check "no regional mirror is left" '! grep -rqE "[A-Za-z0-9-]\.(archive|ports)\.ubuntu\.com" "$apt"'
check "Ubuntu's own archive and its security archive stay" 'grep -q "^https://archive.ubuntu.com/ubuntu/	priority:2$" "$apt/apt-mirrors.txt" && grep -q "^https://security.ubuntu.com/ubuntu/	priority:3$" "$apt/apt-mirrors.txt" && grep -q "^deb http://security.ubuntu.com/ubuntu noble-security main$" "$apt/sources.list"'
check "a PPA is left alone" 'cmp -s "$apt/sources.list.d/php.list" "$work/before/sources.list.d/php.list"'
check "it names what it switched" 'grep -q "us-west-2.ec2.archive.ubuntu.com" "$work/out"'
check "a working one-line list is not rewritten (#306)" '[ ! -e "$apt/sources.list.d/ubuntu.sources.orig" ] && ! grep -q "Signed-By" "$apt/sources.list.d/ubuntu.sources" && ! grep -q "no source names" "$work/out"'

# #306: the runner's layouts. Each is a fresh copy of apt's folder with Microsoft's repository, as the runners have.
layout() {
	dir="$work/$1/apt"
	mkdir -p "$dir/sources.list.d"
	printf 'Types: deb\nURIs: https://packages.microsoft.com/ubuntu/26.04/prod/\nSuites: resolute\nComponents: main\n' > "$dir/sources.list.d/microsoft-prod.sources"
	printf 'http://us-west-2.ec2.archive.ubuntu.com/ubuntu/\tpriority:1\nhttps://archive.ubuntu.com/ubuntu/\tpriority:2\nhttps://security.ubuntu.com/ubuntu/\tpriority:3\n' > "$dir/apt-mirrors.txt"
}
run() {
	set +e
	CBUILD_APT_DIR="$work/$1/apt" CBUILD_SUDO='' bash tools/apt-mirror.sh > "$work/$1/out" 2>&1
	echo $? > "$work/$1/code"
	set -e
}
mirror_file='Types: deb
URIs: mirror+file:/etc/apt/apt-mirrors.txt
Suites: resolute resolute-updates resolute-backports resolute-security
Components: main universe restricted multiverse
Signed-By: /usr/share/keyrings/ubuntu-archive-keyring.gpg'
# restored <case>: ubuntu.sources is the amd64 layout, in full, and the run ends well.
restored() {
	cat > "$work/$1/want" << 'WANT'
Types: deb
URIs: http://archive.ubuntu.com/ubuntu/
Suites: resolute resolute-updates resolute-backports
Components: main universe restricted multiverse
Signed-By: /usr/share/keyrings/ubuntu-archive-keyring.gpg

Types: deb
URIs: http://security.ubuntu.com/ubuntu/
Suites: resolute-security
Components: main universe restricted multiverse
Signed-By: /usr/share/keyrings/ubuntu-archive-keyring.gpg
WANT
	[ "$(cat "$work/$1/code")" = 0 ] && cmp -s "$work/$1/want" "$work/$1/apt/sources.list.d/ubuntu.sources" && grep -q "no source names Ubuntu's archive" "$work/$1/out"
}

layout missing
run missing
check "with no ubuntu.sources, as image 20261207 on EC2, it writes one for the release (#306)" 'restored missing'
check "and leaves Microsoft's repository as it was (#306)" 'grep -q "^URIs: https://packages.microsoft.com/ubuntu/26.04/prod/$" "$work/missing/apt/sources.list.d/microsoft-prod.sources"'
run missing
check "a second run finds Ubuntu's archive and writes nothing (#306)" '[ "$(cat "$work/missing/code")" = 0 ] && ! grep -q "no source names" "$work/missing/out" && cmp -s "$work/missing/want" "$work/missing/apt/sources.list.d/ubuntu.sources"'

layout empty
: > "$work/empty/apt/sources.list.d/ubuntu.sources"
run empty
check "an empty ubuntu.sources is written (#306)" 'restored empty'

layout disabled
printf '%s\nEnabled: no\n' "$mirror_file" > "$work/disabled/apt/sources.list.d/ubuntu.sources"
run disabled
check "an ubuntu.sources with every stanza off is written, the old kept aside where apt ignores it (#306)" 'restored disabled && grep -q "^Enabled: no$" "$work/disabled/apt/sources.list.d/ubuntu.sources.orig"'

layout nolist
printf '%s\n' "$mirror_file" > "$work/nolist/apt/sources.list.d/ubuntu.sources"
rm "$work/nolist/apt/apt-mirrors.txt"
run nolist
check "a mirror+file: source whose list is missing is written (#306)" 'restored nolist'

layout emptylist
printf '%s\n' "$mirror_file" > "$work/emptylist/apt/sources.list.d/ubuntu.sources"
: > "$work/emptylist/apt/apt-mirrors.txt"
run emptylist
check "and one whose list is empty (#306)" 'restored emptylist'

layout security
echo "deb http://security.ubuntu.com/ubuntu resolute-security main" > "$work/security/apt/sources.list"
run security
check "the security archive alone is not Ubuntu's archive, and is written (#306)" 'restored security'

layout working
printf '%s\n' "$mirror_file" > "$work/working/apt/sources.list.d/ubuntu.sources"
cp -R "$work/working/apt" "$work/working/before"
run working
check "a working mirror+file: layout, as the image's, is left as it is but for the regional switch (#306)" '[ "$(cat "$work/working/code")" = 0 ] && cmp -s "$work/working/before/sources.list.d/ubuntu.sources" "$work/working/apt/sources.list.d/ubuntu.sources" && [ ! -e "$work/working/apt/sources.list.d/ubuntu.sources.orig" ] && ! grep -q "no source names" "$work/working/out"'

layout arm
CBUILD_APT_ARCH=arm64 run arm
check "on arm64 it writes Ubuntu's ports archive (#306)" '[ "$(cat "$work/arm/code")" = 0 ] && grep -q "^URIs: http://ports.ubuntu.com/ubuntu-ports/$" "$work/arm/apt/sources.list.d/ubuntu.sources" && grep -q "^Suites: resolute resolute-updates resolute-backports resolute-security$" "$work/arm/apt/sources.list.d/ubuntu.sources" && ! grep -q "archive.ubuntu.com" "$work/arm/apt/sources.list.d/ubuntu.sources"'

layout norelease
printf 'NAME="Ubuntu"\n' > "$work/norelease/os-release"
CBUILD_OS_RELEASE="$work/norelease/os-release" run norelease
check "with no release named it fails, saying so, and writes nothing (#306)" '[ "$(cat "$work/norelease/code")" != 0 ] && grep -q "no release" "$work/norelease/out" && [ ! -e "$work/norelease/apt/sources.list.d/ubuntu.sources" ]'

set +e
CBUILD_APT_DIR="$apt" CBUILD_SUDO='' bash tools/apt-mirror.sh > "$work/again" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
again=$?
set -e
check "a second run finds nothing to switch, and ends well" '[ "$again" = 0 ] && grep -q "no regional mirror" "$work/again"'
check "the Playwright action runs it after a failed try" 'grep -q "bash tools/apt-mirror.sh" .github/actions/playwright/action.yml && ! grep -q "azure\\\\.archive" .github/actions/playwright/action.yml'

# A failed try's log names a source whose fetch failed (D-3681): run 49605071222's runners read
# packages.microsoft.com, which answered 403 and "is no longer signed", and apt-get update refuses every try while any
# source fails. The tool sets aside a source naming that host, keeps the rest, and never sets aside Ubuntu's own.
sa="$work/setaside"
mkdir -p "$sa/apt/sources.list.d"
echo "deb [arch=amd64,arm64] https://packages.microsoft.com/ubuntu/26.04/prod resolute main" > "$sa/apt/sources.list.d/microsoft-prod.list"
echo "deb https://ppa.launchpadcontent.net/ondrej/php/ubuntu resolute main" > "$sa/apt/sources.list.d/php.list"
printf 'Types: deb\nURIs: http://archive.ubuntu.com/ubuntu/\nSuites: resolute\nComponents: main\n' > "$sa/apt/sources.list.d/ubuntu.sources"
cat > "$sa/try.log" << 'LOG'
Err:6 https://packages.microsoft.com/ubuntu/26.04/prod resolute InRelease
  403  Forbidden [IP: 13.107.246.70 443]
E: Failed to fetch https://packages.microsoft.com/ubuntu/26.04/prod/dists/resolute/InRelease  403  Forbidden [IP: 13.107.246.70 443]
E: The repository 'https://packages.microsoft.com/ubuntu/26.04/prod resolute InRelease' is no longer signed.
E: Failed to fetch http://archive.ubuntu.com/ubuntu/dists/resolute/InRelease  Connection timed out
LOG
set +e
CBUILD_APT_DIR="$sa/apt" CBUILD_SUDO='' bash tools/apt-mirror.sh "$sa/try.log" > "$sa/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
sa_code=$?
set -e
check "a source whose fetch failed is set aside, and says so (D-3681)" '[ "$sa_code" = 0 ] && [ ! -e "$sa/apt/sources.list.d/microsoft-prod.list" ] && [ -f "$sa/apt/sources.list.d/microsoft-prod.list.set-aside" ] && grep -q "packages.microsoft.com" "$sa/out"'
check "a source no failure names stays (D-3681)" '[ -f "$sa/apt/sources.list.d/php.list" ]'
check "Ubuntu's own archive is never set aside, even when its fetch failed (D-3681)" '[ -f "$sa/apt/sources.list.d/ubuntu.sources" ]'
check "the Playwright action hands it the failed try's log (D-3681)" 'grep -q "bash tools/apt-mirror.sh \"\$tried\"" .github/actions/playwright/action.yml'
# A try is held to its limit only where nothing waits on what npx's apt-get keeps open: through tee, a stalled try ran
# 37 minutes under its three (CI run 50996662641).
check "the Playwright action's try writes its log to a file, not through a pipe its apt-get can hold open" '! grep -q "\${install\[@\]}\" 2>&1 |" .github/actions/playwright/action.yml && grep -q "\${install\[@\]}\" > \"\$tried\" 2>&1" .github/actions/playwright/action.yml'
# shellcheck disable=SC2034 # read by check's eval.
tee_s=$( { s=$(date +%s); timeout 1 bash -c 'sleep 4 & echo x' 2>&1 | tee /dev/null > /dev/null; echo $(( $(date +%s) - s )); } )
# shellcheck disable=SC2034 # read by check's eval.
file_s=$( { s=$(date +%s); timeout 1 bash -c 'sleep 4 & echo x' > /dev/null 2>&1; echo $(( $(date +%s) - s )); } )
check "and a pipe outlives the timeout where a file does not, which is why" '[ "$tee_s" -ge 3 ] && [ "$file_s" -le 1 ]'

[ "$fail" -eq 0 ] && echo "apt-mirror.sh: every case holds." || exit 1
