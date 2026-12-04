/**
 * The browser tests a builder module the map doesn't map inherits from the mapped modules that import it (W5-cov,
 * D-1473): code a test reaches in a module is called from an importer's functions, so the test reaches the importer.
 *
 *   node tools/browser-inherit.mjs <module>   "<spec><TAB>whole" or "<spec><TAB><title>" a line, or nothing
 *
 * Nothing, with the reason on stderr, where the inheritance can't be trusted, and every builder spec runs: a shared
 * root or a file of types, a module with code at its top level that runs as it loads (its own or an unmapped
 * importer's on the way), a module a shared root imports, and one no mapped module imports.
 */
import { existsSync, readFileSync } from 'node:fs';
import path from 'node:path';
import ts from 'typescript';
import { modules, ROOTS } from './browser-map.mjs';

const MAP = process.env.CBUILD_BROWSER_MAP || 'tools/browser-map.json';

/**
 * The builder modules a module imports, statically, by `export … from` or by `import()`, resolved to their paths.
 *
 * @param {string} file The module.
 * @param {string} code Its code.
 * @return {string[]} The modules it imports.
 */
export function importsOf( file, code ) {
	return ts
		.preProcessFile( code, true, true )
		.importedFiles.map( ( imported ) => imported.fileName )
		.filter( ( name ) => name.startsWith( '.' ) )
		.flatMap( ( name ) => {
			const base = path.posix.join( path.posix.dirname( file ), name );
			return [ `${ base }.ts`, `${ base }/index.ts` ];
		} )
		.filter( ( candidate ) => existsSync( candidate ) );
}

/**
 * Whether a module runs code as it loads: a call, a store, a listener or an element defined at its top level, or a
 * top-level binding made by a call. A cheap reading that says yes more often than it must, never less where it counts.
 *
 * @param {string} code The module's code.
 * @return {boolean} Whether it does.
 */
export function loadsWithEffects( code ) {
	const declared =
		/^(?:export\s+)?(?:const|let|var)\s+[^=;]+=\s*(?:await\s+)?(?:new\s+)?[\w$.]+\s*(?:<[^>]*>)?\(/m;
	const statement =
		/^(?!(?:import|export|const|let|var|function|async|class|type|interface|enum|declare|abstract)\b)(?:await\s+|new\s+)?[\w$]+(?:\.[\w$]+)*\s*\(/m;
	return declared.test( code ) || statement.test( code );
}

/**
 * Who imports each builder module.
 *
 * @param {string[]}                 all  Every builder module.
 * @param {(file: string) => string} read Reads a module's code.
 * @return {Map<string, string[]>} Each module's importers.
 */
export function importersOf( all, read ) {
	const importers = new Map( all.map( ( module ) => [ module, [] ] ) );
	for ( const file of all ) {
		for ( const imported of importsOf( file, read( file ) ) ) {
			importers.get( imported )?.push( file );
		}
	}
	return importers;
}

/**
 * Adds a mapped module's tests to those inherited: a spec whole wins over its titles.
 *
 * @param {Map<string, Set<string> | 'whole'>} into  The tests inherited, by spec.
 * @param {Record<string, string[] | 'whole'>} entry The mapped module's entry.
 */
function merge( into, entry ) {
	for ( const [ spec, tests ] of Object.entries( entry ) ) {
		const had = into.get( spec ) ?? new Set();
		into.set(
			spec,
			'whole' === tests || 'whole' === had
				? 'whole'
				: new Set( [ ...had, ...tests ] )
		);
	}
}

/**
 * The tests a module inherits from the mapped modules that import it, directly or through unmapped ones, or why it
 * inherits none.
 *
 * @param {{whole?: string[], modules: Record<string, Record<string, string[] | 'whole'>>}} map       The map.
 * @param {string}                                                                          module    The module.
 * @param {Map<string, string[]>}                                                           importers Each module's importers.
 * @param {(file: string) => string}                                                        read      Reads a module's code.
 * @return {{tests: Map<string, Set<string> | 'whole'>} | {why: string}} The tests, or the reason there are none.
 */
export function inherit( map, module, importers, read ) {
	if ( ROOTS.includes( module ) || module.endsWith( '.d.ts' ) ) {
		return { why: `${ module } is a shared root or a file of types.` };
	}
	// A module the map names as whole runs every builder spec, as its doc says, whoever imports it (U3, D-1534).
	if ( ( map.whole ?? [] ).includes( module ) ) {
		return { why: `${ module } is one the map runs whole.` };
	}
	const tests = new Map();
	const seen = new Set( [ module ] );
	const queue = [ module ];
	while ( queue.length > 0 ) {
		const current = queue.shift();
		if ( loadsWithEffects( read( current ) ) ) {
			return { why: `${ current } runs code as it loads.` };
		}
		for ( const importer of importers.get( current ) ?? [] ) {
			if ( ROOTS.includes( importer ) ) {
				return {
					why: `${ importer }, a shared root, imports ${ current }.`,
				};
			}
			if ( map.modules[ importer ] ) {
				merge( tests, map.modules[ importer ] );
			} else if ( ! seen.has( importer ) ) {
				seen.add( importer );
				queue.push( importer );
			}
		}
	}
	return tests.size > 0
		? { tests }
		: { why: `No module the map maps imports ${ module }.` };
}

if (
	import.meta.url === `file://${ path.resolve( process.argv[ 1 ] ?? '' ) }`
) {
	const module = process.argv[ 2 ] ?? '';
	const read = ( file ) => readFileSync( file, 'utf8' );
	const all = modules();
	if ( ! all.includes( module ) && existsSync( module ) ) {
		all.push( module );
	}
	const found = inherit(
		JSON.parse( readFileSync( MAP, 'utf8' ) ),
		module,
		importersOf( all, read ),
		read
	);
	if ( 'why' in found ) {
		console.error( found.why );
	} else {
		for ( const [ spec, tests ] of found.tests ) {
			for ( const test of 'whole' === tests
				? [ 'whole' ]
				: [ ...tests ].sort() ) {
				console.log( `${ spec }\t${ test }` );
			}
		}
	}
}
