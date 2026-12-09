#!/usr/bin/env bash
# The release's close-out (D-2721), once its tag is pushed:
#
#   bash tools/release-tidy.sh <tag>
#
# 1. Each worktree whose commits are all in the tag goes, with its branch and its own wp-env sites, through
#    tools/worktree-done.sh --into <tag>. One with changes or a commit the tag lacks is named and kept. The checkout
#    this runs from is left alone. A landed worktree on main goes first and leaves the branch, so step 2 can take it
#    (D-2724).
# 2. The main checkout goes to main and pulls with --ff-only, so it never sits on an old milestone's branch (the main
#    checkout sat on m15-admin from M15 to M20). It refuses when the checkout has changes, or when git can't move it,
#    and says so; the rest still runs.
# 3. The branches with commits the tag lacks are listed, by subject as worktree-done.sh counts them. None is deleted:
#    that is the owner's call.
#
# It fetches origin's main and tags first. It exits 1 when the main checkout was refused, 0 otherwise (a kept worktree
# or an unlanded branch is reported, not a failure). Run it from any checkout of the repository; CBUILD_DOCKER and
# WP_ENV_HOME reach worktree-done.sh as they are.
set -euo pipefail
here="$(cd "$(dirname "$0")" && pwd -P)"
# shellcheck source=tools/landed.sh
source "$here/landed.sh"

if [ $# -ne 1 ]; then
	echo "Usage: bash tools/release-tidy.sh <tag>" >&2
	exit 2
fi
tag="$1"
git fetch -q --tags origin "+refs/heads/main:refs/remotes/origin/main" 2> /dev/null || true
if ! git rev-parse -q --verify "refs/tags/${tag}^{commit}" > /dev/null; then
	echo "Refused: no tag ${tag}, here or on origin." >&2
	exit 1
fi
main="$(main_checkout .)"
self="$(git rev-parse --show-toplevel)"
self="$(cd "$self" && pwd -P)"
status=0

echo "== Worktrees landed in ${tag}"
git worktree list --porcelain | sed -n 's/^worktree //p' | while IFS= read -r tree; do
	[ "$tree" != "$main" ] || continue
	if [ "$tree" = "$self" ]; then
		echo "Kept: ${tree}, the checkout this runs from."
		continue
	fi
	if [ ! -d "$tree" ]; then
		echo "Gone already: ${tree} (git worktree prune drops its entry)."
		continue
	fi
	bash "$here/worktree-done.sh" --into "$tag" "$tree" 2>&1 || true
done

echo "== The main checkout, ${main}"
if [ -n "$(git -C "$main" status --porcelain)" ]; then
	echo "Refused: ${main} has changes, so it stays on $(git -C "$main" rev-parse --abbrev-ref HEAD). Commit or drop them, then: git switch main && git pull --ff-only" >&2
	status=1
else
	if git -C "$main" switch -q main && git -C "$main" pull -q --ff-only origin main; then
		echo "On main at $(git -C "$main" rev-parse --short HEAD)."
	else
		echo "Refused: ${main} could not move to main and fast-forward; git said why above." >&2
		status=1
	fi
fi

echo "== Branches with commits ${tag} lacks (none deleted)"
found=0
while IFS= read -r branch; do
	[ "$branch" != main ] || continue
	count="$(unlanded . "refs/heads/${branch}" "$tag" | grep -c . || true)"
	if [ "$count" -gt 0 ]; then
		echo "  ${branch}: ${count} commit(s) not in ${tag}"
		found=1
	fi
done < <(git for-each-ref --format='%(refname:short)' refs/heads)
[ "$found" = 1 ] || echo "  None."
exit "$status"
