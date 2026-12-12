#!/usr/bin/env bash
# The local cleanup's tools, held to what they promise (D-2720 to D-2725), in a throwaway repository with its own origin
# and a stub for Docker:
# - tools/land-done.sh fetches the milestone branch, refuses while its local copy has commits origin lacks, removes each
#   lane worktree whose commits are all on origin's copy, and names, and keeps, one that isn't;
# - tools/release-tidy.sh removes each worktree whose commits are all in the tag, puts the main checkout on main and
#   fast-forwards it, or refuses to when it has changes, and lists the branches with commits the tag lacks, deleting
#   none; a landed worktree on main goes first, without the branch main, so the main checkout can take it (D-2724);
# - tools/tidy.sh --report lists the worktrees, the branches not in main or the milestone's branch, this project's
#   wp-env sites whose checkout is gone, the main checkout's branch, this user's shells sleeping in a loop for over an
#   hour (D-2777, with a stub for ps) and the free disk, and removes nothing: another project's sites, a site whose
#   name isn't its checkout's and hash-named volumes are left out.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
cd "$(dirname "$0")/.."
root="$PWD"
work="$(mktemp -d)"
work="$(cd "$work" && pwd -P)"
trap 'rm -rf "$work"' EXIT
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}
ident() {
	git -C "$1" config user.email selftest@example.com
	git -C "$1" config user.name selftest
	git -C "$1" config commit.gpgsign false
	git -C "$1" config tag.gpgsign false
}

git init -q --bare -b main "$work/origin.git"
git clone -q "$work/origin.git" "$work/repo" 2> /dev/null
repo="$work/repo"
ident "$repo"
cd "$repo"
echo base > a.txt
echo tmp/ > .gitignore
git add -A && git commit -qm base
git push -q origin main
git switch -qc m20-x
git commit -q --allow-empty -m 'M20: plan'
git push -q -u origin m20-x 2> /dev/null
git switch -q main

export WP_ENV_HOME="$work/wp-env"
export CBUILD_DOCKER="$work/docker"
cat > "$CBUILD_DOCKER" << 'STUB'
#!/usr/bin/env bash
dir="$(dirname "$0")"
echo "$*" >> "$dir/docker.log"
case "$1 $2" in
	"ps -a") cat "$dir/ps.txt" 2> /dev/null ;;
	"volume ls") cat "$dir/volumes.txt" 2> /dev/null ;;
esac
STUB
chmod +x "$CBUILD_DOCKER"
plugin=/var/www/html/wp-content/plugins
site() {
	mkdir -p "$WP_ENV_HOME/$1"
	printf 'services:\n  wordpress:\n    volumes:\n      - %s:%s/%s\n' "$2" "$plugin" "${3:-creative-skateboard-builder}" > "$WP_ENV_HOME/$1/docker-compose.yml"
}

# A lane: its worktree, a commit, landed on the milestone's branch by the landing tree and pushed from there.
lane() {
	git worktree add -q "$work/$1" -b "$1" origin/m20-x 2> /dev/null
	git -C "$work/$1" commit -q --allow-empty -m "$2"
}
# land: the subject committed on the milestone's branch in another clone, and pushed, so this clone's origin/m20-x is
# behind until something fetches.
land() {
	if [ ! -d "$work/landing" ]; then
		git clone -q -b m20-x "$work/origin.git" "$work/landing" 2> /dev/null
		ident "$work/landing"
	fi
	git -C "$work/landing" pull -q --ff-only 2> /dev/null
	git -C "$work/landing" commit -q --allow-empty -m "$1"
	git -C "$work/landing" push -q origin m20-x 2> /dev/null
}

# shellcheck disable=SC2329 # Called inside the checks, which eval their text.
run() {
	local tool="$1"
	shift
	(cd "$repo" && bash "$root/tools/$tool" "$@") > "$work/out" 2>&1
}

# tools/land-done.sh
lane lane-a 'Fix: lane a'
lane lane-b 'Fix: lane b'
lane lane-c 'Wip: lane c, never landed'
site wp-env-lane-a-1a2b3c4d "$work/lane-a"
land 'Fix: lane a'
land 'Fix: lane b'
check 'land-done fetches, and removes a lane whose commits are on the pushed branch, with its sites' '! run land-done.sh m20-x "$work/lane-a" "$work/lane-c" "$work/lane-b" && [ ! -d "$work/lane-a" ] && [ ! -d "$work/lane-b" ] && [ ! -d "$WP_ENV_HOME/wp-env-lane-a-1a2b3c4d" ]'
check 'land-done keeps, and names, a lane with a commit that never landed' '[ -d "$work/lane-c" ] && grep -q "Wip: lane c, never landed" "$work/out"'
git branch -q -f m20-x "$(git commit-tree -p origin/m20-x -m 'M20: not yet pushed' 'origin/m20-x^{tree}')"
lane lane-e 'Fix: lane e'
land 'Fix: lane e'
check 'land-done refuses while the milestone branch has commits origin lacks' '! run land-done.sh m20-x "$work/lane-e" && grep -q "M20: not yet pushed" "$work/out" && [ -d "$work/lane-e" ]'
git branch -q -f m20-x origin/m20-x
check 'land-done refuses no lane once the branch is pushed' 'run land-done.sh m20-x "$work/lane-e" && [ ! -d "$work/lane-e" ]'
check 'land-done refuses a branch origin does not have' '! run land-done.sh m20-nope "$work/lane-c" && grep -q "m20-nope" "$work/out" && [ -d "$work/lane-c" ]'

# tools/release-tidy.sh: the milestone merged into main, tagged, and pushed; the main checkout left on another branch.
git -C "$work/landing" switch -q main 2> /dev/null
git -C "$work/landing" pull -q --ff-only origin main 2> /dev/null
git -C "$work/landing" merge -q --no-ff --no-edit m20-x
git -C "$work/landing" tag v1.10.0
git -C "$work/landing" push -q origin main v1.10.0 2> /dev/null
lane lane-d 'Fix: lane d'
git -C "$work/landing" commit -q --allow-empty -m 'Fix: lane d'
git -C "$work/landing" tag -f v1.10.1 > /dev/null
git -C "$work/landing" push -q origin main v1.10.1 2> /dev/null
git -C "$repo" switch -qc m15-admin
git -C "$repo" branch -q done-branch origin/m20-x
git -C "$repo" branch -q open-branch "$(git -C "$work/lane-c" rev-parse HEAD)"
check 'release-tidy refuses a tag that does not exist' '! run release-tidy.sh v9.9.9 && grep -q "v9.9.9" "$work/out" && [ -d "$work/lane-c" ]'
echo change > "$repo/a.txt"
check 'release-tidy refuses to move a main checkout with changes' '! run release-tidy.sh v1.10.1 && grep -q "has changes" "$work/out" && [ "$(git -C "$repo" branch --show-current)" = m15-admin ]'
check 'and still removes each worktree whose commits are all in the tag' '[ ! -d "$work/lane-d" ] && ! git -C "$repo" rev-parse -q --verify lane-d > /dev/null'
git -C "$repo" checkout -q -- a.txt
git worktree add -q "$work/holder" main
check 'release-tidy removes a landed worktree on main first, then puts the main checkout on main in the same run' 'run release-tidy.sh v1.10.1 && [ ! -d "$work/holder" ] && [ "$(git -C "$repo" branch --show-current)" = main ]'
check 'release-tidy puts the main checkout on main, fast-forwarded to the tag' 'run release-tidy.sh v1.10.1 && [ "$(git -C "$repo" branch --show-current)" = main ] && [ "$(git -C "$repo" rev-parse HEAD)" = "$(git -C "$repo" rev-parse "v1.10.1^{commit}")" ]'
check 'release-tidy keeps a worktree the tag lacks, and names it' '[ -d "$work/lane-c" ] && grep -q "lane-c" "$work/out"'
check 'release-tidy lists the branches with commits the tag lacks, deleting none' 'grep -q "open-branch" "$work/out" && git -C "$repo" rev-parse -q --verify open-branch > /dev/null && git -C "$repo" rev-parse -q --verify m15-admin > /dev/null && ! grep -q "done-branch" "$work/out"'

# tools/tidy.sh --report
git -C "$repo" switch -qc m16-old
mkdir -p "$work/live"
site wp-env-gone-9c0d1e2f "$work/gone"
site wp-env-gone-tests-5e6f7a8b "$work/gone"
site wp-env-live-0a1b2c3d "$work/live"
site wp-env-search-4e5f6a7b "$work/search" creative-search
site wp-env-renamed-8c9d0e1f "$work/elsewhere"
printf '%s\n' 'wp-env-gone-9c0d1e2f|wp-env-gone-9c0d1e2f-wordpress-1' 'wp-env-live-0a1b2c3d|wp-env-live-0a1b2c3d-wordpress-1' 'wp-env-search-4e5f6a7b|wp-env-search-4e5f6a7b-wordpress-1' > "$work/ps.txt"
printf '%s\n' 'wp-env-gone-9c0d1e2f|wp-env-gone-9c0d1e2f_mysql' 'wp-env-gone-tests-5e6f7a8b|wp-env-gone-tests-5e6f7a8b_mysql-test' 'wp-env-search-4e5f6a7b|wp-env-search-4e5f6a7b_mysql' '5ba78fa5e35c07a7b35846b66d152402|5ba78fa5e35c07a7b35846b66d152402_mysql' '|0aa03b97dd8eb427f8932f4dff074829c8ddc11fffdbd68bf5772f71f0c4c0f2' > "$work/volumes.txt"
rm -f "$work/docker.log"
# ps, as tidy asks it: pid, elapsed time and command, this user's processes alone.
export CBUILD_PS="$work/ps"
cat > "$CBUILD_PS" << 'STUB'
#!/usr/bin/env bash
dir="$(dirname "$0")"
echo "$*" >> "$dir/ps.log"
long="until grep -q done /tmp/run.log; do sleep 30; done; echo the long run of tools/verify.sh --full on lane two has finished at last"
cat << PS
  101 6-03:04:05 /bin/zsh -c -l source /Users/u/.claude/shell-snapshots/s.sh && eval 'until ! pgrep -f "wp-env start"; do sleep 30; done'
  102    01:02:03 bash -c ${long}
  103       59:59 /bin/zsh -c while true; do sleep 10; done
  104    02:00:00 sleep 7200
  105  3-00:00:00 /usr/bin/node /opt/server.js --sleep 5 --while
  106    05:00:00 /bin/zsh -c for i in \$(seq 1 58); do grep -q done /tmp/x && break; sleep 60; done
PS
STUB
chmod +x "$CBUILD_PS"
# A worktree worktree-done refuses for a reason that is neither changes nor commits (ALL-N-14, D-2865): its folder
# is no checkout any more.
git -C "$repo" worktree add -q "$work/broken" -b broken origin/m20-x 2> /dev/null
rm "$work/broken/.git"
check 'tidy refuses anything but --report' '! run tidy.sh && grep -q "Usage" "$work/out"'
run tidy.sh --report || true
check 'tidy names the worktree that has not landed' 'grep -q "lane-c: not landed" "$work/out"'
check 'tidy gives any other refusal in its own words, never as 0 commits not landed (ALL-N-14)' 'grep -q "broken: Refused: .* is not a git checkout" "$work/out" && ! grep -q "broken: not landed" "$work/out"'
check 'tidy names the branches in neither main nor the milestone branch' 'grep -q "open-branch" "$work/out" && ! grep -q "done-branch" "$work/out"'
check 'tidy says the main checkout is not on main' 'grep -q "main checkout.*m16-old" "$work/out"'
check 'tidy lists the sites, containers and volumes of a checkout that is gone' 'grep -q "wp-env-gone-9c0d1e2f" "$work/out" && grep -q "wp-env-gone-tests-5e6f7a8b_mysql-test" "$work/out" && grep -q "wp-env-gone-9c0d1e2f-wordpress-1" "$work/out"'
check 'tidy leaves out a live checkout, another project, a name not its checkout and hash-named volumes' '! grep -q -e "wp-env-live" -e "wp-env-search" -e "wp-env-renamed" -e "5ba78fa5" -e "0aa03b97" "$work/out"'
check 'tidy says the free disk' 'grep -q "^Free disk: [0-9]" "$work/out"'
check 'tidy lists a shell sleeping in a loop for six days, with its age and what it waits on' 'grep -qF "pid 101, 6d 3h: until ! pgrep -f \"wp-env start\"; do sleep 30; done" "$work/out"'
check 'and one in a for loop, five hours old' 'grep -qF "pid 106, 5h 0m: for i in \$(seq 1 58); do grep -q done /tmp/x && break; sleep 60; done" "$work/out"'
check 'what it waits on is cut to 100 characters' 'line="$(grep "pid 102, 1h 2m: " "$work/out")" && wait_on="${line#*: }" && [ "${#wait_on}" -eq 100 ] && [ "$wait_on" = "until grep -q done /tmp/run.log; do sleep 30; done; echo the long run of tools/verify.sh --full on l" ]'
check 'a loop under an hour, a lone sleep and a program that is no shell are left out' '! grep -q -e "pid 103" -e "pid 104" -e "pid 105" "$work/out"'
check 'ps is asked for this user'"'"'s processes alone, and nothing is killed' '[ "$(cat "$work/ps.log")" = "-U $(id -u) -o pid=,etime=,command=" ]'

check 'tidy only reads: Docker is asked nothing that changes it' '[ -s "$work/docker.log" ] && [ -z "$(grep -v -e "^ps -a " -e "^volume ls " "$work/docker.log" || true)" ] && [ -d "$WP_ENV_HOME/wp-env-gone-9c0d1e2f" ] && [ -d "$work/lane-c" ]'

exit "$fail"
