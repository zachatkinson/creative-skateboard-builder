#!/usr/bin/env bash
# Switches every regional Ubuntu mirror in apt's sources to Ubuntu's own, after a failed try of Playwright's system
# packages (.github/actions/playwright/action.yml). The hosted runners point apt at their cloud's regional mirror, and
# when that mirror is slow every try meets it again: D-126 switched Azure's, and run 48241061130's runner was on EC2's
# us-west-2.ec2.archive.ubuntu.com, which it left, so all three tries fetched from it at a crawl (#290, D-2604).
#
# Any <region>.archive.ubuntu.com becomes archive.ubuntu.com and any <region>.ports.ubuntu.com becomes
# ports.ubuntu.com, in every file under apt's folder: the one-line lists, the deb822 .sources files and the mirror list
# a runner's sources name (apt-mirrors.txt). Ubuntu's own archive, its security archive and any other source are left.
# CBUILD_APT_DIR and CBUILD_SUDO stand in for /etc/apt and sudo in tools/apt-mirror-selftest.sh.
set -euo pipefail
apt="${CBUILD_APT_DIR:-/etc/apt}"
read -r -a sudo <<< "${CBUILD_SUDO-sudo}"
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
