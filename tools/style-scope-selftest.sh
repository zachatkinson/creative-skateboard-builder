#!/usr/bin/env bash
# The block-scope gate of the builder's styles (tools/stylelint-block-scope.js, D-3746), each refusal made to happen on
# a throwaway partial and a throwaway map:
# - a rule that starts with its partial's block passes, with the shared `.cbuild` root and a `:where()` around it;
# - a rule that starts with another piece's class, or styles one, or a bare element, fails;
# - a class in `:has()` only conditions, so it does not count as styled;
# - a partial in the shared list is exempt, and one in neither list fails.
set -euo pipefail
tools="$(cd "$(dirname "$0")" && pwd)"
root="$(cd "$tools/.." && pwd)"
work="$(cd "$(mktemp -d)" && pwd -P)"
trap 'rm -rf "$work"' EXIT
status=0
count=0
printf '%s\n' '{"shared":["tokens"],"partials":{"bar":["cbuild-bar"],"card":["cbuild-card"]}}' > "$work/map.json"
printf '%s\n' "{\"plugins\":[\"$tools/stylelint-block-scope.js\"],\"customSyntax\":\"postcss-scss\",\"rules\":{\"cbuild/block-scope\":[true,{\"map\":\"$work/map.json\"}]}}" > "$work/config.json"
# lint <partial> <css>: the rule's verdict on a partial that holds the css, in `out` and `code`.
lint() {
	printf '%s\n' "$2" > "$work/_$1.scss"
	code=0
	out="$(cd "$root" && node_modules/.bin/stylelint --config "$work/config.json" "$work/_$1.scss" 2>&1)" || code=$?
}
check() {
	count=$((count + 1))
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; echo "$out"; status=1; fi
}

lint bar '.cbuild-bar { color: red; }
:where(.cbuild-bar__total) { color: red; }
.cbuild .cbuild-bar__total:hover { color: red; }
:root:has(.cbuild .cbuild-bar:not([hidden])) { color: red; }
.cbuild-bar .cbuild-button { color: red; }
.cbuild-bar__more { & > * { color: red; } }'
check "rules that start with the partial's block pass" '[ "$code" -eq 0 ]'

lint bar ':where(.cbuild-card__name) { color: red; }'
check "a rule that starts with another piece's class fails" '[ "$code" -ne 0 ] && grep -qF "begins with .cbuild-card__name" <<<"$out"'

lint bar '.cbuild-bar .cbuild-card__name { color: red; }'
check "a rule that styles another piece's class fails" '[ "$code" -ne 0 ] && grep -qF "styles .cbuild-card__name" <<<"$out"'

lint bar '.cbuild-bar:has(.cbuild-card) { color: red; }'
check "a class in :has() does not count as styled" '[ "$code" -eq 0 ]'

lint bar '.cbuild-bar { .cbuild-card__name { color: red; } }'
check "a nested rule is read as the selector it makes" '[ "$code" -ne 0 ] && grep -qF "styles .cbuild-card__name" <<<"$out"'

lint bar ':where(.cbuild) :where(input[type="radio"]) { color: red; }'
check "a bare element rule fails" '[ "$code" -ne 0 ] && grep -qF "names no block class" <<<"$out"'

lint tokens ':where(.cbuild-card__name) { color: red; } body { color: red; }'
check "a shared partial is exempt" '[ "$code" -eq 0 ]'

lint stray '.cbuild-bar { color: red; }'
check "a partial in neither list fails" '[ "$code" -ne 0 ] && grep -qF "is in neither the shared nor the partials list" <<<"$out"'

if [ "$status" -eq 0 ]; then echo "Style scope self-test: ${count} cases, each as the gate says."; fi
exit "$status"
