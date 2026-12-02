#!/usr/bin/env bash
# Sorts a run's failures into load and real (D-920): each failed test is run again alone, with one worker, five times.
# Five passes is "load": it failed beside other work and passes on its own, and the next step is a quiet rerun of the
# whole set (full-project-set-before-push), never a pass. Anything less is "real". It only reports: it never retries a
# test into passing, quarantines one or changes the report it read, and it exits non-zero whenever the report held a
# failure, whatever the labels.
#
#   bash tools/sort-failures.sh <report>
#
# <report> is a Playwright JSON report (`--reporter=json`) or a PHPUnit JUnit file (`--log-junit`). Each rerun is
# `npx playwright test <file>:<line> --project=<project> --workers=1 --retries=0` or
# `bash tools/integration.sh --filter '<class>::<method>'`, in the lane the caller runs it in.
# CBUILD_SORT_RERUN names another command for the reruns, given the kind and the test's id; the self-test uses it.
# CBUILD_SORT_TIMES sets how many runs, five by default.
set -euo pipefail
cd "$(dirname "$0")/.."

report="${1:-}"
if [ -z "$report" ] || [ ! -f "$report" ]; then
	echo "Usage: bash tools/sort-failures.sh <a Playwright JSON report or a PHPUnit JUnit file>" >&2
	exit 2
fi
times="${CBUILD_SORT_TIMES:-5}"

# One line a failed test: kind<TAB>id<TAB>its first failure line.
# The reader, written out first: bash 3.2, macOS's, misreads a heredoc with quotes inside `$( )`.
reader="$(mktemp)"
trap 'rm -f "$reader"' EXIT
cat > "$reader" << 'EOF'
const fs = require( 'node:fs' );
const text = fs.readFileSync( process.argv[ 2 ], 'utf8' );
const out = [];
const first = ( message ) =>
	String( message || '' )
		.replace( /\u001b\[[0-9;]*m/g, '' )
		.split( '\n' )
		.map( ( line ) => line.trim() )
		.find( ( line ) => line !== '' ) || '(no message)';
if ( text.trimStart().startsWith( '<' ) ) {
	// JUnit: a testcase holding a <failure> or an <error>.
	const cases = text.match( /<testcase\b[\s\S]*?(?:\/>|<\/testcase>)/g ) || [];
	for ( const item of cases ) {
		const bad = item.match( /<(failure|error)\b[^>]*?(?:message="([^"]*)")?[^>]*>([\s\S]*?)<\/\1>|<(failure|error)\b[^>]*?message="([^"]*)"[^>]*\/>/ );
		if ( ! bad ) continue;
		const name = ( item.match( /\bname="([^"]*)"/ ) || [] )[ 1 ] || '';
		const klass = ( item.match( /\bclass="([^"]*)"/ ) || [] )[ 1 ] || '';
		const short = klass.split( '\\' ).pop();
		out.push( [ 'phpunit', `${ short }::${ name }`, first( bad[ 2 ] || bad[ 5 ] || bad[ 3 ] ) ] );
	}
} else {
	// Playwright: every spec's test whose last result did not pass.
	const walk = ( suite ) => {
		for ( const spec of suite.specs || [] ) {
			for ( const test of spec.tests || [] ) {
				const results = test.results || [];
				const last = results[ results.length - 1 ];
				if ( ! last || [ 'passed', 'skipped' ].includes( last.status ) ) continue;
				const error = ( last.errors && last.errors[ 0 ] ) || last.error || {};
				out.push( [ 'playwright', `${ spec.file }:${ spec.line }@${ test.projectName }`, first( error.message ) ] );
			}
		}
		for ( const child of suite.suites || [] ) walk( child );
	};
	for ( const suite of JSON.parse( text ).suites || [] ) walk( suite );
}
for ( const row of out ) console.log( row.map( ( cell ) => cell.replace( /\t/g, ' ' ) ).join( '\t' ) );
EOF
failed="$(node "$reader" "$report")"

if [ -z "$failed" ]; then
	echo "The report holds no failure."
	exit 0
fi

rerun() { # kind, id
	if [ -n "${CBUILD_SORT_RERUN:-}" ]; then
		# shellcheck disable=SC2086 # a command and its words, as the caller wrote it
		${CBUILD_SORT_RERUN} "$1" "$2"
		return
	fi
	case "$1" in
		playwright) npx playwright test "${2%@*}" --project="${2##*@}" --workers=1 --retries=0 --reporter=line ;;
		phpunit) bash tools/integration.sh --filter "$2" ;;
	esac
}

printf '%s\t%s\t%s\t%s\n' "Label" "Runs" "Test" "First failure line"
real=0
load=0
while IFS="$(printf '\t')" read -r kind id line; do
	runs=""
	passed=0
	for _ in $(seq "$times"); do
		if rerun "$kind" "$id" > /dev/null 2>&1 < /dev/null; then
			runs="${runs}P"
			passed=$((passed + 1))
		else
			runs="${runs}F"
		fi
	done
	if [ "$passed" -eq "$times" ]; then label=load; load=$((load + 1)); else label=real; real=$((real + 1)); fi
	printf '%s\t%s\t%s\t%s\n' "$label" "$runs" "$id" "$line"
done <<< "$failed"
echo "${real} real, ${load} load. A load failure still stands: the next step is a quiet rerun of the whole set, not a pass."
exit 1
