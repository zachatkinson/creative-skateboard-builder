/**
 * The integration tests that cover a PHP class, read from the code, as tools/focused.sh's picker needs them (D-3740).
 *
 *   node tools/php-tests.mjs <src/…/X.php>…   "<file><TAB><test><TAB><reason>" a line, or nothing
 *   node tools/php-tests.mjs --check         every class under src/ maps to a test, or this fails naming it
 *
 * A test covers a class when it names it, or names a class that uses it. Where none does, the users' users count, step
 * by step, until a test is reached: a class a wiring file passes into another's constructor, or a service that only
 * another service takes, is covered by the tests of whoever consumes it. A class's users are what
 * tools/browser-php.mjs reads (the constructor's types, `new`, `extends`, an interface and what implements it, and
 * what src/Wiring/ passes in), so the browser picker and this one follow the same graph.
 *
 * The check runs every class through the same reach and fails for each that no test reaches, which the picker would
 * send to the whole integration suite: a class a new feature adds and nothing covers is found when it is added.
 */
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { classOf, phpFiles, referencesOf, usersOf } from './browser-php.mjs';

const TESTS = 'tests/Integration';
const DECLARES =
	/^\s*(?:(?:final|abstract|readonly)\s+)*(?:class|interface|trait|enum)\s+\w/m;

/**
 * The classes the picker deliberately runs whole, as tools/focused.sh's map says, each with the reason.
 */
const ALLOWED = 'tools/php-tests-whole.txt';
const WHOLE = [
	[
		/^src\/Install\//,
		'the installer and its tables are run whole, since a change there can break any test',
	],
	[
		/^src\/Plugin\.php$/,
		'the plugin entry wires every class; the full /verify runs',
	],
	[
		/^src\/Container\.php$/,
		'the container wires every class; its changed lines are read instead',
	],
	[
		/^src\/Wiring\//,
		'a wiring list names every class; its changed lines are read instead',
	],
];

/**
 * The integration test files, by their path.
 *
 * @param {string} dir The folder.
 * @return {string[]} Each `*Test.php` file below it.
 */
function testFiles( dir = TESTS ) {
	return readdirSync( dir, { withFileTypes: true } )
		.flatMap( ( entry ) => {
			const file = `${ dir }/${ entry.name }`;
			if ( entry.isDirectory() ) {
				return testFiles( file );
			}
			return file.endsWith( 'Test.php' ) ? [ file ] : [];
		} )
		.sort();
}

/**
 * The graph the reach walks: each class's users, and each class's integration tests.
 *
 * @param {(file: string) => string} read Reads a file.
 * @return {{users: Map<string, Set<string>>, named: Map<string, string[]>, suite: number}} The graph.
 */
export function graphOf( read ) {
	const files = [ ...phpFiles( 'src' ), ...phpFiles( 'tests/Support' ) ];
	const users = usersOf( files, read );
	// An interface nothing else names is covered by the tests of the classes that implement it.
	for ( const file of files ) {
		const name = path.posix.basename( file, '.php' );
		if (
			! new RegExp( `\\binterface\\s+${ name }\\b` ).test( read( file ) )
		) {
			continue;
		}
		for ( const other of files ) {
			if (
				other !== file &&
				new RegExp( `\\bimplements\\s+[^{]*\\b${ name }\\b` ).test(
					read( other )
				)
			) {
				users.get( file ).add( other );
			}
		}
	}
	const named = new Map();
	const tests = testFiles();
	for ( const test of tests ) {
		const name = path.posix.basename( test, '.php' );
		for ( const used of referencesOf( test, read( test ) ) ) {
			named.set( used, [ ...( named.get( used ) ?? [] ), name ] );
		}
	}
	return { users, named, suite: tests.length };
}

/**
 * The tests that cover a class: the nearest ring of users, itself the first, with a test that names it.
 *
 * @param {string}                                                          file  The class's file.
 * @param {{users: Map<string, Set<string>>, named: Map<string, string[]>}} graph The graph.
 * @return {Map<string, string>} Each test, with the reason.
 */
export function testsFor( file, graph ) {
	const short = path.posix.basename( file, '.php' );
	const seen = new Set( [ file ] );
	let ring = [ file ];
	let steps = 0;
	while ( ring.length > 0 ) {
		const found = new Map();
		for ( const member of ring ) {
			for ( const test of graph.named.get( classOf( member ) ) ?? [] ) {
				if ( ! found.has( test ) ) {
					found.set(
						test,
						member === file
							? `names ${ short }`
							: `names ${ path.posix.basename(
									member,
									'.php'
								) }, ${ steps } step${
									1 === steps ? '' : 's'
								} from ${ short } (D-3740)`
					);
				}
			}
		}
		if ( found.size > 0 ) {
			return found;
		}
		const next = [];
		for ( const member of ring ) {
			for ( const user of graph.users.get( member ) ?? [] ) {
				if ( ! seen.has( user ) ) {
					seen.add( user );
					next.push( user );
				}
			}
		}
		ring = next;
		steps += 1;
	}
	return new Map();
}

/**
 * The classes under src/ that no integration test reaches, or that reach three quarters of the suite or more, each
 * with what is wrong.
 *
 * @param {(file: string) => string} read Reads a file.
 * @return {string[]} One line a class.
 */
export function unmapped( read ) {
	const graph = graphOf( read );
	const lines = [];
	const allowed = new Map(
		( existsSync( ALLOWED ) ? read( ALLOWED ) : '' )
			.split( '\n' )
			.filter( ( line ) => line.trim() && ! line.startsWith( '#' ) )
			.map( ( line ) => line.split( /\s+/ ) )
			.map( ( [ file, decision ] ) => [ file, decision ] )
	);
	for ( const file of phpFiles( 'src' ) ) {
		if ( ! DECLARES.test( read( file ) ) ) {
			continue; // A file that only holds the direct-access guard declares nothing to map.
		}
		if ( WHOLE.some( ( [ pattern ] ) => pattern.test( file ) ) ) {
			continue;
		}
		const tests = testsFor( file, graph );
		if ( allowed.has( file ) ) {
			if ( tests.size > 0 ) {
				lines.push(
					`${ file }: ${ ALLOWED } lists it, and tests reach it now; take it out`
				);
			}
			allowed.delete( file );
		} else if ( 0 === tests.size ) {
			lines.push( `${ file }: no integration test reaches it` );
		} else if ( tests.size * 4 >= graph.suite * 3 ) {
			lines.push(
				`${ file }: it reaches ${ tests.size } of the suite's ${ graph.suite } tests, which run whole`
			);
		}
	}
	for ( const file of allowed.keys() ) {
		lines.push(
			`${ file }: ${ ALLOWED } lists a class that is not under src/`
		);
	}
	return lines;
}

if (
	import.meta.url === `file://${ path.resolve( process.argv[ 1 ] ?? '' ) }`
) {
	const read = ( file ) => readFileSync( file, 'utf8' );
	const [ first, ...rest ] = process.argv.slice( 2 );
	if ( '--check' === first ) {
		const lines = unmapped( read );
		if ( lines.length > 0 ) {
			console.error(
				'The focused picker would run the whole integration suite for each class below. Write a test that names it or a class that uses it, or, if it deserves none, list it in tools/php-tests-whole.txt with the decision that says why:'
			);
			console.error( lines.join( '\n' ) );
			process.exit( 1 );
		}
		console.log( 'Every class under src/ maps to integration tests.' );
	} else {
		const graph = graphOf( read );
		for ( const file of [ first, ...rest ].filter( Boolean ) ) {
			for ( const [ test, why ] of testsFor( file, graph ) ) {
				console.log( `${ file }\t${ test }\t${ why }` );
			}
		}
	}
}
