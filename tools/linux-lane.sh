#!/usr/bin/env bash
# A lane on Linux, as CI's runners are (D-1083): a command run in OrbStack's Linux machine, Ubuntu 26.04 on x86-64 as
# the browser jobs' `ubuntu-26.04` runners, in a clean clone of this checkout's commit, on the lane's ports. It is for
# what the Mac's lanes hide: a Linux user and file system under wp-env's mounts, case-sensitive paths, Linux's
# browsers, and a slower machine (x86-64 is emulated on Apple silicon).
#
#   bash tools/linux-lane.sh <1|2|3> <command…>
#   bash tools/linux-lane.sh 3 bash -c 'npm run env:start && npx playwright test --project=chromium-desktop'
#
# - The machine, `cbuild-ci` (CBUILD_LINUX_MACHINE), is made on first use with `orb create` and set up by
#   tools/linux-lane-setup.sh: Docker with Compose, PHP 8.5 and Composer from Ubuntu, Node from nodejs.org at
#   .nvmrc's major, checked against its published sums, as setup-node does. CBUILD_LINUX_ARCH=arm64 makes an ARM one,
#   as the static and js jobs' runners are, under its own name.
# - The clone is ~/cbuild-lanes/lane<n> in the machine, moved to this checkout's HEAD and cleaned of everything but
#   what git ignores, so its packages stay; Composer's and npm's are installed again when a lock file changed. The tree
#   must be clean: the clone can only stand on a commit, as verify.sh's --split's checkout (D-570).
# - build/ is ignored too, so it is built again whenever the clone moves to a new commit: otherwise the browser site
#   serves the script an earlier commit built.
# - It holds the Mac's lane (tools/lane.sh): the machine's ports are forwarded to the Mac's localhost, so its sites
#   and a Mac lane of the same number would meet. CBUILD_PORT and the lane's other ports go into the machine.
#
# Its exit code is the command's. CBUILD_ORB stands in for OrbStack's `orb` in tools/linux-lane-selftest.sh.
set -euo pipefail
cd "$(dirname "$0")/.."
usage() {
	echo "Usage: bash tools/linux-lane.sh <1|2|3> <command…>" >&2
	exit 2
}
[ $# -ge 2 ] || usage
lane="$1"
case "$lane" in 1 | 2 | 3) ;; *) usage ;; esac
shift

arch="${CBUILD_LINUX_ARCH:-amd64}"
case "$arch" in amd64 | arm64) ;; *) echo "linux-lane: CBUILD_LINUX_ARCH is amd64 or arm64, not ${arch}." >&2; exit 2 ;; esac
machine="${CBUILD_LINUX_MACHINE:-cbuild-ci}"
[ "$arch" = amd64 ] || machine="${machine}-${arch}"

# The lane's ports and lock first: run again inside tools/lane.sh, which sets both. Its own machine's sites on the
# lane's ports are this run's, which lane.sh lets through by the machine's name (D-4003).
case " ${CBUILD_LANES_HELD:-} " in
	*" $lane "*) ;;
	*) CBUILD_LINUX_LANE_RUN="$machine" exec bash tools/lane.sh "$lane" bash tools/linux-lane.sh "$lane" "$@" ;;
esac

read -r -a orb <<< "${CBUILD_ORB:-orb}"
if ! command -v "${orb[0]}" > /dev/null 2>&1; then
	echo "linux-lane: OrbStack's orb is not installed. Install OrbStack and open it (open -a OrbStack)." >&2
	exit 1
fi
if [ -n "$(git status --porcelain)" ]; then
	echo "linux-lane: the tree has changes; the Linux clone can only stand on a commit. Commit first." >&2
	exit 1
fi
source_dir="$PWD"
commit="$(git rev-parse HEAD)"

# The machine is set up once, and counts as set up only when its setup ran to its end: a mark in the user's home, made
# after the setup script returns. A first run that died in it, on a mirror or a download, used to leave a machine every
# later run used as it was, to fail on a missing node or browser with nothing saying why (ALL-N-7, D-2865).
# shellcheck disable=SC2016 # expanded by the machine's shell.
mark='$HOME/.cbuild-linux-lane-setup'
machines="$("${orb[@]}" list -q 2> /dev/null || true)"
setup=0
if ! grep -qx "$machine" <<< "$machines"; then
	echo "linux-lane: making ${machine} (Ubuntu 26.04, ${arch}) and setting it up; this takes some minutes once."
	"${orb[@]}" create -a "$arch" ubuntu:26.04 "$machine"
	setup=1
elif ! "${orb[@]}" run -m "$machine" bash -lc "test -f \"$mark\""; then
	echo "linux-lane: ${machine}'s setup never finished; setting it up again."
	setup=1
fi
if [ "$setup" = 1 ]; then
	"${orb[@]}" run -m "$machine" -u root bash -s "$(tr -d '[:space:]' < .nvmrc)" "$(id -un)" < tools/linux-lane-setup.sh
	"${orb[@]}" run -m "$machine" bash -lc "touch \"$mark\""
fi

# The lane's ports, as tools/lane.sh exported them, and the clone, then the command, all in the machine's login shell.
env_vars=(CBUILD_LINUX_LANE=1)
for name in CBUILD_PORT CBUILD_TESTS_PORT CBUILD_MYSQL_PORT CBUILD_TESTS_MYSQL_PORT; do
	if [ -n "${!name:-}" ]; then env_vars+=("${name}=${!name}"); fi
done
printf -v command '%q ' "$@"
printf -v source_q '%q' "$source_dir"
script="set -euo pipefail
dir=\"\$HOME/cbuild-lanes/lane${lane}\"
if [ ! -d \"\$dir/.git\" ]; then mkdir -p \"\$HOME/cbuild-lanes\"; git -c safe.directory='*' clone -q --no-checkout ${source_q} \"\$dir\"; fi
cd \"\$dir\"
git -c safe.directory='*' fetch -q ${source_q} ${commit}
git checkout -q --force --detach ${commit}
git clean -q -fd
source tools/deps-digest.sh
locks=\"\$(deps_digest)\"
if [ \"\$(cat tmp/linux-lane-locks 2> /dev/null || true)\" != \"\$locks\" ]; then
	composer install -q
	npm ci --silent
	mkdir -p tmp && echo \"\$locks\" > tmp/linux-lane-locks
fi
# build/ is ignored, so git clean keeps it: the assets are built again at each new commit, or the browser site
# serves an earlier commit's script (the M23 reproduction of CI run 51006983417 ran a build without D-4056's steady.ts).
if [ \"\$(cat tmp/linux-lane-built 2> /dev/null || true)\" != ${commit} ]; then
	mkdir -p tmp
	npm run build --silent > tmp/linux-lane-build.log 2>&1 || { tail -n 40 tmp/linux-lane-build.log; exit 1; }
	echo ${commit} > tmp/linux-lane-built
fi
echo \"linux-lane ${lane}: ${machine} at ${commit:0:8}, \$(uname -m), sites on :\${CBUILD_PORT}\"
exec ${command}"
"${orb[@]}" run -m "$machine" env "${env_vars[@]}" bash -lc "$script"
