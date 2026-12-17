#!/usr/bin/env bash
# tools/upgrade.sh in a checkout with no vendor/ (D-3695): it stops at once, naming vendor/ and `composer install` as the
# plugin's own notice does, in place of failing later at keep.php's first call with "Class ...\Plugin not found".
# It runs in a copy of the script alone, so nothing it would start is there to start.
set -euo pipefail
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"

mkdir -p "$work/tree/tools"
cp tools/upgrade.sh "$work/tree/tools/"
code=0
( cd "$work/tree" && bash tools/upgrade.sh ) > "$work/out" 2>&1 || code=$?
check "a checkout with no vendor/ is refused" "[ '$code' = 1 ]"
check "the line names vendor/ and composer install" "grep -qx 'upgrade: vendor/ is missing: run \"composer install\" first.' '$work/out'"
check "and nothing else runs first" "[ \"\$(wc -l < '$work/out' | tr -d ' ')\" = 1 ]"

if [ "$fail" -ne 0 ]; then
	echo "Upgrade vendor selftest: FAILED"
	exit 1
fi
echo "Upgrade vendor selftest: every case holds."
