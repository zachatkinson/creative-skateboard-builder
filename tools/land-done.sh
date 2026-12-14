#!/usr/bin/env bash
# The landing's last step (D-2720): once the lanes' work is on the pushed milestone branch, each lane's worktree goes,
# with its branch and its own wp-env sites, through tools/worktree-done.sh.
#
#   bash tools/land-done.sh <milestone branch> <worktree>...
#   bash tools/land-done.sh m20-graphic-orders ../csb-g ../csb-t ../csb-r
#
# It fetches the branch from origin first, and refuses while the local branch has a commit origin's lacks: the landing
# isn't pushed yet. Each worktree is then held to origin/<branch> and origin/main (--into), so a lane with a commit that
# never landed is named and kept, and the others still go. It exits 1 when any worktree was kept. Run it from any
# checkout of the repository; CBUILD_DOCKER and WP_ENV_HOME reach worktree-done.sh as they are.
set -euo pipefail
here="$(cd "$(dirname "$0")" && pwd -P)"
# shellcheck source=tools/landed.sh
source "$here/landed.sh"

if [ $# -lt 2 ]; then
	echo "Usage: bash tools/land-done.sh <milestone branch> <worktree>..." >&2
	exit 2
fi
branch="$1"
shift

if ! git fetch -q origin "+refs/heads/${branch}:refs/remotes/origin/${branch}" 2> /dev/null; then
	echo "Refused: origin has no branch ${branch}. Push the landing first." >&2
	exit 1
fi
git fetch -q origin "+refs/heads/main:refs/remotes/origin/main" 2> /dev/null || true
if git rev-parse -q --verify "refs/heads/${branch}" > /dev/null; then
	unpushed="$(unlanded . "refs/heads/${branch}" "origin/${branch}")"
	if [ -n "$unpushed" ]; then
		printf 'Refused: %s has commits origin/%s lacks. Push the landing first:\n' "$branch" "$branch" >&2
		while IFS= read -r subject; do printf '  %s\n' "$subject"; done <<< "$unpushed" >&2
		exit 1
	fi
fi

kept=0
for tree in "$@"; do
	if ! bash "$here/worktree-done.sh" --into "origin/${branch}" --into origin/main "$tree"; then
		kept=1
	fi
done
exit "$kept"
