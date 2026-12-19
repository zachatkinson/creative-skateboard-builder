#!/usr/bin/env bash
# tools/i18n-translators.sh's cases, on make-pot output written here, so no site runs:
# - a placeholder with no translators comment fails, from a file and from standard input;
# - one msgid with different comments fails;
# - a string with no translatable content, and output with no warning, pass.
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck disable=SC2329 # check() calls it through eval.
gate() {
	bash "$here/i18n-translators.sh" "$@" > "$work/out" 2>&1
}

printf '%s\n' 'Plugin file detected.' 'Warning: The string "Slot: %s" contains placeholders but has no "translators:" comment to clarify their meaning. (src/Admin/BuildTab/Slots.php:97)' 'Success: POT file successfully generated.' > "$work/missing.log"
printf '%s\n' 'Warning: The string "%1$s: %2$s" has 6 different translator comments. (src/Admin/Form/Labelled.php:37)' > "$work/different.log"
printf '%s\n' 'Warning: Found string without translatable content. (src/Admin/BuildTab/Slots.php:321)' 'Success: POT file successfully generated.' > "$work/content.log"
printf '%s\n' 'Plugin file detected.' 'Success: POT file successfully generated.' > "$work/clean.log"

check 'a placeholder with no translators comment fails' '! gate "$work/missing.log" && grep -q "Slots.php:97" "$work/out"'
check 'and fails read from standard input' '! gate < "$work/missing.log" && grep -q "Slots.php:97" "$work/out"'
check 'one msgid with different comments fails' '! gate "$work/different.log" && grep -q "6 different translator comments" "$work/out"'
check 'a string with no translatable content passes' 'gate "$work/content.log" && grep -q "^Translators gate: clean.$" "$work/out"'
check 'output with no warning passes' 'gate "$work/clean.log"'
exit "$fail"
