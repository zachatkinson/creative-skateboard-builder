#!/usr/bin/env bash
# tools/fresh-lane.sh, held to what it promises (D-1084), in a throwaway repository with stand-ins for npm and
# focused.sh that note their calls:
# - the lane's sites are cleaned, then started, then the touched browser tests run, in that order, with the lane's port;
# - the base is the branch's upstream, else origin/main, else the one named, and the tests are of the change since its
#   merge base;
# - run on its own it builds first (B8); under verify.sh, which has built (CBUILD_BUILT=1), it does not;
# - a change focused.sh can't map passes, for the whole step after; a failed test, clean or start fails, and a base that
#   is not a commit runs nothing.
# And tools/verify.sh --full runs it before either whole browser step.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
# Docker answering with no containers: lane.sh's check of its ports (D-2600) would otherwise read the real lanes'
# sites, which this test has nothing to do with.
export CBUILD_DOCKER=true
# And no OrbStack machine, whose containers lane.sh also reads (D-4003).
export CBUILD_LANE_ORB=false

log="$work/calls.log"
printf '#!/usr/bin/env bash\necho "npm $* :${CBUILD_PORT}" >> "%s"\n[ "$3" != "${CBUILD_STUB_FAIL:-}" ]\n' "$log" > "$work/npm"
printf '#!/usr/bin/env bash\necho "focused $*" >> "%s"\nexit "${CBUILD_STUB_CODE:-0}"\n' "$log" > "$work/focused"
export CBUILD_NPM="bash $work/npm"
# The cases below run as verify.sh calls it, with this tree built; the build's own cases unset it.
export CBUILD_BUILT=1
export CBUILD_FOCUSED="bash $work/focused"

repo="$work/repo"
git init -q -b main "$repo"
cd "$repo"
git config user.email selftest@example.com
git config user.name selftest
git config commit.gpgsign false
mkdir tools
cp "$root/tools/fresh-lane.sh" "$root/tools/ports.sh" tools/
git add -A && git commit -qm base
git update-ref refs/remotes/origin/main HEAD
main_sha="$(git rev-parse HEAD)"
git switch -qc feature
echo one > one.txt && git add -A && git commit -qm one
pushed="$(git rev-parse HEAD)"
echo two > two.txt && git add -A && git commit -qm two

out="$work/out"
fresh() { : > "$log"; bash tools/fresh-lane.sh "$@" > "$out" 2>&1; }
check "with no upstream it passes" "CBUILD_PORT=8900 fresh"
check "it cleans, starts, then runs the touched tests since origin/main, on the lane's port" "[ \"\$(tr '\n' '/' < '$log')\" = 'npm run -s env:clean :8900/npm run -s env:start :8900/focused --browser-only ${main_sha}/' ]"
git remote add origin "$work/nowhere"
git update-ref refs/remotes/origin/feature "$pushed"
git branch -q --set-upstream-to=origin/feature
check "with an upstream, the tests are of what the push adds" "fresh && grep -qx 'focused --browser-only ${pushed}' '$log'"
check "a base it is given wins" "fresh main && grep -qx 'focused --browser-only ${main_sha}' '$log'"
check "CBUILD_FRESH_BASE names it too" "CBUILD_FRESH_BASE=main fresh && grep -qx 'focused --browser-only ${main_sha}' '$log'"
check "a change focused.sh can't map passes, for the whole step after" "CBUILD_STUB_CODE=3 fresh && grep -q 'the whole browser step that follows is the fresh run' '$out'"
check "a failed test fails it" "! CBUILD_STUB_CODE=1 fresh && grep -q 'FAILED on fresh sites' '$out'"
check "a failed clean fails it, with nothing started or run" "! CBUILD_STUB_FAIL=env:clean fresh && [ \"\$(wc -l < '$log' | tr -d ' ')\" = 1 ]"
check "a failed start fails it, with no test run" "! CBUILD_STUB_FAIL=env:start fresh && ! grep -q '^focused' '$log'"
check "run on its own, it builds first, then cleans and starts (B8)" "CBUILD_BUILT= CBUILD_PORT=8902 fresh && [ \"\$(head -n 3 '$log' | tr '\n' '/')\" = 'npm run -s build :8902/npm run -s env:clean :8902/npm run -s env:start :8902/' ]"
check "a failed build fails it, with nothing cleaned (B8)" "! CBUILD_BUILT= CBUILD_STUB_FAIL=build fresh && [ \"\$(wc -l < '$log' | tr -d ' ')\" = 1 ]"
check "a base that is not a commit runs nothing" "fresh no-such-ref; [ \$? = 2 ] && [ ! -s '$log' ]"

cd "$root"
check "verify.sh --full runs it before either whole browser step" "awk '
	/^[[:space:]]*(step|shown|browser) bash tools\/fresh-lane.sh/ && !f { f = NR }
	/(step|shown|browser) npx playwright test --project=chromium-desktop --workers=1/ && !d { d = NR }
	/(step|shown|browser) \"\\\$\\{whole\\[@\\]\\}\"/ && !w { w = NR }
	END { exit !(f && f < d && f < w) }' tools/verify.sh"
check "and only with --full" "grep -B1 -E '(step|shown|browser) bash tools/fresh-lane.sh' tools/verify.sh | grep 'full\" -eq 1' > /dev/null"

if [ "$fail" -ne 0 ]; then
	echo "fresh-lane selftest: FAILED"
	exit 1
fi
echo "fresh-lane selftest: every case holds."
