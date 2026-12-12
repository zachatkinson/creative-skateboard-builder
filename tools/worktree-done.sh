#!/usr/bin/env bash
# Remove a worktree once its work has landed (D-1047): the worktree, its branch and its own wp-env sites.
#
#   bash tools/worktree-done.sh [--dry-run] [--into <ref>]... <worktree>
#
# It never deletes main, nor a branch a detached worktree lacks (D-2724). It refuses the main checkout, a worktree with changes, and one with any commit whose subject is not on a ref it
# landed in: origin/main, or each --into given (a milestone's branch). A commit counts by its subject, so one that
# landed as a cherry-pick or through a lane's merge counts. The wp-env sites removed are those whose docker-compose.yml
# mounts this worktree's own path, so another checkout's stay. Docker is $CBUILD_DOCKER, wp-env's home $WP_ENV_HOME
# (wp-env's own variable), each with its usual default. On macOS it clears the worktree's ACLs before removing it, so a
# Firefox scratch home left in its tmp/ can't stop it (D-2723).
set -euo pipefail
# shellcheck source=tools/landed.sh
source "$(dirname "$0")/landed.sh"

dry=0
into=()
while [ $# -gt 1 ]; do
	case "$1" in
		--dry-run) dry=1; shift ;;
		--into) into+=("$2"); shift 2 ;;
		*) break ;;
	esac
done
if [ $# -ne 1 ]; then
	echo "Usage: bash tools/worktree-done.sh [--dry-run] [--into <ref>]... <worktree>" >&2
	exit 2
fi
[ ${#into[@]} -gt 0 ] || into=(origin/main)
docker="${CBUILD_DOCKER:-docker}"
home="${WP_ENV_HOME:-$HOME/.wp-env}"

if ! git -C "$1" rev-parse --is-inside-work-tree > /dev/null 2>&1; then
	echo "Refused: $1 is not a git checkout." >&2
	exit 1
fi
path="$(cd "$1" && pwd -P)"
# The path as given too: a site may mount it through a symbolic link, as macOS's /var is /private/var.
shown="$(cd "$1" && pwd -L)"
common="$(cd "$(git -C "$path" rev-parse --git-common-dir)" && pwd -P)"
if [ "$(cd "$(git -C "$path" rev-parse --absolute-git-dir)" && pwd -P)" = "$common" ]; then
	echo "Refused: $path is the main checkout, not a worktree." >&2
	exit 1
fi
if [ -n "$(git -C "$path" status --porcelain)" ]; then
	echo "Refused: $path has changes. Commit or drop them first." >&2
	exit 1
fi
branch="$(git -C "$path" rev-parse --abbrev-ref HEAD)"
missing="$(unlanded "$path" HEAD "${into[@]}" | sed 's/^/  /')"
if [ -n "$missing" ]; then
	printf 'Refused: %s has commits on none of %s:\n%s\n' "$path" "${into[*]}" "$missing" >&2
	exit 1
fi

sites=()
if [ -d "$home" ]; then
	for site in "$home"/wp-env-*; do
		[ -f "$site/docker-compose.yml" ] || continue
		if grep -qF -e "${path}:" -e "${path}/" -e "${shown}:" -e "${shown}/" "$site/docker-compose.yml"; then
			sites+=("$site")
		fi
	done
fi

say() { if [ "$dry" = 1 ]; then echo "Would $1: $2"; else echo "Done, $1: $2"; fi; }
for site in ${sites[@]+"${sites[@]}"}; do
	name="$(basename "$site")"
	say "remove wp-env site" "$name"
	if [ "$dry" = 0 ]; then
		"$docker" compose -p "$name" -f "$site/docker-compose.yml" down --volumes --remove-orphans --rmi local > /dev/null 2>&1 || true
		rm -rf -- "$site"
	fi
done
say "remove worktree" "$path"
# A detached worktree has no branch, and main is never deleted, whatever worktree held it (D-2724).
case "$branch" in
	HEAD) echo "No branch to delete: ${path} is detached." ;;
	main) echo "Kept: the branch main." ;;
	# With the commit it was at: the branch is deleted whether or not git counts it merged, as a cherry-picked one is
	# not, and `git branch <name> <commit>` brings it back (CI-5, D-2865).
	*) say "delete branch" "$branch (was $(git -C "$path" rev-parse --short HEAD))" ;;
esac
if [ "$dry" = 0 ]; then
	clear_acls "$path"
	git --git-dir="$common" worktree remove "$path"
	case "$branch" in
		HEAD | main) ;;
		*) git --git-dir="$common" branch -D -q "$branch" ;;
	esac
fi
