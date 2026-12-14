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
# `bash tools/integration.sh --filter '<class>::<method>( with data set .*)?$'`, in the lane the caller runs it in. A
# rerun that ran no test counts as a failure.
# Each row names the open issue labelled `flaky` that holds the test, by its title, its method or its file and line, or
# says there is none to open (TEST-5, #327, D-3203): a flake is fixed or quarantined with an issue the same day.
# CBUILD_SORT_RERUN names another command for the reruns, given the kind and the test's id; the self-test uses it.
# CBUILD_SORT_TIMES sets how many runs, five by default.
# CBUILD_SORT_ISSUES names a JSON file of issues (number, title, body) in place of `gh issue list --label flaky`; the
# self-test uses it.
set -euo pipefail
cd "$(dirname "$0")/.."

report="${1:-}"
if [ -z "$report" ] || [ ! -f "$report" ]; then
	echo "Usage: bash tools/sort-failures.sh <a Playwright JSON report or a PHPUnit JUnit file>" >&2
	exit 2
fi
times="${CBUILD_SORT_TIMES:-5}"

# One line a failed test: kind<TAB>id<TAB>its first failure line<TAB>its name (a spec's title, or a method).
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
// An attribute's or an element's text, its entities read: JUnit writes a data set's quotes as &quot;.
const decoded = ( value ) =>
	String( value || '' )
		.replace( /&#x([0-9a-f]+);/gi, ( all, hex ) => String.fromCodePoint( parseInt( hex, 16 ) ) )
		.replace( /&#([0-9]+);/g, ( all, number ) => String.fromCodePoint( Number( number ) ) )
		.replace( /&quot;/g, '"' )
		.replace( /&apos;/g, "'" )
		.replace( /&lt;/g, '<' )
		.replace( /&gt;/g, '>' )
		.replace( /&amp;/g, '&' );
if ( text.trimStart().startsWith( '<' ) ) {
	// JUnit: a testcase holding a <failure> or an <error>. A data provider's case is named "method with data set …",
	// which PHPUnit's --filter does not match as written (it reads # and quotes its own way), so the test is its
	// class and method, listed once, and the data set's name goes with the failure's line (ALL-N-4, D-2863).
	const cases = text.match( /<testcase\b[\s\S]*?(?:\/>|<\/testcase>)/g ) || [];
	const seen = new Set();
	for ( const item of cases ) {
		const bad = item.match( /<(failure|error)\b[^>]*?(?:message="([^"]*)")?[^>]*>([\s\S]*?)<\/\1>|<(failure|error)\b[^>]*?message="([^"]*)"[^>]*\/>/ );
		if ( ! bad ) continue;
		const name = decoded( ( item.match( /\bname="([^"]*)"/ ) || [] )[ 1 ] );
		const klass = ( item.match( /\bclass="([^"]*)"/ ) || [] )[ 1 ] || '';
		const short = klass.split( '\\' ).pop();
		const at = name.indexOf( ' with data set ' );
		const method = at < 0 ? name : name.slice( 0, at );
		const set = at < 0 ? '' : `${ name.slice( at + 1 ) }: `;
		const id = `${ short }::${ method }`;
		if ( seen.has( id ) ) continue;
		seen.add( id );
		out.push( [ 'phpunit', id, set + first( decoded( bad[ 2 ] || bad[ 5 ] || bad[ 3 ] ) ), method ] );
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
				out.push( [ 'playwright', `${ spec.file }:${ spec.line }@${ test.projectName }`, first( error.message ), spec.title || '' ] );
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

# The open issues labelled flaky, as JSON, or nothing where GitHub can't be asked: each row then says so.
issues="$(mktemp)"
trap 'rm -f "$reader" "$issues"' EXIT
if [ -n "${CBUILD_SORT_ISSUES:-}" ]; then
	cp "$CBUILD_SORT_ISSUES" "$issues"
elif ! gh issue list --label flaky --state open --limit 200 --json number,title,body > "$issues" 2> /dev/null; then
	: > "$issues"
fi
# The issue a test's row names: by its spec's title or method, or its file and line, in an issue's title or body.
finder="$(mktemp)"
trap 'rm -f "$reader" "$issues" "$finder"' EXIT
cat > "$finder" << 'EOF'
const fs = require( 'node:fs' );
const [ , , file, id, name ] = process.argv;
const text = fs.readFileSync( file, 'utf8' ).trim();
if ( text === '' ) {
	console.log( 'unknown: GitHub not asked' );
	process.exit( 0 );
}
// The file and line, or the class and method, as an issue writes it: `builder.spec.ts:20` is not `builder.spec.ts:2049`.
const at = id.replace( /@.*$/, '' ).replace( /^.*\//, '' );
const written = new RegExp( `${ at.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) }(?![\\w])` );
const found = JSON.parse( text )
	.filter( ( issue ) => {
		const words = `${ issue.title }\n${ issue.body || '' }`;
		return ( name !== '' && words.includes( name ) ) || written.test( words );
	} )
	.map( ( issue ) => `#${ issue.number }` );
console.log( found.length ? found.join( ' ' ) : 'none: open one labelled flaky' );
EOF

rerun() { # kind, id
	if [ -n "${CBUILD_SORT_RERUN:-}" ]; then
		# shellcheck disable=SC2086 # a command and its words, as the caller wrote it
		${CBUILD_SORT_RERUN} "$1" "$2"
		return
	fi
	case "$1" in
		playwright) npx playwright test "${2%@*}" --project="${2##*@}" --workers=1 --retries=0 --reporter=line ;;
		# The method alone or with any of its data sets, and no other method whose name starts with its name.
		phpunit) bash tools/integration.sh --filter "${2}( with data set .*)?\$" ;;
	esac
}
# A rerun passes when its command does and it ran a test: PHPUnit exits 0 on "No tests executed!" (the integration
# suite sets no failOnEmptyTestSuite), which is a filter that matched nothing, never a pass (ALL-N-4, D-2863).
said="$(mktemp)"
trap 'rm -f "$reader" "$issues" "$finder" "$said"' EXIT
passes() { # kind, id
	rerun "$1" "$2" > "$said" 2>&1 < /dev/null || return 1
	! grep -q 'No tests executed' "$said"
}

printf '%s\t%s\t%s\t%s\t%s\n' "Label" "Runs" "Test" "Flaky issue" "First failure line"
real=0
load=0
while IFS="$(printf '\t')" read -r kind id line name; do
	runs=""
	passed=0
	for _ in $(seq "$times"); do
		if passes "$kind" "$id"; then
			runs="${runs}P"
			passed=$((passed + 1))
		else
			runs="${runs}F"
		fi
	done
	if [ "$passed" -eq "$times" ]; then label=load; load=$((load + 1)); else label=real; real=$((real + 1)); fi
	printf '%s\t%s\t%s\t%s\t%s\n' "$label" "$runs" "$id" "$(node "$finder" "$issues" "$id" "${name:-}")" "$line"
done <<< "$failed"
echo "${real} real, ${load} load. A load failure still stands: the next step is a quiet rerun of the whole set, not a pass."
exit 1
