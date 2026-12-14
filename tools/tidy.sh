#!/usr/bin/env bash
# What has built up on this machine, as a report (D-2722). It deletes nothing: each line says what to run.
#
#   bash tools/tidy.sh --report [--milestone <ref>]
#
# - Each worktree, and whether its commits have all landed on origin/main or the milestone's branch (worktree-done.sh's
#   own check, in a dry run), with the command that removes it.
# - Each local branch with commits on neither, by subject as worktree-done.sh counts them.
# - This project's wp-env sites whose checkout is gone, with their containers and volumes. A site is this project's
#   only when its docker-compose.yml, in wp-env's home, mounts a folder at the plugin's own path, and the site's name is
#   wp-env-<that folder's name>-: another project's sites, a site named for another folder, and volumes with no such
#   site (wp-env's older hash-named ones among them) are never listed.
# - The branch the main checkout is on, when it isn't main.
# - This user's shells sleeping in a loop for over an hour, a wait that may never end (D-2777): their age and what
#   they wait on. Nothing is stopped; ps is $CBUILD_PS when set.
# - The free disk.
#
# The milestone's branch is --milestone, or else origin's newest m<n>-* branch when there is one alone. Docker is
# $CBUILD_DOCKER and wp-env's home $WP_ENV_HOME, as in worktree-done.sh; Docker is only asked to list. Run it from any
# checkout of the repository.
set -euo pipefail
here="$(cd "$(dirname "$0")" && pwd -P)"
# shellcheck source=tools/landed.sh
source "$here/landed.sh"

usage() {
	echo "Usage: bash tools/tidy.sh --report [--milestone <ref>]" >&2
	exit 2
}
report=0
milestone=''
while [ $# -gt 0 ]; do
	case "$1" in
		--report) report=1; shift ;;
		--milestone) [ $# -ge 2 ] || usage; milestone="$2"; shift 2 ;;
		*) usage ;;
	esac
done
[ "$report" = 1 ] || usage
docker="${CBUILD_DOCKER:-docker}"
home="${WP_ENV_HOME:-$HOME/.wp-env}"
plugin_folder=/var/www/html/wp-content/plugins/creative-skateboard-builder

if [ -z "$milestone" ]; then
	newest="$(git for-each-ref --format='%(refname:short)' 'refs/remotes/origin/m[0-9]*-*' | sed -n 's|^origin/m\([0-9]*\)-.*|\1 &|p' | sort -n | awk '{ n[$1]++; last = $1; ref[$1] = $2 } END { if (last != "" && n[last] == 1) print ref[last] }')"
	milestone="$newest"
fi
into=(origin/main)
if [ -n "$milestone" ]; then
	git rev-parse -q --verify "${milestone}^{commit}" > /dev/null || { echo "tidy: no ref ${milestone}." >&2; exit 2; }
	into+=("$milestone")
fi
main="$(main_checkout .)"

echo "== Worktrees (landed: every commit on ${into[*]})"
git worktree list --porcelain | sed -n 's/^worktree //p' | while IFS= read -r tree; do
	[ "$tree" != "$main" ] || continue
	if [ ! -d "$tree" ]; then
		echo "  ${tree}: gone; git worktree prune drops it"
		continue
	fi
	args=()
	for ref in "${into[@]}"; do args+=(--into "$ref"); done
	if out="$(bash "$here/worktree-done.sh" --dry-run "${args[@]}" "$tree" 2>&1)"; then
		echo "  ${tree}: landed; bash tools/worktree-done.sh ${args[*]} ${tree}"
	elif grep -q 'has changes' <<< "$out"; then
		echo "  ${tree}: has changes"
	elif grep -q 'has commits on none of' <<< "$out"; then
		echo "  ${tree}: not landed, $(grep -c '^  ' <<< "$out" || true) commit(s)"
	else
		# Any other refusal, in worktree-done's own words: it is not work that has not landed (ALL-N-14, D-2865).
		echo "  ${tree}: $(sed -n 1p <<< "$out")"
	fi
done

echo "== Local branches with commits on none of ${into[*]}"
found=0
while IFS= read -r branch; do
	[ "$branch" != main ] || continue
	[ "$branch" != "${milestone#origin/}" ] || continue
	count="$(unlanded . "refs/heads/${branch}" "${into[@]}" | grep -c . || true)"
	if [ "$count" -gt 0 ]; then
		echo "  ${branch}: ${count} commit(s)"
		found=1
	fi
done < <(git for-each-ref --format='%(refname:short)' refs/heads)
[ "$found" = 1 ] || echo "  None."

echo "== This project's wp-env sites whose checkout is gone"
containers="$("$docker" ps -a --format '{{.Label "com.docker.compose.project"}}|{{.Names}}' 2> /dev/null || true)"
volumes="$("$docker" volume ls --format '{{.Label "com.docker.compose.project"}}|{{.Name}}' 2> /dev/null || true)"
found=0
for site in "$home"/wp-env-*; do
	[ -f "$site/docker-compose.yml" ] || continue
	name="$(basename "$site")"
	mount="$(sed -n "s|^[[:space:]]*-\{0,1\}[[:space:]]*'\{0,1\}\(/[^:']*\):${plugin_folder}'\{0,1\}[[:space:]]*$|\1|p" "$site/docker-compose.yml" | sed -n 1p)"
	[ -n "$mount" ] || continue
	case "$name" in "wp-env-$(basename "$mount")-"*) ;; *) continue ;; esac
	[ ! -d "$mount" ] || continue
	found=1
	echo "  ${name}: mounts ${mount}, which is gone; remove it with its containers and volumes:"
	echo "    docker compose -p ${name} -f ${site}/docker-compose.yml down --volumes --remove-orphans --rmi local && rm -rf ${site}"
	awk -F'|' -v p="$name" '$1 == p { print "    container " $2 }' <<< "$containers"
	awk -F'|' -v p="$name" '$1 == p { print "    volume " $2 }' <<< "$volumes"
done
[ "$found" = 1 ] || echo "  None."

echo "== The main checkout"
on="$(git -C "$main" rev-parse --abbrev-ref HEAD)"
if [ "$on" = main ]; then
	echo "  The main checkout, ${main}, is on main."
else
	echo "  The main checkout, ${main}, is on ${on}, not main. After the release: bash tools/release-tidy.sh <tag>"
fi

echo "== This user's shells sleeping in a loop for over an hour"
# A shell (bash, zsh, sh, dash or ksh, a login shell's -zsh among them) whose command line holds an until, while or
# for loop with a sleep in it, older than an hour by ps's etime ([[dd-]hh:]mm:ss): the age, and the line from the
# loop on, cut to 100 characters. ps is only asked to list; nothing is stopped (D-2777).
{ "${CBUILD_PS:-ps}" -U "$(id -u)" -o pid=,etime=,command= 2> /dev/null || true; } | awk '
	{
		pid = $1; t = $2; cmd = $0
		sub(/^[ \t]*[0-9]+[ \t]+[0-9:-]+[ \t]+/, "", cmd)
		shell = $3; sub(/^.*\//, "", shell); sub(/^-/, "", shell)
		if (shell !~ /^(bash|zsh|sh|dash|ksh)$/) next
		if (!match(cmd, /(^|[^[:alnum:]_-])(until|while|for)[ \t]/)) next
		loop = substr(cmd, RSTART); sub(/^[^a-z]/, "", loop)
		if (loop !~ /(^|[^[:alnum:]_-])do([ \t]|$)/ || loop !~ /(^|[^[:alnum:]_-])sleep[ \t]/) next
		days = 0
		if (index(t, "-")) { days = substr(t, 1, index(t, "-") - 1) + 0; t = substr(t, index(t, "-") + 1) }
		n = split(t, part, ":")
		hours = (n == 3) ? part[1] + 0 : 0
		minutes = part[n - 1] + 0
		if (days == 0 && hours == 0) next
		age = days > 0 ? days "d " hours "h" : hours "h " minutes "m"
		print "  pid " pid ", " age ": " substr(loop, 1, 100)
		found = 1
	}
	END { if (!found) print "  None." }'

kb="$(df -Pk "$main" | awk 'NR == 2 { print $4 }')"
echo "Free disk: $(( kb / 1024 / 1024 )) GB"
