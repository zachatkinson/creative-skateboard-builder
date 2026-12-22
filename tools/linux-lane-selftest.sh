#!/usr/bin/env bash
# tools/linux-lane.sh, held to what it promises (D-1083), in a throwaway repository, with a stand-in for OrbStack's orb
# that runs each command on this Mac with the machine's home in a folder, and stand-ins for Composer and npm:
# - it refuses with no orb, and a tree with changes, before it makes anything;
# - the first run makes the machine, Ubuntu 26.04 on amd64, and sets it up once with .nvmrc's major and the setup
#   script; a later run does not, unless the setup never finished (ALL-N-7, D-2865);
# - the command runs in a clone at this checkout's commit, cleaned of what an earlier run left, on the lane's ports and
#   inside the lane's lock; the packages are installed again only when a lock file changed;
# - the command's exit code is the run's, and CBUILD_LINUX_ARCH=arm64 makes a machine of its own.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
# Run from inside a lane (as /verify runs the gates, D-567), the lane's own ports and held locks would be read as the
# cases' (D-1095).
unset CBUILD_PORT CBUILD_TESTS_PORT CBUILD_MYSQL_PORT CBUILD_TESTS_MYSQL_PORT CBUILD_LANES_HELD CBUILD_LINUX_LANE
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
# Docker answering with no containers: lane.sh's check of its ports (D-2600) would otherwise read the real lanes'
# sites, which this test has nothing to do with.
export CBUILD_DOCKER=true
# And no OrbStack machine, whose containers lane.sh also reads (D-4003).
export CBUILD_LANE_ORB=false

# The lane's lock goes in this TMPDIR, never beside the real lanes' (tools/lane.sh).
export TMPDIR="$work"
export CBUILD_LOCK_DIR="$work"
stub="$work/stub"
mkdir -p "$stub/bin" "$stub/home"
cat > "$stub/orb" <<'STUB'
#!/usr/bin/env bash
dir="$(dirname "$0")"
echo "$*" >> "$dir/orb.log"
case "$1" in
	list) cat "$dir/machines" 2> /dev/null || true ;;
	create) echo "${*: -1}" >> "$dir/machines" ;;
	run)
		shift
		while [ $# -gt 0 ]; do
			case "$1" in
				-m | -u) shift 2 ;;
				*) break ;;
			esac
		done
		if [ "$1 $2" = 'bash -s' ]; then
			shift 2
			echo "$*" > "$dir/setup.args"
			cat > "$dir/setup.stdin"
			# A setup that dies part way, as on a mirror that does not answer.
			[ ! -e "$dir/setup-fails" ] || exit 1
			exit 0
		fi
		HOME="$dir/home" PATH="$dir/bin:$PATH" exec "$@"
		;;
esac
STUB
for tool in composer npm; do
	printf '#!/usr/bin/env bash\necho "%s $*" >> "%s/installs.log"\n' "$tool" "$stub" > "$stub/bin/$tool"
	chmod +x "$stub/bin/$tool"
done
export CBUILD_ORB="bash $stub/orb"

repo="$work/repo"
git init -q -b main "$repo"
cd "$repo"
git config user.email selftest@example.com
git config user.name selftest
git config commit.gpgsign false
mkdir tools
cp "$root/tools/linux-lane.sh" "$root/tools/linux-lane-setup.sh" "$root/tools/lane.sh" "$root/tools/lock.sh" "$root/tools/deps-digest.sh" tools/
echo 24 > .nvmrc
echo '{}' > composer.lock
echo '{}' > package-lock.json
printf 'tmp/\n' > .gitignore
git add -A && git commit -qm base

out="$work/out"
lane() { bash tools/linux-lane.sh "$@" > "$out" 2>&1; }
# shellcheck disable=SC2034 # read by check's eval.
probe=(bash -c 'echo "$CBUILD_PORT $CBUILD_TESTS_PORT $CBUILD_MYSQL_PORT $CBUILD_LINUX_LANE|$CBUILD_LANES_HELD|$(git rev-parse HEAD)|$PWD" > "$0"' "$stub/probe")

check "it refuses with no orb, and makes nothing" "! CBUILD_ORB=/no/such/orb lane 2 true && grep -q \"OrbStack's orb is not installed\" '$out' && [ ! -s '$stub/orb.log' ]"
echo change >> .nvmrc
check "it refuses a tree with changes, and makes nothing" "! lane 2 true && grep -q 'the tree has changes' '$out' && [ ! -s '$stub/orb.log' ]"
git checkout -q -- .nvmrc
check "a first run passes" "lane 2 \"\${probe[@]}\""
check "it makes the machine, Ubuntu 26.04 on amd64" "grep -qx 'create -a amd64 ubuntu:26.04 cbuild-ci' '$stub/orb.log'"
check "and sets it up with .nvmrc's major, the Mac's user and the setup script" "[ \"\$(cat '$stub/setup.args')\" = \"24 \$(id -un)\" ] && cmp -s '$stub/setup.stdin' tools/linux-lane-setup.sh"
first="$(git rev-parse HEAD)"
check "the command runs on lane 2's ports, inside its lock, in a clone at this commit" "[ \"\$(cat '$stub/probe')\" = \"8900 8901 8910 1| 2|${first}|$stub/home/cbuild-lanes/lane2\" ]"
check "the packages are installed, then the assets built" "[ \"\$(tr '\n' ' ' < '$stub/installs.log')\" = 'composer install -q npm ci --silent npm run build --silent ' ]"

echo more >> README
git add -A && git commit -qm second
touch "$stub/home/cbuild-lanes/lane2/left-behind"
: > "$stub/orb.log"
: > "$stub/installs.log"
check "a second run passes" "lane 2 \"\${probe[@]}\""
check "it makes no machine again" "! grep -q '^create' '$stub/orb.log' && ! grep -q 'bash -s' '$stub/orb.log'"
check "the clone moves to the new commit" "grep -q \"|\$(git rev-parse HEAD)|\" '$stub/probe'"
check "what an earlier run left in the clone is cleaned" "[ ! -e '$stub/home/cbuild-lanes/lane2/left-behind' ]"
check "with the lock files unchanged, nothing is installed again" "! grep -qE 'install|npm ci' '$stub/installs.log'"
check "at a new commit the assets are built again, as build/ is ignored and kept" "grep -qx 'npm run build --silent' '$stub/installs.log'"
: > "$stub/installs.log"
check "at the same commit they are not" "lane 2 true && [ ! -s '$stub/installs.log' ]"
echo '{"a":1}' > package-lock.json
git commit -qam "a lock changes"
check "a changed lock file installs again" "lane 2 true && grep -q 'npm ci' '$stub/installs.log'"
check "the command's exit code is the run's" "lane 3 bash -c 'exit 7'; [ \$? = 7 ]"
check "lane 3 has its own clone and ports" "lane 3 \"\${probe[@]}\" && grep -q '^8902 8903 8912 1| 3|' '$stub/probe' && grep -q '/lane3\$' '$stub/probe'"
: > "$stub/orb.log"
check "CBUILD_LINUX_ARCH=arm64 makes a machine of its own" "CBUILD_LINUX_ARCH=arm64 lane 2 true && grep -qx 'create -a arm64 ubuntu:26.04 cbuild-ci-arm64' '$stub/orb.log' && grep -q '^run -m cbuild-ci-arm64 env' '$stub/orb.log'"
# ALL-N-7 (D-2865): a machine whose first setup died is set up again by the next run, not used half made.
rm -f "$stub/machines" "$stub/home/.cbuild-linux-lane-setup"
touch "$stub/setup-fails"
: > "$stub/orb.log"
check "a run whose setup fails fails, with the machine made" "! lane 2 true && grep -q '^create' '$stub/orb.log' && grep -qx cbuild-ci '$stub/machines'"
rm "$stub/setup-fails"
: > "$stub/orb.log"
check "the next run sets the machine up again, and passes (ALL-N-7)" "lane 2 true && ! grep -q '^create' '$stub/orb.log' && grep -q 'bash -s' '$stub/orb.log'"
: > "$stub/orb.log"
check "and the run after that sets nothing up" "lane 2 true && ! grep -q 'bash -s' '$stub/orb.log'"
# D-4003: the run's own machine's sites on the lane's ports are its own, which lane.sh lets through by the machine's name.
printf '#!/usr/bin/env bash\ncase "$1" in list) echo cbuild-ci ;; run) echo "wp-env-lane2-wordpress-1|0.0.0.0:8900->80/tcp" ;; esac\n' > "$stub/lane-orb"
check "its own machine's sites on the lane's ports let the run through (D-4003)" "CBUILD_LANE_ORB='bash $stub/lane-orb' lane 2 true"
check "while a Mac command on that lane is refused, naming them" "! CBUILD_LANE_ORB='bash $stub/lane-orb' bash tools/lane.sh 2 true 2> '$out' && grep -qF 'wp-env-lane2-wordpress-1' '$out'"
check "a lane that isn't 1, 2 or 3 is a usage error" "lane 4 true; [ \$? = 2 ]"

if [ "$fail" -ne 0 ]; then
	echo "linux-lane selftest: FAILED"
	exit 1
fi
echo "linux-lane selftest: every case holds."
