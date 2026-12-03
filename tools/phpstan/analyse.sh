#!/usr/bin/env bash
# Runs PHPStan's analyse with the arguments given, and refuses a run that ends with no result (D-1574). A value in a
# config that PHPStan's restarted process cannot read (an unquoted `Class::method()` under `allowInMethods` did it)
# ended composer analyse with code 0 and no output at all, so every rule passed unread.
set -uo pipefail
cd "$(dirname "$0")/../.." || exit 1
read -ra phpstan <<<"${CBUILD_PHPSTAN:-vendor/bin/phpstan}"
out="$(mktemp)"
trap 'rm -f "$out"' EXIT
"${phpstan[@]}" analyse "$@" 2>&1 | tee "$out"
code="${PIPESTATUS[0]}"
if [ "$code" -eq 0 ] && ! grep -qF '[OK] No errors' "$out"; then
	echo "PHPStan ended with code 0 but said nothing of the files: the run did not happen. Look for a config value it could not read (D-1574)." >&2
	exit 1
fi
exit "$code"
