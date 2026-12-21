/**
 * A browser shard's failed tests as Markdown for the job's summary page (D-3861), so a red stays readable when GitHub
 * loses the job's log: each test Playwright's JSON report marks unexpected, by project, file and line, its titles and
 * the first line of its error, and any error outside a test, as a global setup's.
 *
 *   node tools/e2e-failures.mjs <report.json>   Markdown on stdout; exits 0 whatever it finds
 *
 * A report that is missing or not JSON is said in one line, as the run may have stopped before Playwright wrote it.
 */
import { existsSync, readFileSync } from 'node:fs';
import path from 'node:path';

// The colours Playwright writes into an error's message.
const ANSI = /\u001b\[[0-9;]*m/g;

/**
 * A cell's text: the first non-empty line, without colours, its pipes escaped and cut to 200 characters.
 *
 * @param {string|undefined} text The text.
 * @return {string} The cell.
 */
export function cell( text ) {
	const line =
		( text ?? '' )
			.replace( ANSI, '' )
			.split( '\n' )
			.map( ( part ) => part.trim() )
			.find( ( part ) => part !== '' ) ?? '';
	const cut = line.length > 200 ? `${ line.slice( 0, 199 ) }…` : line;
	return cut.replace( /\\/g, '\\\\' ).replace( /\|/g, '\\|' );
}

/**
 * Each failed test of a JSON report: its project, file:line, titles and error.
 *
 * @param {{suites?: object[]}} report Playwright's JSON report.
 * @return {{project: string, place: string, title: string, error: string}[]} The failures, in the report's order.
 */
export function failures( report ) {
	const found = [];
	// A report's top suites are its files, titled by the file's name: only the describe blocks below them are titles.
	const walk = ( suite, titles, top = false ) => {
		const inner =
			! top && suite.title ? [ ...titles, suite.title ] : titles;
		for ( const spec of suite.specs ?? [] ) {
			for ( const test of spec.tests ?? [] ) {
				if ( test.status !== 'unexpected' ) {
					continue;
				}
				const last = test.results?.at( -1 );
				found.push( {
					project: test.projectName ?? '',
					place: `${ spec.file }:${ spec.line }`,
					title: [ ...inner, spec.title ].join( ' > ' ),
					error:
						last?.error?.message ??
						last?.errors?.[ 0 ]?.message ??
						last?.status ??
						'',
				} );
			}
		}
		for ( const child of suite.suites ?? [] ) {
			walk( child, inner );
		}
	};
	for ( const suite of report.suites ?? [] ) {
		walk( suite, [], true );
	}
	return found;
}

/**
 * The summary's Markdown for a report's path.
 *
 * @param {string} file The report's path.
 * @return {string} The Markdown, ending in a newline.
 */
export function summary( file ) {
	if ( ! existsSync( file ) ) {
		return `No Playwright report at ${ file }: the job failed before its tests ended.\n`;
	}
	let report;
	try {
		report = JSON.parse( readFileSync( file, 'utf8' ) );
	} catch {
		return `The Playwright report at ${ file } is not JSON: the run stopped while writing it.\n`;
	}
	const failed = failures( report );
	const errors = ( report.errors ?? [] ).map( ( error ) =>
		cell( error.message )
	);
	if ( failed.length === 0 && errors.length === 0 ) {
		return `No failed test in ${ path.basename( file ) }.\n`;
	}
	const lines = [];
	if ( failed.length > 0 ) {
		lines.push(
			`### ${ failed.length } failed ${ failed.length === 1 ? 'test' : 'tests' }`,
			'',
			'| Project | File | Test | Error |',
			'| --- | --- | --- | --- |',
			...failed.map(
				( test ) =>
					`| ${ cell( test.project ) } | ${ cell( test.place ) } | ${ cell( test.title ) } | ${ cell( test.error ) } |`
			),
			''
		);
	}
	if ( errors.length > 0 ) {
		lines.push(
			'### Errors outside a test',
			'',
			...errors.map( ( error ) => `- ${ error }` ),
			''
		);
	}
	return `${ lines.join( '\n' ) }`;
}

if (
	import.meta.url === `file://${ path.resolve( process.argv[ 1 ] ?? '' ) }`
) {
	process.stdout.write(
		summary( process.argv[ 2 ] ?? 'tmp/e2e-unit/report.json' )
	);
}
