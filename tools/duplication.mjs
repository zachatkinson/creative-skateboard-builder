// The duplication gate (D-895, D-1033, D-1103): jscpd in weak mode, comments left out, over the plugin's PHP, its
// templates and the builder's and the admin's TypeScript and styles, the generated types left out. It fails on any
// clone that is not in tools/duplication-baseline.json, naming it, on a baseline clone that is gone, so the list is
// cut down as each is removed and never grows back, and on a baseline clone with no reason beside it. A clone is
// known by its two files and its length, not its lines, so an edit above it does not count as a new clone.
//
// A second scope reads the tests and the tools (ALL-J-5, ALL-K-1, D-2882), against a baseline of its own,
// tools/duplication-tests-baseline.json, which only shrinks in the same way: the fixtures, generated JSON and the
// browser tests' snapshots are data and left out. Its clones were there when the gate first read them, so the file
// holds one reason for them all and none beside each.
//
//   node tools/duplication.mjs            the gate, both scopes
//   node tools/duplication.mjs --update   rewrites each baseline, keeping each reason: only after a clone is removed,
//                                         never to let one in
import { execFileSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, relative } from 'node:path';

const scopes = [
	{
		name: 'the plugin',
		paths: [ 'src', 'assets/src', 'templates' ],
		ignore: '**/assets/src/types/**',
		baseline: 'tools/duplication-baseline.json',
		reasons: true,
	},
	{
		name: 'the tests and tools',
		paths: [ 'tests', 'tools' ],
		ignore: '**/tests/Fixtures/**,**/__snapshots__/**,**/vendor/**,**/node_modules/**,**/*.json',
		baseline: 'tools/duplication-tests-baseline.json',
		reasons: false,
	},
];

const file = ( side ) => relative( process.cwd(), side.name );
const key = ( clone ) =>
	[ file( clone.firstFile ), file( clone.secondFile ) ]
		.sort()
		.join( ' <-> ' ) + ` (${ clone.lines } lines)`;

// jscpd's report for a scope's paths.
const read = ( scope ) => {
	const out = mkdtempSync( join( tmpdir(), 'cbuild-jscpd-' ) );
	try {
		execFileSync(
			'npx',
			[
				'--no-install',
				'jscpd',
				...scope.paths,
				'--ignore',
				scope.ignore,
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
		return JSON.parse(
			readFileSync( join( out, 'jscpd-report.json' ), 'utf8' )
		);
	} finally {
		rmSync( out, { recursive: true, force: true } );
	}
};

// One scope against its baseline: true where it holds, or where --update wrote it.
const held = ( scope ) => {
	const report = read( scope );
	const found = report.duplicates.map( key ).sort();
	const where = new Map(
		report.duplicates.map( ( clone ) => [
			key( clone ),
			`${ file( clone.firstFile ) }:${ clone.firstFile.start } and ${ file( clone.secondFile ) }:${ clone.secondFile.start }`,
		] )
	);
	const kept = JSON.parse( readFileSync( scope.baseline, 'utf8' ) );
	const reasons = kept.reasons ?? {};

	if ( process.argv.includes( '--update' ) ) {
		const written = scope.reasons
			? {
					clones: found,
					reasons: Object.fromEntries(
						found
							.filter( ( clone ) => clone in reasons )
							.map( ( clone ) => [ clone, reasons[ clone ] ] )
					),
				}
			: { reason: kept.reason, clones: found };
		writeFileSync(
			scope.baseline,
			JSON.stringify( written, null, '\t' ) + '\n'
		);
		console.log(
			`Duplication, ${ scope.name }: the baseline holds ${ found.length } clones.`
		);
		return true;
	}

	const baseline = kept.clones;
	const unexplained = scope.reasons
		? [ ...new Set( baseline ) ].filter(
				( clone ) => '' === String( reasons[ clone ] ?? '' ).trim()
			)
		: [];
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
	if ( ! scope.reasons && '' === String( kept.reason ?? '' ).trim() ) {
		console.error(
			`No reason in ${ scope.baseline } for the clones it keeps.`
		);
		unexplained.push( scope.baseline );
	}
	const total = report.statistics.total;
	const summary = `${ found.length } clones, ${ total.percentage.toFixed( 2 ) } % of ${ total.lines } lines (weak mode)`;
	if ( added.length > 0 || remaining.length > 0 || unexplained.length > 0 ) {
		console.error(
			`Duplication, ${ scope.name }: ${ summary }, against ${ baseline.length } in the baseline.`
		);
		return false;
	}
	console.log(
		`Duplication, ${ scope.name }: ${ summary }, as the baseline.`
	);
	return true;
};

// Every scope is read, so one run names every new clone.
const results = scopes.map( held );
process.exit( results.every( Boolean ) ? 0 : 1 );
