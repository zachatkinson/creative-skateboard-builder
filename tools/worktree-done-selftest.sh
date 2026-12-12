#!/usr/bin/env bash
# tools/worktree-done.sh, held to what it promises (D-1047), in a throwaway repository with a stub for Docker:
# - it refuses the main checkout, a worktree with changes, and one with a commit that never landed, naming it, also
#   when the commit shares its subject with landed ones and carries another change (CI-5, D-2865);
# - a dry run removes nothing;
# - a landed worktree, even one whose commits landed as cherry-picks, goes with its branch and its own wp-env sites,
#   and another checkout's sites stay;
# - on macOS, a folder the worktree ignores that carries a deny-delete ACL, as Firefox's scratch home's Library does,
#   doesn't stop it going (D-2723);
# - a detached worktree goes with no branch to delete, and a worktree on main never takes main with it (D-2724).
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
cd "$(dirname "$0")/.."
root="$PWD"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}

repo="$work/repo"
git init -q -b main "$repo"
cd "$repo"
git config user.email selftest@example.com
git config user.name selftest
git config commit.gpgsign false
echo base > a.txt
echo tmp/ > .gitignore
git add -A && git commit -qm base
git update-ref refs/remotes/origin/main HEAD

# A stub for Docker that notes each call, and wp-env's home with two checkouts' sites.
export WP_ENV_HOME="$work/wp-env"
export CBUILD_DOCKER="$work/docker"
cat > "$CBUILD_DOCKER" <<'STUB'
#!/usr/bin/env bash
echo "$*" >> "$(dirname "$0")/docker.log"
STUB
chmod +x "$CBUILD_DOCKER"
site() {
	mkdir -p "$WP_ENV_HOME/$1"
	printf 'services:\n  wordpress:\n    volumes:\n      - %s:/var/www/html/wp-content/plugins/x\n' "$2" > "$WP_ENV_HOME/$1/docker-compose.yml"
}

git worktree add -q "$work/landed" -b landed
git -C "$work/landed" commit -q --allow-empty -m 'Fix: a thing that landed'
git commit -q --allow-empty -m 'Fix: a thing that landed'
git update-ref refs/remotes/origin/main HEAD
site wp-env-landed-1a2b3c4d "$work/landed"
site wp-env-landed-tests-5e6f7a8b "$work/landed"
site wp-env-other-9c0d1e2f "$work/other"

git worktree add -q "$work/acl" -b acl
git -C "$work/acl" commit -q --allow-empty -m 'Fix: another thing that landed'
git commit -q --allow-empty -m 'Fix: another thing that landed'
git update-ref refs/remotes/origin/main HEAD
mkdir -p "$work/acl/tmp/firefox-home-8898-0/Library/Caches"
darwin=0
if [ "$(uname -s)" = Darwin ]; then
	darwin=1
	chmod +a 'group:everyone deny delete' "$work/acl/tmp/firefox-home-8898-0/Library"
fi

git worktree add -q --detach "$work/detached"

git worktree add -q "$work/open" -b open
git -C "$work/open" commit -q --allow-empty -m 'Wip: not landed anywhere'
git worktree add -q "$work/dirty" -b dirty
# A subject many commits share, as tools/land-i18n.sh's fixed one (CI-5, D-2865): two landed already, each with its own
# change. A lane's commit under the same subject with a change of its own never landed; one that carries the very
# change a landed one made did, as a cherry-pick does.
i18n='i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes'
echo one > pot.txt && git add -A && git commit -qm "$i18n"
echo two > pot.txt && git add -A && git commit -qm "$i18n"
git update-ref refs/remotes/origin/main HEAD
git worktree add -q "$work/same-subject" -b same-subject HEAD~1
echo "the lane's own" > "$work/same-subject/pot.txt"
git -C "$work/same-subject" commit -qam "$i18n"
git worktree add -q "$work/picked" -b picked HEAD~1
echo two > "$work/picked/pot.txt"
git -C "$work/picked" commit -qam "$i18n"
echo change > "$work/dirty/a.txt"

# shellcheck disable=SC2329 # Called inside the checks, which eval their text.
done_() { bash "$root/tools/worktree-done.sh" "$@" > "$work/out" 2>&1; }

check 'refuses a folder that is no checkout' '! done_ "$work/wp-env" && grep -q "not a git checkout" "$work/out"'
check 'refuses the main checkout' '! done_ "$repo" && grep -q "the main checkout" "$work/out"'
check 'refuses a worktree with changes' '! done_ "$work/dirty" && grep -q "has changes" "$work/out" && [ -d "$work/dirty" ]'
check 'refuses a commit that never landed, naming it' '! done_ "$work/open" && grep -q "Wip: not landed anywhere" "$work/out" && git rev-parse -q --verify open >/dev/null'
check 'refuses a commit that shares its subject with landed ones and carries another change (CI-5)' '! done_ "$work/same-subject" && grep -q "i18n: the POT" "$work/out" && [ -d "$work/same-subject" ] && git rev-parse -q --verify same-subject >/dev/null'
check 'a commit under a shared subject that carries a landed change goes' 'done_ "$work/picked" && [ ! -d "$work/picked" ]'
check 'and the branch it deleted is named with its commit, to bring it back by (CI-5)' 'grep -qE "delete branch: picked \(was [0-9a-f]{7,}\)" "$work/out"'
check 'lands against another ref given with --into' 'git update-ref refs/remotes/origin/m16 "$(git -C "$work/open" rev-parse HEAD)" && done_ --dry-run --into origin/main --into origin/m16 "$work/open"'
check 'a dry run removes nothing' 'done_ --dry-run "$work/landed" && [ -d "$work/landed" ] && [ -d "$WP_ENV_HOME/wp-env-landed-1a2b3c4d" ] && [ ! -e "$work/docker.log" ]'
check 'a landed worktree goes, with its branch' 'done_ "$work/landed" && [ ! -d "$work/landed" ] && ! git rev-parse -q --verify landed >/dev/null'
check 'its own wp-env sites go, both' '[ ! -d "$WP_ENV_HOME/wp-env-landed-1a2b3c4d" ] && [ ! -d "$WP_ENV_HOME/wp-env-landed-tests-5e6f7a8b" ] && grep -q "wp-env-landed-1a2b3c4d" "$work/docker.log"'
check 'the site of another checkout stays' '[ -d "$WP_ENV_HOME/wp-env-other-9c0d1e2f" ] && ! grep -q "wp-env-other" "$work/docker.log"'
check 'a landed worktree with no branch (detached) goes' 'done_ "$work/detached" && [ ! -d "$work/detached" ] && grep -q "No branch to delete" "$work/out"'
if [ "$darwin" = 1 ]; then
	check 'a deny-delete ACL in an ignored folder does not stop it' 'done_ "$work/acl" && [ ! -d "$work/acl" ] && ! git rev-parse -q --verify acl >/dev/null'
else
	echo 'ok: a deny-delete ACL in an ignored folder does not stop it (skipped: ACLs set with chmod +a are macOS only)'
	check 'an ignored folder does not stop it' 'done_ "$work/acl" && [ ! -d "$work/acl" ]'
fi
git switch -q -c side
git worktree add -q "$work/on-main" main
check 'a landed worktree on main goes, and the branch main stays' 'done_ "$work/on-main" && [ ! -d "$work/on-main" ] && git rev-parse -q --verify refs/heads/main > /dev/null && grep -q "Kept: the branch main" "$work/out"'
git switch -q main
# An ACL left behind by a failed check would stop the trap's rm.
[ ! -d "$work/acl" ] || chmod -RN "$work/acl" 2> /dev/null || true

exit "$fail"
