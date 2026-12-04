#!/usr/bin/env bash
# tools/phpstan/analyse.sh passes PHPStan's result through, and refuses a run that said nothing (D-1574).
set -euo pipefail
cd "$(dirname "$0")/../.."
stub="$(mktemp -d)"
trap 'rm -rf "$stub"' EXIT
printf '#!/usr/bin/env bash\necho " [OK] No errors"\n' > "$stub/ok.sh"
printf '#!/usr/bin/env bash\nexit 0\n' > "$stub/silent.sh"
printf '#!/usr/bin/env bash\necho " [ERROR] Found 1 error"\nexit 1\n' > "$stub/error.sh"
status=0
check() {
	local name="$1" want="$2" code=0
	CBUILD_PHPSTAN="bash $stub/$name.sh" bash tools/phpstan/analyse.sh > /dev/null 2>&1 || code=$?
	if [ "$code" -ne "$want" ]; then
		echo "FAILED: a run that $3 exits $code, not $want"; status=1
	else
		echo "ok: a run that $3 exits $want"
	fi
}
check ok 0 'says [OK] No errors'
check silent 1 'ends with code 0 and says nothing'
check error 1 'finds an error'
exit "$status"
