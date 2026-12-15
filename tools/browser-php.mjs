/**
 * The browser specs that drive a PHP class through what it serves (U1, D-1531): tools/focused.sh asks it for each
 * changed class under src/, beside the integration tests that name the class.
 *
 *   node tools/browser-php.mjs <src/…/X.php>…   "<spec><TAB><reason>" a line, or nothing
 *
 * The browser map measures the builder's scripts, not the server's PHP (W5-cov), so a class's specs are read from the
 * code: the classes that use it are followed up, transitively, through src/ (the container, the plugin's entry and the
 * wiring lists, which name every class, left out), and each class on the way that serves the browser adds the specs
 * that load what it serves:
 *
 * - it requires a template under templates/builder/, or is a REST route (src/Rest/), which only the builder's store
 *   reads: the builder's specs, those that use the builder's classes (cbuild__), but visual.spec.ts;
 * - it names a template, templates/<d>/<t>.php, WooCommerce's own included: the spec named after <t>, or after its
 *   first word (settings-order.php: settings.spec.ts);
 * - it hooks WooCommerce's cart, checkout or order: cart.spec.ts and the specs that add to the cart
 *   (tests/e2e/support/cart.ts);
 * - its name, less a Page, Screen, Hooks, Tab, View, Panel or Layout ending, or the folder it is in, names a spec:
 *   SettingsPage and Settings/Submission, settings.spec.ts; CheckScreen, check.spec.ts; and a folder below a layer's
 *   names the specs split from its own too: PartSpecs/PackSave, part-specs-mixed-pack.spec.ts (D-3516).
 *
 * A reach this wide picks more than it must, never less: tools/focused.sh caps the browser run at the whole step's
 * cost (D-1532).
 */
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';

const NS = 'CreativeBranding\\SkateboardBuilder\\';
const E2E = 'tests/e2e';
const WIRES = /^src\/(Container|Plugin)\.php$|^src\/Wiring\//;
const CART = /['"]woocommerce_[a-z_]*(cart|checkout|order)[a-z_]*['"]/;
const SUFFIX = /(Page|Screen|Hooks|Tab|View|Panel|Layout)$/;

/**
 * Every PHP file under a folder, by its path from the repository's root.
 *
 * @param {string} dir The folder.
 * @return {string[]} The files.
 */
export function phpFiles( dir = 'src' ) {
	if ( ! existsSync( dir ) ) {
		return [];
	}
	return readdirSync( dir, { withFileTypes: true } )
		.flatMap( ( entry ) => {
			const file = `${ dir }/${ entry.name }`;
			if ( entry.isDirectory() ) {
				return phpFiles( file );
			}
			return file.endsWith( '.php' ) ? [ file ] : [];
		} )
		.sort();
}

/**
 * The class a file under src/ declares, by composer.json's PSR-4 root.
 *
 * @param {string} file The file.
 * @return {string} Its class's full name.
 */
export function classOf( file ) {
	return (
		NS +
		file
			.replace( /^src\//, '' )
			.replace( /\.php$/, '' )
			.split( '/' )
			.join( '\\' )
	);
}

/**
 * Kebab case: SpecTables, spec-tables.
 *
 * @param {string} name A class's or folder's short name.
 * @return {string} The name in kebab case.
 */
export function kebab( name ) {
	return name.replace( /([a-z0-9])([A-Z])/g, '$1-$2' ).toLowerCase();
}

/**
 * A file's name as a regular expression matches it, its characters read as themselves.
 *
 * @param {string} text The text.
 * @return {string} It, escaped.
 */
function escaped( text ) {
	return text.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
}

/**
 * Who uses each file's class: a file names it in full (a use statement or \A\B), or by its short name beside it in its
 * folder, as tools/focused.sh's referrers_of() reads them.
 *
 * @param {string[]}                 files Every PHP file under src/.
 * @param {(file: string) => string} read  Reads a file.
 * @return {Map<string, Set<string>>} Each file's users, by file.
 */
export function usersOf( files, read ) {
	const byClass = new Map(
		files.map( ( file ) => [ classOf( file ), file ] )
	);
	const users = new Map( files.map( ( file ) => [ file, new Set() ] ) );
	const byDir = new Map();
	for ( const file of files ) {
		const dir = path.posix.dirname( file );
		byDir.set( dir, [ ...( byDir.get( dir ) ?? [] ), file ] );
	}
	// Each interface under src/, by its short name.
	const interfaces = new Map();
	for ( const file of files ) {
		const name = path.posix.basename( file, '.php' );
		if (
			new RegExp( `\\binterface\\s+${ escaped( name ) }\\b` ).test(
				read( file )
			)
		) {
			interfaces.set( name, [
				...( interfaces.get( name ) ?? [] ),
				file,
			] );
		}
	}
	for ( const file of files ) {
		if ( WIRES.test( file ) ) {
			continue;
		}
		const code = read( file );
		for ( const [ name ] of code.matchAll(
			/CreativeBranding\\{1,2}SkateboardBuilder(?:\\{1,2}[A-Za-z0-9_]+)+/g
		) ) {
			const used = byClass.get( name.replace( /\\\\/g, '\\' ) );
			if ( used && used !== file ) {
				users.get( used ).add( file );
			}
		}
		// A class is reached through each interface it implements, a port or any other under src/ (ALL-I2-14,
		// D-3364): the interface's users are its users.
		for ( const [ , list ] of code.matchAll(
			/\bclass\s+\w+[^{]*\bimplements\s+([\w\s,\\]+)/g
		) ) {
			for ( const name of list
				.split( ',' )
				.map( ( part ) => part.trim().split( '\\' ).pop() ) ) {
				for ( const contract of interfaces.get( name ) ?? [] ) {
					users.get( file ).add( contract );
				}
			}
		}
		for ( const sibling of byDir.get( path.posix.dirname( file ) ) ?? [] ) {
			const short = path.posix.basename( sibling, '.php' );
			if (
				sibling !== file &&
				new RegExp( `\\b${ escaped( short ) }\\b` ).test( code )
			) {
				users.get( sibling ).add( file );
			}
		}
	}
	return users;
}

/**
 * The e2e specs, but visual.spec.ts, which runs only in tools/visual.sh's container.
 *
 * @param {(file: string) => string} read Reads a file.
 * @return {{all: string[], builder: string[], cart: string[]}} Every spec, the builder's and the cart's.
 */
export function specsOf( read ) {
	const all = existsSync( E2E )
		? readdirSync( E2E )
				.filter(
					( name ) =>
						name.endsWith( '.spec.ts' ) && 'visual.spec.ts' !== name
				)
				.map( ( name ) => `${ E2E }/${ name }` )
				.sort()
		: [];
	return {
		all,
		builder: all.filter( ( spec ) => read( spec ).includes( 'cbuild__' ) ),
		cart: all.filter(
			( spec ) =>
				spec === `${ E2E }/cart.spec.ts` ||
				/from '\.\/support\/cart'/.test( read( spec ) )
		),
	};
}

/**
 * The specs a class on the way serves, each with the reason.
 *
 * @param {string}                                             file  The class's file.
 * @param {string}                                             code  Its code.
 * @param {{all: string[], builder: string[], cart: string[]}} specs The specs.
 * @return {[string, string][]} Each spec and why.
 */
export function servedBy( file, code, specs ) {
	const found = [];
	const named = ( name ) =>
		specs.all.find( ( spec ) => spec === `${ E2E }/${ name }.spec.ts` );
	if (
		code.includes( 'templates/builder/' ) ||
		file.startsWith( 'src/Rest/' )
	) {
		const why = file.startsWith( 'src/Rest/' )
			? 'is a REST route the builder reads'
			: "renders the builder's templates";
		specs.builder.forEach( ( spec ) =>
			found.push( [ spec, `${ file } ${ why }` ] )
		);
	}
	for ( const [ , template ] of code.matchAll(
		/templates\/(?:[a-z-]+\/)*([a-z0-9-]+)\.php/g
	) ) {
		const spec = named( template ) ?? named( template.split( '-' )[ 0 ] );
		if ( spec ) {
			found.push( [
				spec,
				`${ file } names the template ${ template }.php`,
			] );
		}
	}
	if ( CART.test( code ) ) {
		specs.cart.forEach( ( spec ) =>
			found.push( [
				spec,
				`${ file } hooks WooCommerce's cart, checkout or order`,
			] )
		);
	}
	const short = path.posix.basename( file, '.php' );
	for ( const name of [
		short.replace( SUFFIX, '' ),
		path.posix.basename( path.posix.dirname( file ) ),
	] ) {
		const spec = '' === name ? undefined : named( kebab( name ) );
		if ( spec ) {
			found.push( [ spec, `${ file } is named after it` ] );
		}
	}
	// A spec split from its folder's, <folder>-<x>.spec.ts, is picked with it (D-3516): part-specs-mixed-pack.spec.ts
	// with part-specs.spec.ts for every class under src/Admin/PartSpecs/. A layer's own folder, src/<Layer>/, has no
	// family: src/Admin/X.php is not every admin-*.spec.ts's.
	const folder = path.posix.dirname( file );
	if ( folder.split( '/' ).length > 2 ) {
		const head = `${ E2E }/${ kebab( path.posix.basename( folder ) ) }-`;
		specs.all
			.filter(
				( spec ) =>
					spec.startsWith( head ) &&
					! /visual\.spec\.ts$/.test( spec )
			)
			.forEach( ( spec ) =>
				found.push( [
					spec,
					`${ file } is in the folder it is split from`,
				] )
			);
	}
	return found;
}

/**
 * The specs that drive each changed class, through the classes that use it, followed up.
 *
 * @param {string[]}                 changed The changed classes' files.
 * @param {string[]}                 files   Every PHP file under src/.
 * @param {(file: string) => string} read    Reads a file.
 * @return {Map<string, string>} Each spec, with the first reason found.
 */
export function reach( changed, files, read ) {
	const users = usersOf( files, read );
	const specs = specsOf( read );
	const found = new Map();
	for ( const start of changed ) {
		const seen = new Set( [ start ] );
		const queue = [ start ];
		while ( queue.length > 0 ) {
			const current = queue.shift();
			if ( ! existsSync( current ) ) {
				continue;
			}
			for ( const [ spec, why ] of servedBy(
				current,
				read( current ),
				specs
			) ) {
				if ( ! found.has( spec ) ) {
					found.set(
						spec,
						current === start
							? why
							: `${ why }, and uses ${ start }`
					);
				}
			}
			for ( const user of users.get( current ) ?? [] ) {
				if ( ! seen.has( user ) ) {
					seen.add( user );
					queue.push( user );
				}
			}
		}
	}
	return found;
}

if (
	import.meta.url === `file://${ path.resolve( process.argv[ 1 ] ?? '' ) }`
) {
	const read = ( file ) => readFileSync( file, 'utf8' );
	const files = phpFiles();
	const changed = process.argv
		.slice( 2 )
		.filter( ( file ) => file.startsWith( 'src/' ) );
	for ( const file of changed ) {
		if ( ! files.includes( file ) && existsSync( file ) ) {
			files.push( file );
		}
	}
	for ( const [ spec, why ] of reach( changed, files, read ) ) {
		console.log( `${ spec }\t${ why }` );
	}
}
