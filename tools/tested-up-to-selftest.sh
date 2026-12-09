#!/usr/bin/env bash
# tools/tested-up-to.sh (pipeline item 8, D-2607): readme.txt's "Tested up to" against WordPress's newest release and
# its betas and release candidates, read here from stand-in answers of api.wordpress.org's version check
# (CBUILD_VERSION_CHECK, a folder of the answers) and a stand-in readme (CBUILD_README):
# - a readme on the newest release, with no newer beta or candidate, passes;
# - a newer release fails, naming it and what to move;
# - a newer release candidate or beta fails too, so the move is planned before the release turns Plugin Check red;
# - a newer point release of the same major passes, as "Tested up to" names major and minor alone;
# - an answer that can't be read fails, saying so, never passes for want of one;
# - the canary runs it, and no other workflow does.
set -euo pipefail
cd "$(dirname "$0")/.."
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
# answers <stable versions> -- <beta channel versions>: the two answers as the version check gives its offers.
answers() {
	local stable=() beta=() into=stable v
	for v in "$@"; do
		if [ "$v" = -- ]; then into=beta; continue; fi
		if [ "$into" = stable ]; then stable+=("$v"); else beta+=("$v"); fi
	done
	mkdir -p "$work/answers"
	printf '%s\n' "${stable[@]}" | jq -R '{response: "upgrade", version: .}' | jq -s '{offers: .}' > "$work/answers/stable.json"
	if [ "${#beta[@]}" -gt 0 ]; then
		printf '%s\n' "${beta[@]}" | jq -R '{response: (if test("-") then "development" else "upgrade" end), version: .}' | jq -s '{offers: .}' > "$work/answers/beta.json"
	else
		cp "$work/answers/stable.json" "$work/answers/beta.json"
	fi
}
# run <tested>: the check on a readme that says it, in $code and $work/out.
run() {
	printf '=== Creative Skateboard Builder ===\nRequires at least: 7.0\nTested up to: %s\nStable tag: 1.10.0\n' "$1" > "$work/readme.txt"
	set +e
	CBUILD_README="$work/readme.txt" CBUILD_VERSION_CHECK="$work/answers" bash tools/tested-up-to.sh > "$work/out" 2>&1
	# shellcheck disable=SC2034 # read by check's eval.
	code=$?
	set -e
}

answers 7.2 7.1.5
run 7.2
check "a readme on the newest release passes" '[ "$code" = 0 ] && grep -q "7.2" "$work/out"'
answers 7.2.1 7.1.6
run 7.2
check "a newer point release of the same major passes" '[ "$code" = 0 ]'
answers 7.3 7.2.1
run 7.2
check "a newer release fails, naming it" '[ "$code" = 1 ] && grep -q "WordPress 7.3 is out" "$work/out" && grep -q "Tested up to: 7.2" "$work/out"'
answers 7.2.1 -- 7.3-RC1 7.2.1
run 7.2
check "a newer release candidate fails, so the move is planned" '[ "$code" = 1 ] && grep -q "7.3-RC1" "$work/out"'
answers 7.2.1 -- 7.3-beta2
run 7.2
check "a newer beta fails the same way" '[ "$code" = 1 ] && grep -q "7.3-beta2" "$work/out"'
answers 7.2.1 -- 7.2-RC2
run 7.2
check "a candidate of the release already tested passes" '[ "$code" = 0 ]'
answers 7.3 -- 7.3-RC1
run 7.3
check "a readme already on the candidate's version passes" '[ "$code" = 0 ]'
printf 'not json' > "$work/answers/stable.json"
run 7.2
check "an answer that can't be read fails, saying so" '[ "$code" = 2 ] && grep -q "could not read" "$work/out"'
answers 7.2
printf '=== x ===\nStable tag: 1.0.0\n' > "$work/readme.txt"
set +e
CBUILD_README="$work/readme.txt" CBUILD_VERSION_CHECK="$work/answers" bash tools/tested-up-to.sh > "$work/out" 2>&1
# shellcheck disable=SC2034 # read by check's eval.
code=$?
set -e
check "a readme with no Tested up to line fails" '[ "$code" = 2 ]'
check "the canary runs it" 'grep -q "bash tools/tested-up-to.sh" .github/workflows/canary.yml'
check "and no other workflow, so a pull request is never held by a WordPress release" '[ "$(grep -l "tested-up-to.sh" .github/workflows/*.yml | wc -l | tr -d " ")" = 1 ]'

[ "$fail" -eq 0 ] && echo "tested-up-to.sh: every case holds." || exit 1
