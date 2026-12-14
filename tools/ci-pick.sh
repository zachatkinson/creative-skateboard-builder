#!/usr/bin/env bash
# The matrices a CI run gives its legs, its browser groups and its browser parts, narrowed for a manual run of one job
# (D-1082, D-1479). CI's scope job runs it in a step that holds no token, after the step that builds the lists.
#
#   EVENT=<event> JOB=<job> PART=<text> FULL=<true|false> BROWSERS=<every|two> HEAVY=<true|false> LEGS=<json> \
#     BROWSER_GROUPS=<json> PARTS=<json> bash tools/ci-pick.sh
#
# It prints `legs=<json>`, `groups=<json>` and `parts=<json>` for $GITHUB_OUTPUT. On any event but workflow_dispatch
# the lists pass through. A manual run names one job (`gh workflow run ci.yml --ref <branch> -f job=<job>
# [-f part=<text>]`); with `part`, the integration job keeps only the legs whose name holds the text, and the browsers
# job the groups and the parts whose name does. A part that matches nothing fails, naming the ones there are, as does a
# part given to a job with no matrix.
#
# It prints `marker=<true|false>` too: whether the run leaves the passed-code marker (D-188). Only a run that does all of
# it does: a full run (FULL) with every browser project (BROWSERS) whose legs ran (HEAVY), on a push, a pull request, or
# a manual run of every job (`-f job=all`), whole, with no part, in its full form (#342, D-3223). A manual run of one
# job leaves none, since one job proves nothing about the rest (D-1082). `job=all` with a part fails.
set -euo pipefail
event="${EVENT:-}"
job="${JOB:-}"
part="${PART:-}"
legs="${LEGS:-[]}"
groups="${BROWSER_GROUPS:-[]}"
parts="${PARTS:-[]}"
full="${FULL:-false}"
browsers="${BROWSERS:-}"
heavy="${HEAVY:-false}"

# kept <list> <field>: the entries whose <field> holds the part.
kept() { jq -c --arg part "$part" --arg field "$2" '[.[] | select(.[$field] | contains($part))]' <<< "$1"; }

# narrow <list> <field> <what>: the entries whose <field> holds the part, or a failure that lists them all.
narrow() {
	local found
	found="$(kept "$1" "$2")"
	if [ "$found" = '[]' ]; then
		echo "No ${3} holds \"${part}\". The ${3}s are:" >&2
		jq -r --arg field "$2" '.[] | "  " + .[$field]' <<< "$1" >&2
		exit 1
	fi
	printf '%s' "$found"
}

if [ "$event" = workflow_dispatch ]; then
	echo "A manual run of ${job}${part:+, the part holding \"${part}\"}." >&2
	if [ -n "$part" ]; then
		case "$job" in
			all)
				echo "A manual run of every job runs every job whole, as a ready pull request's run: run it without part." >&2
				exit 1
				;;
			integration) legs="$(narrow "$legs" name leg)" ;;
			browsers)
				# The groups by their check's name, the parts by theirs: one of the two must keep something.
				everything="$(jq -c --argjson parts "$parts" '[.[] | {part: .name}] + $parts' <<< "$groups")"
				narrow "$everything" part 'browser group or part' > /dev/null
				groups="$(kept "$groups" name)"
				parts="$(kept "$parts" part)"
				;;
			*)
				echo "The ${job} job has no legs or parts to choose from: run it without part." >&2
				exit 1
				;;
		esac
	fi
fi
echo "legs=$(jq -c . <<< "$legs")"
echo "groups=$(jq -c . <<< "$groups")"
echo "parts=$(jq -c . <<< "$parts")"
marker=false
if [ "$full" = true ] && [ "$browsers" = every ] && [ "$heavy" = true ] \
	&& { [ "$event" != workflow_dispatch ] || { [ "$job" = all ] && [ -z "$part" ]; }; }; then
	marker=true
fi
echo "marker=$marker"
