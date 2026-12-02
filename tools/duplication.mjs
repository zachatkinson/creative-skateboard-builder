// The duplication gate (D-895, D-1033, D-1103): jscpd in weak mode, comments left out, over the plugin's PHP, its
// templates and the builder's and the admin's TypeScript and styles, the generated types left out. It fails on any
// clone that is not in tools/duplication-baseline.json, naming it, on a baseline clone that is gone, so the list is
// cut down as each is removed and never grows back, and on a baseline clone with no reason beside it. A clone is
// known by its two files and its length, not its lines, so an edit above it does not count as a new clone.
//
//   node tools/duplication.mjs            the gate
//   node tools/duplication.mjs --update   rewrites the baseline, keeping each reason: only after a clone is removed,
//                                         never to let one in
import { execFileSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, relative } from 'node:path';

const baselineFile = 'tools/duplication-baseline.json';
const out = mkdtempSync( join( tmpdir(), 'cbuild-jscpd-' ) );
let report;
try {
	execFileSync(
		'npx',
		[
			'--no-install',
			'jscpd',
			'src',
			'assets/src',
			'templates',
			'--ignore',
			'**/assets/src/types/**',
			'--mode',
			'weak',
			'--min-tokens',
			'70',
			'--reporters',
			'json',
			'--output',
			out,
			'--absolute',
			'--silent',
		],
		{ stdio: [ 'ignore', 'ignore', 'inherit' ] }
	);
	report = JSON.parse(
		readFileSync( join( out, 'jscpd-report.json' ), 'utf8' )
	);
} finally {
	rmSync( out, { recursive: true, force: true } );
}

const file = ( side ) => relative( process.cwd(), side.name );
const key = ( clone ) =>
	[ file( clone.firstFile ), file( clone.secondFile ) ]
		.sort()
		.join( ' <-> ' ) + ` (${ clone.lines } lines)`;
const found = report.duplicates.map( key ).sort();
const where = new Map(
	report.duplicates.map( ( clone ) => [
		key( clone ),
		`${ file( clone.firstFile ) }:${ clone.firstFile.start } and ${ file( clone.secondFile ) }:${ clone.secondFile.start }`,
	] )
);

const kept = JSON.parse( readFileSync( baselineFile, 'utf8' ) );
const reasons = kept.reasons ?? {};

if ( process.argv.includes( '--update' ) ) {
	writeFileSync(
		baselineFile,
		JSON.stringify(
			{
				clones: found,
				reasons: Object.fromEntries(
					found
						.filter( ( clone ) => clone in reasons )
						.map( ( clone ) => [ clone, reasons[ clone ] ] )
				),
			},
			null,
			'\t'
		) + '\n'
	);
	console.log( `Duplication: the baseline holds ${ found.length } clones.` );
	process.exit( 0 );
}

const baseline = kept.clones;
const unexplained = [ ...new Set( baseline ) ].filter(
	( clone ) => '' === String( reasons[ clone ] ?? '' ).trim()
);
const remaining = [ ...baseline ];
const added = [];
for ( const clone of found ) {
	const index = remaining.indexOf( clone );
	if ( index === -1 ) {
		added.push( clone );
	} else {
		remaining.splice( index, 1 );
	}
}
for ( const clone of added ) {
	console.error(
		`New clone: ${ where.get( clone ) } (${ clone.split( ' (' )[ 1 ] }. Make it one piece of code.`
	);
}
for ( const clone of remaining ) {
	console.error(
		`Gone from the code: ${ clone }. Run node tools/duplication.mjs --update so it cannot come back.`
	);
}
for ( const clone of unexplained ) {
	console.error(
		`No reason in the baseline for: ${ clone }. Say why it stays, and which item cuts it.`
	);
}
const total = report.statistics.total;
const summary = `${ found.length } clones, ${ total.percentage.toFixed( 2 ) } % of ${ total.lines } lines (weak mode)`;
if ( added.length > 0 || remaining.length > 0 || unexplained.length > 0 ) {
	console.error(
		`Duplication: ${ summary }, against ${ baseline.length } in the baseline.`
	);
	process.exit( 1 );
}
console.log( `Duplication: ${ summary }, as the baseline.` );
