#!/usr/bin/env bash
# tools/apt-mirror.sh (#290, D-2604): after a failed try of Playwright's system packages, every regional Ubuntu mirror
# in apt's sources is switched to Ubuntu's own, whichever cloud's it is, in a copy of apt's folder (CBUILD_APT_DIR):
# - Azure's, as before (D-126), and EC2's regional ones (us-west-2.ec2.archive.ubuntu.com), in the old one-line list,
#   in deb822 .sources files and in the mirror list GitHub's runners point at (apt-mirrors.txt);
# - the ARM ports' regional mirrors, to ports.ubuntu.com;
# - Ubuntu's own archive, its security archive and a PPA are left as they are;
# - the Playwright action runs it after a failed try.
set -euo pipefail
cd "$(dirname "$0")/.."
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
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
set +e
CBUILD_APT_DIR="$apt" CBUILD_SUDO='' bash tools/apt-mirror.sh > "$work/again" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
again=$?
set -e
check "a second run finds nothing to switch, and ends well" '[ "$again" = 0 ] && grep -q "no regional mirror" "$work/again"'
check "the Playwright action runs it after a failed try" 'grep -q "bash tools/apt-mirror.sh" .github/actions/playwright/action.yml && ! grep -q "azure\\\\.archive" .github/actions/playwright/action.yml'

[ "$fail" -eq 0 ] && echo "apt-mirror.sh: every case holds." || exit 1
