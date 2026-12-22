#!/usr/bin/env bash
# .githooks/pre-push's cases (D-3863), in a throwaway repository, with an npm that records what it was asked to run:
# - a push of documents alone runs nothing, and says so;
# - a push that changes assets/src/ runs the build, then the budget, and says why;
# - a push holding a merge commit runs them, though the merge brought no asset;
# - a new branch is read from its merge base with origin/main: a stylesheet on it runs them;
# - a ref being deleted runs nothing;
# - a budget that says OVER stops the push, naming the line.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"

mkdir -p "$work/bin"
cat > "$work/bin/npm" << 'STUB'
#!/usr/bin/env bash
echo "$2" >> "$FAKE_NPM_LOG"
if [ "$2" = budget ] && [ -n "${FAKE_OVER:-}" ]; then
	echo "OVER build/builder/view.js: 15425 B compressed (budget 15360 B)"
	exit 1
fi
echo "ok   $2"
STUB
chmod +x "$work/bin/npm"
export CBUILD_PRE_PUSH_NPM="$work/bin/npm" FAKE_NPM_LOG="$work/npm.log"
zero=0000000000000000000000000000000000000000

selftest_repo
mkdir -p .githooks docs assets/src/builder
cp "$root/.githooks/pre-push" .githooks/pre-push
echo 'notes' > docs/NOTES.md
echo 'export const a = 1;' > assets/src/builder/a.ts
git add -A && git commit -qm base
base="$(git rev-parse HEAD)"
git update-ref refs/remotes/origin/main "$base"

# push <local sha> <remote sha> [<ref>]: the hook given one ref's line; its output in $work/out, its code echoed.
push() {
	: > "$FAKE_NPM_LOG"
	local code=0
	printf '%s %s %s %s\n' "${3:-refs/heads/topic}" "$1" "${3:-refs/heads/topic}" "$2" | bash .githooks/pre-push > "$work/out" 2>&1 || code=$?
	echo "$code"
}
ran() { tr '\n' ' ' < "$FAKE_NPM_LOG"; }

echo 'more notes' >> docs/NOTES.md
git commit -qam docs
code="$(push "$(git rev-parse HEAD)" "$base")"
check "a push of documents alone passes" '[ "$code" = 0 ]'
check "and runs nothing, saying so" '[ -z "$(ran)" ] && grep -q "the build and budget are not run" "$work/out"'

git reset -q --hard "$base"
echo 'export const a = 2;' > assets/src/builder/a.ts
git commit -qam script
code="$(push "$(git rev-parse HEAD)" "$base")"
check "a push that changes assets/src/ runs the build, then the budget" '[ "$code" = 0 ] && [ "$(ran)" = "build budget " ]'
check "and says why" 'grep -q "refs/heads/topic changes assets/src/builder/a.ts, which the budget measures" "$work/out"'

FAKE_OVER=1
export FAKE_OVER
code="$(push "$(git rev-parse HEAD)" "$base")"
check "a budget that says OVER stops the push" '[ "$code" = 1 ] && grep -q "^OVER build/builder/view.js" "$work/out" && grep -q "the push is stopped" "$work/out"'
unset FAKE_OVER

git reset -q --hard "$base"
git checkout -q -b side
echo 'side' > docs/SIDE.md
git add -A && git commit -qm side
git checkout -q -
echo 'main notes' >> docs/NOTES.md
git commit -qam main
git merge -q --no-edit side
code="$(push "$(git rev-parse HEAD)" "$base")"
check "a push that holds a merge commit runs them, though it brings no asset" '[ "$code" = 0 ] && [ "$(ran)" = "build budget " ] && grep -q "holds a merge commit" "$work/out"'

git reset -q --hard "$base"
echo '.a { color: red; }' > assets/src/builder/a.scss
git add -A && git commit -qm style
code="$(push "$(git rev-parse HEAD)" "$zero" refs/heads/new)"
check "a new branch is read from its merge base with origin/main" '[ "$code" = 0 ] && [ "$(ran)" = "build budget " ] && grep -q "refs/heads/new changes assets/src/builder/a.scss" "$work/out"'

git reset -q --hard "$base"
echo 'later notes' >> docs/NOTES.md
git commit -qam later
code="$(push "$(git rev-parse HEAD)" "$zero" refs/heads/docs-only)"
check "a new branch of documents alone runs nothing" '[ "$code" = 0 ] && [ -z "$(ran)" ]'

code="$(push "$zero" "$base")"
check "a ref being deleted runs nothing" '[ "$code" = 0 ] && [ -z "$(ran)" ]'

[ "$fail" -eq 0 ] && echo "pre-push: every case holds." || exit 1
