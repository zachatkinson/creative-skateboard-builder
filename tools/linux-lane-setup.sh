#!/usr/bin/env bash
# Sets up OrbStack's Linux machine for tools/linux-lane.sh (D-1083), as root, once, when the machine is made:
#
#   orb run -m cbuild-ci -u root bash -s <node-major> <user> < tools/linux-lane-setup.sh
#
# What CI's runner brings, from where CI gets it: Docker with Compose, git, PHP 8.5 and Composer from Ubuntu 26.04's
# own packages (setup-php's are the same versions), and Node at .nvmrc's major from nodejs.org, its tarball checked
# against the release's SHASUMS256.txt, as setup-node does. The machine's user, OrbStack's namesake of the Mac's, joins the docker group. Playwright's
# browsers and their system packages are the lane's to install, as CI's jobs do (`npx playwright install --with-deps`).
set -euo pipefail
major="${1:?the Node major version, from .nvmrc}"
user="${2:?the machine's user, who runs the lane}"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -y -q ca-certificates curl git unzip xz-utils docker.io docker-compose-v2 \
	php8.5-cli php8.5-curl php8.5-intl php8.5-mbstring php8.5-xml php8.5-zip composer
systemctl enable --now docker
usermod -aG docker "$user"

case "$(uname -m)" in
	x86_64) platform=linux-x64 ;;
	aarch64) platform=linux-arm64 ;;
	*) echo "linux-lane-setup: no Node build for $(uname -m)." >&2; exit 1 ;;
esac
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
base="https://nodejs.org/dist/latest-v${major}.x"
curl -fsSL "${base}/SHASUMS256.txt" -o "$work/SHASUMS256.txt"
tarball="$(awk -v p="-${platform}.tar.xz" 'index($2, p) && $2 ~ /^node-v/ { print $2 }' "$work/SHASUMS256.txt")"
[ -n "$tarball" ] || { echo "linux-lane-setup: no ${platform} tarball for Node ${major}." >&2; exit 1; }
curl -fsSL "${base}/${tarball}" -o "$work/${tarball}"
( cd "$work" && grep " ${tarball}\$" SHASUMS256.txt | sha256sum -c - )
tar -xJf "$work/${tarball}" -C /usr/local --strip-components=1 --exclude='*.md' --exclude=LICENSE
echo "linux-lane-setup: $(php -r 'echo PHP_VERSION;'), Composer $(composer --version 2> /dev/null | awk '{ print $3 }'), Node $(node --version), $(docker --version)"
