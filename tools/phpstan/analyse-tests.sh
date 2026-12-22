#!/usr/bin/env bash
# The tests' own analysis (gate 56, D-4020): PHPStan at level 0 on the integration side (tests/Integration,
# tests/Support and tests/Benchmark, phpstan-tests.neon, on PHPUnit 9.6 from tools/integration/) and on tests/Unit
# (phpstan-tests-unit.neon, on PHPUnit 13), side by side, each through tools/phpstan/analyse.sh. It refuses, with no
# site, what wave 3's merged lanes first met in CI's integration legs: a method overriding its parent's or a trait's
# against PHP's rules (static against non-static, a narrower visibility), a class a lost use line leaves unknown, and a
# variable never set.
#   analyse-tests.sh [<root>]: <root>'s tests/, the plugin's by default. Another root (tools/gates-selftest.sh's snippets)
#   is read with the plugin's configs and its own result cache, under <root>/tmp.
set -uo pipefail
here="$(cd "$(dirname "$0")/../.." && pwd)"
root="$(cd "${1:-$here}" && pwd)"
cd "$here" || exit 1
bash tools/integration-install.sh || { echo "The tests' analysis: PHPUnit 9.6 could not be installed under tools/integration/." >&2; exit 1; }
out="$(mktemp -d)"
trap 'rm -rf "$out"' EXIT
# <side> <config> <memory> <folder…>: the folders of the side that the root has, read with its config.
side() {
	local name="$1" config="$2" memory="$3" dirs=() dir
	shift 3
	for dir in "$@"; do
		if [ -d "$root/tests/$dir" ]; then dirs+=("$root/tests/$dir"); fi
	done
	[ ${#dirs[@]} -gt 0 ] || return 0
	if [ "$root" != "$here" ]; then
		mkdir -p "$root/tmp"
		{
			# The plugin's ignored errors name the plugin's files, which another root's need not have.
			printf 'includes:\n    - %s\nparameters:\n    tmpDir: %s\n    reportUnmatchedIgnoredErrors: false\n    paths!:\n' "$here/$config" "$root/tmp/phpstan-$name"
			printf '        - %s\n' "${dirs[@]}"
		} > "$root/tmp/phpstan-$name.neon"
		config="$root/tmp/phpstan-$name.neon"
	fi
	# Wide enough that each finding's message is one line.
	COLUMNS=240 bash tools/phpstan/analyse.sh --configuration="$config" --memory-limit="$memory" --no-progress > "$out/$name.log" 2>&1
}
side integration phpstan-tests.neon 2G Integration Support Benchmark &
integration=$!
side unit phpstan-tests-unit.neon 3G Unit &
unit=$!
status=0
wait "$integration" || status=1
wait "$unit" || status=1
if [ "$status" -ne 0 ]; then
	# The report alone: PHPStan's own lines on reading the errors are for its readers, not for this one.
	for log in "$out"/*.log; do
		[ -f "$log" ] || continue
		awk '/^Instructions for interpreting errors/ { skip = 1 } skip && /^ *-+ +-+/ { skip = 0 } !skip' "$log"
	done
fi
exit "$status"
