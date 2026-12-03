#!/usr/bin/env bash
# The full project set on this Mac's lanes (G1, D-1538): the browser projects `verify.sh --full` leaves to CI, the visual
# snapshots and the update, split over the lanes given, as `--split` splits chromium-phone (D-570). CI runs the full set
# on every push (D-1660); this is for reproducing a failure of it here, or for a run before CI when one is wanted.
#
#   bash tools/full-set.sh [--dry-run] [<lane>:<checkout>…]
#
# This checkout runs in its own lane (CBUILD_PORT's, 1 unset); each <lane>:<checkout> is another lane's clean checkout
# of this repository, which is moved to this commit. The items, in this order, go to the lanes in turn, and each lane
# runs its own in order, so the visual run and the update, which reset or change their site, come last in theirs:
#
#   webkit-desktop, webkit-phone, webkit-tablet          one Playwright run
#   firefox-desktop, firefox-phone, firefox-tablet       one Playwright run
#   chromium-tablet, no-js, fr-ca, rtl                   one Playwright run
#   bash tools/visual.sh                                 the snapshots, in Playwright's Linux image
#   npm run upgrade                                      the update from the newest release
#
# chromium-desktop and chromium-phone are --full's: run `bash tools/verify.sh --full` too for the whole set. Each lane's sites must be
# up. A checkout installs its packages when a lock file changed since its last /verify (verify.sh's mark) and builds
# once. Each lane's output is in tmp/full-set-<lane>.log here; the run passes only if every lane does, and a failed
# lane's last lines are printed with its log's path. --dry-run prints the plan and runs nothing.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh

dry=0
if [ "${1:-}" = --dry-run ]; then
	dry=1
	shift
fi
case "$CBUILD_PORT" in
	8898) here=1 ;;
	8900) here=2 ;;
	8902) here=3 ;;
	*) echo "full-set: CBUILD_PORT ${CBUILD_PORT} is no lane's. Run it in one: bash tools/lane.sh <n> bash tools/full-set.sh …" >&2; exit 2 ;;
esac
lanes=("$here")
dirs=("$PWD")
for arg in "$@"; do
	lane="${arg%%:*}"
	dir="${arg#*:}"
	case "$lane" in 1 | 2 | 3) ;; *) echo "full-set: '${arg}' is not <lane>:<checkout>, its lane 1, 2 or 3." >&2; exit 2 ;; esac
	if [ "$arg" = "$lane" ] || { [ ! -d "$dir/.git" ] && [ ! -f "$dir/.git" ]; }; then
		echo "full-set: '${arg}' names no checkout." >&2
		exit 2
	fi
	if [ "$(cd "$dir" && pwd)" = "$PWD" ]; then
		echo "full-set: '${arg}' is this checkout, which runs in lane ${here}." >&2
		exit 2
	fi
	for taken in "${lanes[@]}"; do
		[ "$taken" != "$lane" ] || { echo "full-set: lane ${lane} is given twice." >&2; exit 2; }
	done
	lanes+=("$lane")
	dirs+=("$(cd "$dir" && pwd)")
done

items=(
	'npx playwright test --project=webkit-desktop --project=webkit-phone --project=webkit-tablet'
	'npx playwright test --project=firefox-desktop --project=firefox-phone --project=firefox-tablet'
	'npx playwright test --project=chromium-tablet --project=no-js --project=fr-ca --project=rtl'
	'bash tools/visual.sh'
	'npm run upgrade'
)
plan=()
for i in "${!lanes[@]}"; do plan[i]=''; done
for i in "${!items[@]}"; do
	n=$((i % ${#lanes[@]}))
	plan[n]="${plan[n]:+${plan[n]} && }${items[i]}"
done

commit="$(git rev-parse HEAD)"
echo "The full project set at ${commit:0:8}, on ${#lanes[@]} lane(s):"
for i in "${!lanes[@]}"; do
	echo "  lane ${lanes[i]} (${dirs[i]}): ${plan[i]}"
done
[ "$dry" -eq 0 ] || exit 0

# Every checkout stands on this commit, so the others must be clean, and so must this one: a lane elsewhere sees only
# what is committed.
for i in "${!lanes[@]}"; do
	if [ -n "$(git -C "${dirs[i]}" status --porcelain)" ]; then
		echo "full-set: ${dirs[i]} has changes. Every lane runs the commit, so commit or remove them first." >&2
		exit 1
	fi
done
for i in "${!lanes[@]}"; do
	[ "$i" -eq 0 ] || git -C "${dirs[i]}" checkout -q --detach "$commit"
done

mkdir -p tmp
pids=()
logs=()
for i in "${!lanes[@]}"; do
	log="$PWD/tmp/full-set-${lanes[i]}.log"
	logs+=("$log")
	# shellcheck disable=SC2016 # expanded by the lane's bash
	(
		cd "${dirs[i]}" && exec bash tools/lane.sh "${lanes[i]}" bash -c '
			set -euo pipefail
			curl -sf "http://localhost:${CBUILD_PORT}/" > /dev/null || { echo "FAILED: the browser site on :${CBUILD_PORT} is down. Start it (npm run env:start, in this lane)."; exit 1; }
			locks="$(cat composer.lock package-lock.json | shasum | cut -d" " -f1)"
			if [ "$(cat tmp/verify-locks 2> /dev/null)" != "$locks" ]; then
				composer install --no-interaction
				npm ci
				mkdir -p tmp && echo "$locks" > tmp/verify-locks
			fi
			npm run build
			export CBUILD_BUILT=1
			'"${plan[i]}"
	) > "$log" 2>&1 &
	pids+=($!)
	echo "lane ${lanes[i]}: started (${log})"
done
failed=0
for i in "${!lanes[@]}"; do
	if wait "${pids[i]}"; then
		echo "lane ${lanes[i]}: passed"
	else
		echo "-- the last ${CBUILD_VERIFY_TAIL:-60} lines of ${logs[i]}:"
		tail -n "${CBUILD_VERIFY_TAIL:-60}" "${logs[i]}"
		echo "FAILED: lane ${lanes[i]} (${plan[i]}; its whole output: ${logs[i]})"
		failed=1
	fi
done
[ "$failed" -eq 0 ] || exit 1
echo "FULL SET PASSED at ${commit:0:8} (chromium-desktop and chromium-phone are bash tools/verify.sh --full's)."
