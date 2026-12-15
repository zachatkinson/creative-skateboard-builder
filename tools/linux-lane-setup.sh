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
user="${2:?the user who runs the lane}"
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
# Python's tarfile, not GNU tar: on an amd64 machine under Rosetta, tar 1.35 can open no file it extracts ("Cannot open:
# Function not implemented"), where Python's extraction works (D-1093). The archive's top folder is dropped and its
# Markdown and LICENSE left out, as tar's --strip-components=1 and --exclude did.
python3 - "$work/${tarball}" /usr/local <<'PY'
import sys, tarfile
source, target = sys.argv[1], sys.argv[2]
with tarfile.open(source) as archive:
    members = []
    for member in archive.getmembers():
        parts = member.name.split('/', 1)
        if len(parts) < 2 or not parts[1] or parts[1].endswith('.md') or parts[1].split('/')[-1] == 'LICENSE':
            continue
        member.name = parts[1]
        members.append(member)
    archive.extractall(target, members=members, filter='data')
PY
echo "linux-lane-setup: $(php -r 'echo PHP_VERSION;'), Composer $({ composer --version 2> /dev/null || true; } | awk '{ print $3 }'), Node $(node --version), $(docker --version)"
