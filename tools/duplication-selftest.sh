#!/usr/bin/env bash
# The duplication gate's ratchet, each refusal made to happen (the 1.11.0 baseline review, D-3468), and its file-head
# filter (D-3470). tools/duplication.mjs runs in a throwaway repository whose main branch is the base, on jscpd reports
# written here (CBUILD_DUPLICATION_REPORTS), so no jscpd run is needed:
# - a list that holds what the base's holds, and the clones found, passes;
# - a clone added to the list since the base fails, as does one admitted by a decision docs/DECISIONS.md lacks; one
#   admitted by a decision it holds passes;
# - a listed clone that grew fails; one that only got shorter passes;
# - --update refuses to list a new clone without --admit, and writes nothing; with --admit it lists it, the decision as
#   its reason, and the gate passes;
# - a clone that lies wholly in two files' heads (the docblock, namespace, use lines and class line) is no clone, and
#   one that reaches past a head still is.
# shellcheck disable=SC2034 # code, out and before are read by each case's condition, which check() evaluates.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
tools="$(cd "$(dirname "$0")" && pwd)"
work="$(cd "$(mktemp -d)" && pwd -P)"
trap 'rm -rf "$work"' EXIT
status=0
count=0
repo="$work/repo"
mkdir -p "$repo/tools" "$repo/docs" "$repo/src" "$work/reports"
cp "$tools/duplication.mjs" "$repo/tools/"
printf '# Decisions\n\n### D-9000 · A clone admitted · 2026-12-14\n' > "$repo/docs/DECISIONS.md"
# Two files whose first 12 lines are a head alone, and whose line 14 on is code.
for name in One Two; do
	{
		printf '<?php\n/**\n * A probe.\n *\n * @package Probe\n */\n\ndeclare( strict_types=1 );\n\nnamespace Probe;\n\nuse Probe\\Other;\n'
		printf 'final class %s {\n\tpublic function run(): int {\n\t\treturn 1;\n\t}\n}\n' "$name"
	} > "$repo/src/$name.php"
done

# list <file> <reason> <clone>...: a baseline of those clones, each with the reason.
list() {
	local path="$1" reason="$2"
	shift 2
	node -e '
		const [ path, reason, ...clones ] = process.argv.slice( 1 );
		require( "fs" ).writeFileSync( path, JSON.stringify( { clones, reasons: Object.fromEntries( clones.map( ( c ) => [ c, reason ] ) ) }, null, "\t" ) + "\n" );
	' "$repo/tools/$path" "$reason" "$@"
}
# found <scope file> <first> <second> <lines> [<start> <end>]...: jscpd's report of those clones, in src/.
found() {
	node -e '
		const [ out, dir, ...rest ] = process.argv.slice( 1 );
		const duplicates = [];
		for ( let at = 0; at < rest.length; at += 5 ) {
			const [ first, second, lines, start, end ] = rest.slice( at, at + 5 );
			const side = ( name ) => ( { name: `${ dir }/src/${ name }`, start: Number( start ), end: Number( end ) } );
			duplicates.push( { firstFile: side( first ), secondFile: side( second ), lines: Number( lines ) } );
		}
		require( "fs" ).writeFileSync( out, JSON.stringify( { duplicates, statistics: { total: { percentage: 1, lines: 100 } } } ) );
	' "$work/reports/$1.report.json" "$repo" "${@:2}"
}
gate() { ( cd "$repo" && CBUILD_DUPLICATION_REPORTS="$work/reports" CBUILD_DUPLICATION_BASE=main node tools/duplication.mjs "$@" ) 2>&1; }
check() {
	count=$((count + 1))
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; echo "$out"; status=1; fi
}

clone_ab='src/A.php <-> src/B.php (10 lines)'
list duplication-baseline.json 'The base keeps it.' "$clone_ab"
list duplication-tests-baseline.json 'The base keeps it.'
found duplication-baseline.json A.php B.php 10 20 30
found duplication-tests-baseline.json
(
	cd "$repo"
	git init -q -b main .
	git config user.email selftest@example.com
	git config user.name selftest
	git config commit.gpgsign false
	git add -A && git commit -qm base
	git switch -qc lane
) > /dev/null 2>&1

code=0; out="$(gate)" || code=$?
check "a list as the base's, and the clones found, passes" '[ "$code" -eq 0 ]'

clone_cd='src/C.php <-> src/D.php (9 lines)'
list duplication-baseline.json 'The base keeps it.' "$clone_ab" "$clone_cd"
found duplication-baseline.json A.php B.php 10 20 30 C.php D.php 9 20 29
code=0; out="$(gate)" || code=$?
check "a clone listed since the base, with no decision, is refused" '[ "$code" -ne 0 ] && grep -qF "Grown since the base: $clone_cd: listed since the base, with no decision that admits it." <<<"$out"'

node -e '
	const fs = require( "fs" ); const path = process.argv[ 1 ]; const kept = JSON.parse( fs.readFileSync( path ) );
	kept.reasons[ process.argv[ 2 ] ] = "Admitted by D-9999: a decision never written.";
	fs.writeFileSync( path, JSON.stringify( kept ) );
' "$repo/tools/duplication-baseline.json" "$clone_cd"
code=0; out="$(gate)" || code=$?
check "and so is one admitted by a decision docs/DECISIONS.md does not hold" '[ "$code" -ne 0 ] && grep -qF "admitted by D-9999, which docs/DECISIONS.md does not hold" <<<"$out"'
# Once the decisions are one file each (D-3780), a decision in docs/decisions/ admits a clone as the single file's did.
mkdir -p "$repo/docs/decisions"
printf -- '---\ndate: 2026-12-19\nrelease: 1.12.0\narea: "Area"\n---\n\n# D-9999 · A clone admitted, in its own file · 2026-12-19\n' > "$repo/docs/decisions/D-9999.md"
code=0; out="$(gate)" || code=$?
check "a clone admitted by a decision in its own file, in docs/decisions/, is not refused for its admission" '! grep -qF "admitted by D-9999" <<<"$out" && ! grep -qF "Grown since the base: $clone_cd" <<<"$out"'
rm -rf "$repo/docs/decisions"

node -e '
	const fs = require( "fs" ); const path = process.argv[ 1 ]; const kept = JSON.parse( fs.readFileSync( path ) );
	kept.reasons[ process.argv[ 2 ] ] = "Admitted by D-9000: see the decision.";
	fs.writeFileSync( path, JSON.stringify( kept ) );
' "$repo/tools/duplication-baseline.json" "$clone_cd"
code=0; out="$(gate)" || code=$?
check "one admitted by a decision it holds passes" '[ "$code" -eq 0 ]'

list duplication-baseline.json 'The base keeps it.' 'src/A.php <-> src/B.php (12 lines)'
found duplication-baseline.json A.php B.php 12 20 32
code=0; out="$(gate)" || code=$?
check "a listed clone that grew is refused" '[ "$code" -ne 0 ] && grep -qF "Grown since the base: src/A.php <-> src/B.php (12 lines)" <<<"$out"'

list duplication-baseline.json 'The base keeps it.' 'src/A.php <-> src/B.php (8 lines)'
found duplication-baseline.json A.php B.php 8 20 28
code=0; out="$(gate)" || code=$?
check "one that only got shorter passes" '[ "$code" -eq 0 ]'

list duplication-baseline.json 'The base keeps it.' "$clone_ab"
found duplication-baseline.json A.php B.php 10 20 30 C.php D.php 9 20 29
before="$(cat "$repo/tools/duplication-baseline.json")"
code=0; out="$(gate --update)" || code=$?
check "--update without --admit refuses a new clone and writes nothing" '[ "$code" -ne 0 ] && grep -qF "Not listed: $clone_cd." <<<"$out" && [ "$before" = "$(cat "$repo/tools/duplication-baseline.json")" ]'

code=0; out="$(gate --update --admit D-9000)" || code=$?
check "--update --admit lists it with the decision as its reason, and the gate then passes" '[ "$code" -eq 0 ] && grep -qF "\"$clone_cd\": \"Admitted by D-9000" "$repo/tools/duplication-baseline.json" && gate > /dev/null'

list duplication-baseline.json 'The base keeps it.' "$clone_ab"
found duplication-baseline.json A.php B.php 10 20 30 One.php Two.php 12 1 12
code=0; out="$(gate)" || code=$?
check "a clone wholly in two files' heads is no clone (D-3470)" '[ "$code" -eq 0 ]'
found duplication-baseline.json A.php B.php 10 20 30 One.php Two.php 14 1 14
code=0; out="$(gate)" || code=$?
check "and one that reaches past a head is still one" '[ "$code" -ne 0 ] && grep -qF "New clone: src/One.php:1 and src/Two.php:1 (14 lines)." <<<"$out"'

if [ "$status" -eq 0 ]; then echo "Duplication self-test: ${count} cases, each as the ratchet says."; fi
exit "$status"
