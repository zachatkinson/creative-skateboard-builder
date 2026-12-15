/**
 * The browser map, tools/browser-map.json, made from the coverage records a Chromium run writes with
 * CBUILD_COVERAGE_MAP=1 (tests/e2e/support/coverage.ts, W5-cov): each builder module with the browser tests that ran
 * its code, which tools/focused.sh reads before a commit. A spec is named whole where more than half its tests reach the
 * module, else by the titles of those that do (D-1247).
 *
 *   node tools/browser-map.mjs [<records folder>…]   the map, from tmp/coverage-map/ or the folders named
 *   node tools/browser-map.mjs --check               fails while a module is in neither of the map's lists, or a spec or
 *                                                    an integration test is unmapped and unlisted (D-3528)
 *   node tools/browser-map.mjs --stale               names the specs that declare more tests, or a title, than the map knows
 *   node tools/browser-map.mjs --grown <spec>…       of the specs given, those that do (focused.sh)
 *   node tools/browser-map.mjs --declared <spec>…    "<spec><TAB><its declared tests>" a line (focused.sh's cost, S2)
 *
 * A module the map names as whole runs every builder spec: a shared root, which every part of the script is built on,
 * a file of types alone, and a module no test reached. A module added since the map was made is listed by hand in its
 * `new` list, and inherits its mapped importers' tests (tools/browser-inherit.mjs, U3, D-1534). A module in none of
 * the lists is one the map is older than, and --check (in `npm run check`) fails on it, as on a module or a spec the
 * map names that is gone. Each spec's declared titles are kept too: a spec whose code declares a title the map has not
 * seen, a renamed test's among them, runs whole (U2, D-1533).
 */
import { existsSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import ts from 'typescript';

// CBUILD_BROWSER_MAP names another map, for the self-tests.
const MAP = process.env.CBUILD_BROWSER_MAP || 'tools/browser-map.json';
// The specs and integration tests no map picks, each with its reason (D-3528).
const UNMAPPED =
	process.env.CBUILD_BROWSER_UNMAPPED || 'tools/browser-map-unmapped.json';
// The plugin's own classes, by the namespace's first part below the root, as an integration test names them.
const SOURCE = new RegExp(
	String.raw`CreativeBranding\\{1,2}SkateboardBuilder\\{1,2}(?!Tests\b)[A-Z]`
);
const BUILDER = 'assets/src/builder';

/**
 * The shared roots: the store's state and shape, its entry, its name and its root element. Every module is built on
 * them, so their reach is the whole script's, whatever a run measured (W5-cov).
 */
export const ROOTS = [
	'name.ts',
	'root.ts',
	'shape.ts',
	'store-state.ts',
	'view.ts',
].map( ( file ) => `${ BUILDER }/${ file }` );

/**
 * Every TypeScript file under the builder's folder, by its path from the repository's root, sorted.
 *
 * @param {string} dir The folder.
 * @return {string[]} The files.
 */
export function modules( dir = BUILDER ) {
	return readdirSync( dir, { withFileTypes: true } )
		.flatMap( ( entry ) => {
			const file = `${ dir }/${ entry.name }`;
			if ( entry.isDirectory() ) {
				return modules( file );
			}
			return file.endsWith( '.ts' ) ? [ file ] : [];
		} )
		.sort();
}

/**
 * The records in the folders: one JSON object a line, in every .jsonl file, each a test's spec and the modules it
 * reached.
 *
 * @param {string[]} folders The folders.
 * @return {{spec: string, modules: string[]}[]} The records.
 */
export function records( folders ) {
	return folders.flatMap( ( folder ) =>
		readdirSync( folder, { recursive: true } )
			.map( String )
			.filter( ( file ) => file.endsWith( '.jsonl' ) )
			.flatMap( ( file ) =>
				readFileSync( path.join( folder, file ), 'utf8' )
					.split( '\n' )
					.filter( ( line ) => '' !== line.trim() )
					.map( ( line ) => JSON.parse( line ) )
			)
	);
}

/**
 * The tests each spec ran, by their titles: a test run in both projects is one test.
 *
 * @param {{spec: string, test: string}[]} found The records.
 * @return {Record<string, number>} Each spec's count of tests, by spec.
 */
export function countsOf( found ) {
	const seen = new Map();
	for ( const record of found ) {
		if ( ! seen.has( record.spec ) ) {
			seen.set( record.spec, new Set() );
		}
		seen.get( record.spec ).add( record.test );
	}
	return Object.fromEntries(
		[ ...seen ].sort().map( ( [ spec, tests ] ) => [ spec, tests.size ] )
	);
}

/**
 * The tests that reached each module, by spec: module, then spec, then the tests' titles.
 *
 * @param {{spec: string, test: string, modules: string[]}[]} found The records.
 * @return {Map<string, Map<string, Set<string>>>} The reach.
 */
function reachOf( found ) {
	const reach = new Map();
	for ( const record of found ) {
		for ( const module of record.modules ) {
			const specs = reach.get( module ) ?? new Map();
			const tests = specs.get( record.spec ) ?? new Set();
			reach.set(
				module,
				specs.set( record.spec, tests.add( record.test ) )
			);
		}
	}
	return reach;
}

/**
 * A module's specs: each the titles of the tests that reached it, sorted, or "whole" when they are more than half of
 * the spec's tests, where running them alone saves less than it risks.
 *
 * @param {Map<string, Set<string>>} specs  The tests that reached the module, by spec.
 * @param {Record<string, number>}   counts Each spec's count of tests.
 * @return {Record<string, string[] | 'whole'>} The module's entry.
 */
function entryOf( specs, counts ) {
	return Object.fromEntries(
		[ ...specs ]
			.sort( ( [ a ], [ b ] ) => a.localeCompare( b ) )
			.map( ( [ spec, tests ] ) => [
				spec,
				tests.size * 2 > ( counts[ spec ] ?? 0 )
					? 'whole'
					: [ ...tests ].sort(),
			] )
	);
}

/**
 * The map from the records: each module a test reached, with its specs and their tests, each spec's count of tests,
 * and the whole-run list.
 *
 * @param {{spec: string, test: string, modules: string[]}[]} found The records.
 * @param {string[]}                                          all   Every builder module.
 * @return {{whole: string[], specs: Record<string, number>, modules: Record<string, Record<string, string[] | 'whole'>>}} The map.
 */
export function mapOf( found, all ) {
	const reach = reachOf( found );
	const counts = countsOf( found );
	const whole = all.filter(
		( module ) =>
			ROOTS.includes( module ) ||
			module.endsWith( '.d.ts' ) ||
			! reach.has( module )
	);
	const mapped = {};
	for ( const module of all ) {
		if ( ! whole.includes( module ) ) {
			mapped[ module ] = entryOf( reach.get( module ), counts );
		}
	}
	return { whole, specs: counts, modules: mapped };
}

/**
 * What makes the map stale: a module in neither of its lists, a module it names that is gone, a spec it names that is
 * gone, a module in the map's older shape, and a shared root it doesn't name as whole.
 *
 * @param {{whole: string[], modules: Record<string, Record<string, unknown>>}} map The map.
 * @param {string[]}                                                            all Every builder module.
 * @return {string[]} One sentence a problem.
 */
export function stale( map, all ) {
	const named = [
		...map.whole,
		...( map.new ?? [] ),
		...Object.keys( map.modules ),
	];
	return [
		...all
			.filter( ( module ) => ! named.includes( module ) )
			.map( ( module ) => `${ module } is not in the map.` ),
		...named
			.filter( ( module ) => ! all.includes( module ) )
			.map( ( module ) => `${ module } is in the map, not the builder.` ),
		...[
			...new Set(
				Object.values( map.modules ).flatMap( ( specs ) =>
					Array.isArray( specs ) ? specs : Object.keys( specs ?? {} )
				)
			),
		]
			.filter( ( spec ) => ! existsSync( spec ) )
			.map(
				( spec ) => `${ spec } is in the map, not the browser tests.`
			),
		...Object.entries( map.modules )
			.filter(
				( [ , specs ] ) =>
					null === specs ||
					'object' !== typeof specs ||
					Array.isArray( specs )
			)
			.map(
				( [ module ] ) =>
					`${ module } is in the map's older shape, a list of specs.`
			),
		...ROOTS.filter( ( root ) => ! map.whole.includes( root ) ).map(
			( root ) => `${ root } is a shared root the map doesn't run whole.`
		),
	];
}

/**
 * How many tests a spec's code declares: each `test(` or `test.only(`, `.skip(`, `.fixme(`, `.fail(` or `.slow(` that
 * starts a line. A test made in a loop counts once, so the count is held against the same count when the map was made,
 * never against the run's.
 *
 * @param {string} code The spec's code.
 * @return {number} The count.
 */
export function declarations( code ) {
	return (
		code.match( /^[ \t]*test(?:\.(?:only|skip|fixme|fail|slow))?\(/gm ) ??
		[]
	).length;
}

/**
 * The titles a spec's code declares, as written: the source text of the first argument of each `test(`,
 * `test.<only, skip, fixme, fail or slow>(` and `test.describe…(` that is given a function, sorted. A title made in a
 * loop is its template, once, so the list is held against the same list when the map was made, never against a run's
 * titles (U2, D-1533).
 *
 * @param {string} code The spec's code.
 * @return {string[]} The titles.
 */
export function titles( code ) {
	const source = ts.createSourceFile(
		'spec.ts',
		code,
		ts.ScriptTarget.Latest,
		true
	);
	const found = [];
	const visit = ( node ) => {
		if (
			ts.isCallExpression( node ) &&
			/^test(?:\.(?:only|skip|fixme|fail|slow)|\.describe(?:\.[a-z]+)*)?$/.test(
				node.expression.getText( source )
			) &&
			node.arguments.length > 1 &&
			node.arguments.some(
				( arg ) =>
					ts.isArrowFunction( arg ) || ts.isFunctionExpression( arg )
			)
		) {
			found.push( node.arguments[ 0 ].getText( source ) );
		}
		ts.forEachChild( node, visit );
	};
	visit( source );
	return found.sort();
}

/**
 * Each spec's declared titles, for the specs the map counts.
 *
 * @param {Record<string, number>} specs The map's specs.
 * @return {Record<string, string[]>} Each spec's titles, by spec.
 */
export function titlesOf( specs ) {
	return Object.fromEntries(
		Object.keys( specs )
			.filter( ( spec ) => existsSync( spec ) )
			.map( ( spec ) => [ spec, titles( readFileSync( spec, 'utf8' ) ) ] )
	);
}

/**
 * Each spec's declared tests, for the specs the map counts.
 *
 * @param {Record<string, number>} specs The map's specs.
 * @return {Record<string, number>} Each spec's declarations, by spec.
 */
export function declaredOf( specs ) {
	return Object.fromEntries(
		Object.keys( specs )
			.filter( ( spec ) => existsSync( spec ) )
			.map( ( spec ) => [
				spec,
				declarations( readFileSync( spec, 'utf8' ) ),
			] )
	);
}

/**
 * The specs that declare more tests now than when the map was made, or a title it has not seen: a test added or
 * renamed since has no title in the map, so focused.sh runs such a spec whole (D-1250, U2).
 *
 * @param {{declared?: Record<string, number>, titles?: Record<string, string[]>}} map   The map.
 * @param {string[]}                                                               specs The specs to look at.
 * @return {string[]} The specs that grew.
 */
export function grown( map, specs ) {
	return specs.filter( ( spec ) => {
		if ( ! existsSync( spec ) ) {
			return false;
		}
		const code = readFileSync( spec, 'utf8' );
		const seen = map.titles?.[ spec ];
		return (
			( undefined !== map.declared?.[ spec ] &&
				declarations( code ) > map.declared[ spec ] ) ||
			( undefined !== seen &&
				titles( code ).some( ( title ) => ! seen.includes( title ) ) )
		);
	} );
}

/**
 * The builder's specs the map counts no tests for, written since its coverage run: no module's entry names one, so
 * focused.sh runs each whole (tools/focused.sh's builder_specs(), ALL-J-1).
 *
 * @param {{specs?: Record<string, number>}} map The map.
 * @param {string}                           dir The browser tests' folder.
 * @return {string[]} The specs.
 */
export function uncounted( map, dir = 'tests/e2e' ) {
	if ( ! existsSync( dir ) ) {
		return [];
	}
	return readdirSync( dir )
		.filter(
			( name ) => name.endsWith( '.spec.ts' ) && 'visual.spec.ts' !== name
		)
		.map( ( name ) => `${ dir }/${ name }` )
		.filter(
			( spec ) =>
				! ( spec in ( map.specs ?? {} ) ) &&
				readFileSync( spec, 'utf8' ).includes( 'cbuild__' )
		)
		.sort();
}

/**
 * What no map picks, and nothing names (D-3528): a browser spec the map counts no tests for, which focused.sh runs whole
 * with any builder module (ALL-J-1), or picks for no change; and an integration test that names none of the plugin's
 * classes in full, which focused.sh picks for no class's change (tools/focused.sh's tests_naming()). Each is listed
 * with its reason, or the map is made again; a listed entry that is gone, or that the map now picks, is named too.
 *
 * @param {{specs?: Record<string, number>}}                                       map    The map.
 * @param {{specs?: Record<string, string>, integration?: Record<string, string>}} listed The named list.
 * @param {string[]}                                                               specs  The browser specs.
 * @param {Record<string, string>}                                                 tests  Each integration test's code, by its path.
 * @return {string[]} One sentence a problem.
 */
export function unmapped( map, listed, specs, tests ) {
	const named = listed.specs ?? {};
	const left = listed.integration ?? {};
	const counted = map.specs ?? {};
	const picked = ( file ) => SOURCE.test( tests[ file ] ?? '' );
	return [
		...specs
			.filter( ( spec ) => ! ( spec in counted ) && ! ( spec in named ) )
			.map(
				( spec ) =>
					`${ spec } is in neither the browser map nor its list of the specs no map picks.`
			),
		...Object.keys( named )
			.filter( ( spec ) => ! specs.includes( spec ) || spec in counted )
			.map(
				( spec ) =>
					`${ spec } is listed as a spec no map picks, but it is ${ specs.includes( spec ) ? 'in the map' : 'gone' }.`
			),
		...Object.keys( tests )
			.filter( ( file ) => ! picked( file ) && ! ( file in left ) )
			.map(
				( file ) =>
					`${ file } names none of the plugin's classes, so focused.sh picks it for no change, and is not listed.`
			),
		...Object.keys( left )
			.filter( ( file ) => ! ( file in tests ) || picked( file ) )
			.map(
				( file ) =>
					`${ file } is listed as a test no class picks, but it is ${ file in tests ? 'picked by a class it names' : 'gone' }.`
			),
	];
}

/**
 * The browser specs and the integration tests' code, from their folders.
 *
 * @return {{specs: string[], tests: Record<string, string>}} The files.
 */
function suites() {
	const listed = ( dir, end ) =>
		existsSync( dir )
			? readdirSync( dir )
					.filter( ( name ) => name.endsWith( end ) )
					.map( ( name ) => `${ dir }/${ name }` )
					.sort()
			: [];
	return {
		specs: listed( 'tests/e2e', '.spec.ts' ),
		tests: Object.fromEntries(
			listed( 'tests/Integration', 'Test.php' ).map( ( file ) => [
				file,
				readFileSync( file, 'utf8' ),
			] )
		),
	};
}

/**
 * Names the specs that declare more tests than when the map was made, which focused.sh runs whole until a coverage run
 * makes the map again.
 *
 * @param {{declared?: Record<string, number>}} map The map.
 */
function report( map ) {
	for ( const spec of uncounted( map ) ) {
		console.log(
			`${ spec } was written after the map was made: it runs whole with any builder module before a commit until a coverage run makes the map again.`
		);
	}
	for ( const spec of grown( map, Object.keys( map.declared ?? {} ) ) ) {
		console.log(
			`${ spec } declares more tests, or a title, than when the map was made: it runs whole before a commit until a coverage run makes the map again.`
		);
	}
}

/**
 * Checks the map: fails on what makes it stale, and names the specs that grew since, which only run whole.
 *
 * @return {number} The exit code.
 */
function check() {
	const map = JSON.parse( readFileSync( MAP, 'utf8' ) );
	const problems = stale( map, modules() );
	problems.forEach( ( problem ) => console.error( problem ) );
	if ( problems.length > 0 ) {
		console.error(
			`The browser map is older than the builder. Make it again from a coverage run: node tools/browser-map.mjs <records>.`
		);
		return 1;
	}
	const { specs, tests } = suites();
	const loose = unmapped(
		map,
		existsSync( UNMAPPED )
			? JSON.parse( readFileSync( UNMAPPED, 'utf8' ) )
			: {},
		specs,
		tests
	);
	loose.forEach( ( problem ) => console.error( problem ) );
	if ( loose.length > 0 ) {
		console.error(
			`Make the map again from a coverage run (bash tools/browser-map-refresh.sh <branch>), or list each in ${ UNMAPPED } with its reason.`
		);
		return 1;
	}
	console.log(
		`The browser map names every builder module, and every spec and integration test is mapped or listed.`
	);
	report( map );
	return 0;
}

/**
 * Writes the map from the records in the folders given, or tmp/coverage-map/.
 *
 * @param {string[]} folders The folders.
 * @return {number} The exit code.
 */
function write( folders ) {
	const found = records(
		folders.length > 0 ? folders : [ 'tmp/coverage-map' ]
	);
	if ( 0 === found.length ) {
		console.error(
			'No coverage records: run the browser tests with CBUILD_COVERAGE_MAP=1 first.'
		);
		return 1;
	}
	const map = mapOf( found, modules() );
	writeFileSync(
		MAP,
		JSON.stringify(
			{
				about: 'Made by tools/browser-map.mjs from a Chromium coverage run (W5-cov). Read by tools/focused.sh.',
				tests: found.length,
				...map,
				new: [],
				declared: declaredOf( map.specs ),
				titles: titlesOf( map.specs ),
			},
			null,
			'\t'
		) + '\n'
	);
	console.log(
		`${ MAP }: ${ Object.keys( map.modules ).length } modules mapped, ${ map.whole.length } run whole, from ${ found.length } tests.`
	);
	return 0;
}

/**
 * Writes the map, checks it, reports the specs that grew, or names those of the specs given that grew.
 *
 * @param {string[]} args The command's arguments.
 * @return {number} The exit code.
 */
function main( args ) {
	if ( '--check' === args[ 0 ] ) {
		return check();
	}
	const map = () => JSON.parse( readFileSync( MAP, 'utf8' ) );
	if ( '--stale' === args[ 0 ] ) {
		report( map() );
		return 0;
	}
	if ( '--declared' === args[ 0 ] ) {
		args.slice( 1 )
			.filter( ( spec ) => existsSync( spec ) )
			.forEach( ( spec ) =>
				console.log(
					`${ spec }\t${ declarations( readFileSync( spec, 'utf8' ) ) }`
				)
			);
		return 0;
	}
	if ( '--grown' === args[ 0 ] ) {
		grown( map(), args.slice( 1 ) ).forEach( ( spec ) =>
			console.log( spec )
		);
		return 0;
	}
	return write( args );
}

if (
	import.meta.url === `file://${ path.resolve( process.argv[ 1 ] ?? '' ) }`
) {
	process.exitCode = main( process.argv.slice( 2 ) );
}
