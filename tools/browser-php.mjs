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
const WIRING = /^src\/Wiring\//;
const WIRES = /^src\/(Container|Plugin)\.php$|^src\/Wiring\//;
const CART = /['"]woocommerce_[a-z_]*(cart|checkout|order)[a-z_]*['"]/;
const FULL_NAME =
	/CreativeBranding\\{1,2}SkateboardBuilder(?:\\{1,2}[A-Za-z0-9_]+)+/g;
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
			.replace( /^tests\//, 'Tests/' )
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
 * A PHP file's code with its comments taken out, in two forms: with its strings kept, and with their contents blanked.
 * A scanner, not a pattern, so a `//` inside a string is not a comment and a quote inside a comment is not a string. A
 * `#[` opens an attribute, which is code. A mistake errs toward keeping text, so a reach is wider, never narrower.
 *
 * @param {string} source The file's text.
 * @return {{kept: string, bare: string}} The code with strings kept, and with strings blanked.
 */
export function stripComments( source ) {
	let kept = '';
	let bare = '';
	let i = 0;
	while ( i < source.length ) {
		const two = source.slice( i, i + 2 );
		const char = source[ i ];
		let end = -1;
		if ( '/*' === two ) {
			end = source.indexOf( '*/', i + 2 );
			end = -1 === end ? source.length : end + 2;
		} else if ( '//' === two || ( '#' === char && '#[' !== two ) ) {
			end = source.indexOf( '\n', i );
			end = -1 === end ? source.length : end;
		}
		if ( end > -1 ) {
			i = end;
			continue;
		}
		if ( "'" === char || '"' === char ) {
			let j = i + 1;
			while ( j < source.length && source[ j ] !== char ) {
				j += '\\' === source[ j ] ? 2 : 1;
			}
			kept += source.slice( i, j + 1 );
			bare += `${ char }${ char }`;
			i = j + 1;
			continue;
		}
		kept += char;
		bare += char;
		i += 1;
	}
	return { kept, bare };
}

/**
 * The names a file's use lines import, by the name each answers to.
 *
 * @param {string} code The file's code, comments and strings out.
 * @return {Map<string, string>} Each alias with the full name it stands for.
 */
function importsOf( code ) {
	const top = code.split( /\b(?:class|interface|trait|enum)\s+\w/ )[ 0 ];
	const aliases = new Map();
	for ( const [ , list ] of top.matchAll(
		/(?:^|[;{}\s])use\s+(?!function\b|const\b)([^;]+);/g
	) ) {
		const group = /^\s*\\?([\w\\]+)\\\{([^}]*)\}\s*$/.exec( list );
		const items = group
			? group[ 2 ]
					.split( ',' )
					.map( ( part ) => `${ group[ 1 ] }\\${ part.trim() }` )
			: list.split( ',' );
		for ( const item of items ) {
			const [ name, alias ] = item
				.trim()
				.replace( /^\\/, '' )
				.split( /\s+as\s+/i );
			if ( name ) {
				aliases.set( alias ?? name.split( '\\' ).pop(), name );
			}
		}
	}
	return aliases;
}

/**
 * The full names of the classes a stretch of code names, by the namespace and imports of its file.
 *
 * @param {string}              code      The code, comments and strings out.
 * @param {string}              namespace The file's namespace.
 * @param {Map<string, string>} aliases   The file's imports.
 * @return {Set<string>} The full class names.
 */
function resolveNames( code, namespace, aliases ) {
	const found = new Set();
	for ( const [ , lead, name ] of code.matchAll(
		/(->|::|\$|\\)?([A-Za-z_]\w*(?:\\[A-Za-z_]\w*)*)/g
	) ) {
		if ( '->' === lead || '::' === lead || '$' === lead ) {
			continue;
		}
		const [ first, ...rest ] = name.split( '\\' );
		if ( '\\' === lead ) {
			found.add( name );
		} else if ( aliases.has( first ) ) {
			found.add( [ aliases.get( first ), ...rest ].join( '\\' ) );
		} else {
			found.add( `${ namespace }\\${ name }` );
		}
	}
	return found;
}

/**
 * The full names of the classes a file's code refers to, resolved by its namespace and use lines: a use import, new X,
 * X::, a type, instanceof, extends, implements; a name with no use line is in the file's own namespace. Comments are
 * out, and a name after -> or :: or $ is a member, not a class.
 *
 * @param {string} file The file, by its path from the repository's root.
 * @param {string} text The file's text.
 * @return {Set<string>} The full class names, without a leading backslash.
 */
export function referencesOf( file, text ) {
	const { kept, bare } = stripComments( text );
	const declared = /^\s*namespace\s+([\w\\]+)\s*[;{]/m.exec( bare );
	const namespace = declared
		? declared[ 1 ]
		: classOf( file ).split( '\\' ).slice( 0, -1 ).join( '\\' );
	const aliases = importsOf( bare );
	const found = new Set( aliases.values() );
	for ( const name of resolveNames( bare, namespace, aliases ) ) {
		found.add( name );
	}
	// A class named in full in a string, as 'A\\B\\C' written out.
	for ( const [ full ] of kept.matchAll( FULL_NAME ) ) {
		found.add( full.replace( /\\\\/g, '\\' ) );
	}
	return found;
}

/**
 * What a wiring file says one class takes: each entry starts with the class it builds or adds to (`X::class =>`, or
 * `self::adds( X::class,`), and the other classes the entry names are what it passes in, `new X( $c->get( Y::class ) )`
 * or `->withY( $c->get( Y::class ) )` (D-3740). The container is every entry's own and is left out.
 *
 * @param {string} file The wiring file, by its path from the repository's root.
 * @param {string} text The file's text.
 * @return {Array<[string, Set<string>]>} Each entry's class, with the classes it passes in.
 */
export function wiredWith( file, text ) {
	const { bare } = stripComments( text );
	const declared = /^\s*namespace\s+([\w\\]+)\s*[;{]/m.exec( bare );
	const namespace = declared
		? declared[ 1 ]
		: classOf( file ).split( '\\' ).slice( 0, -1 ).join( '\\' );
	const aliases = importsOf( bare );
	const entries = bare.split(
		/^(?=\s*(?:self::adds\(\s*)?\\?[\w\\]+::class\s*(?:=>|,))/m
	);
	const wired = [];
	for ( const entry of entries.slice( 1 ) ) {
		const names = [ ...resolveNames( entry, namespace, aliases ) ].filter(
			( name ) =>
				name.startsWith( NS ) &&
				! /\\(?:self|static|parent)$/.test( name ) &&
				name !== `${ NS }Container`
		);
		const [ builds, ...taken ] = names;
		if ( builds && taken.length > 0 ) {
			wired.push( [ builds, new Set( taken ) ] );
		}
	}
	return wired;
}

/**
 * The classes a template names in full, by the template: `\Ns\Admin\Described::by()` (D-3740).
 *
 * @param {string[]}                 files Every PHP file under src/.
 * @param {(file: string) => string} read  Reads a file.
 * @return {Map<string, Set<string>>} Each template's path from the plugin's root, with the files of the classes it names.
 */
function templateUses( files, read ) {
	const byClass = new Map(
		files.map( ( file ) => [ classOf( file ), file ] )
	);
	const uses = new Map();
	for ( const template of phpFiles( 'templates' ) ) {
		const named = new Set();
		for ( const [ full ] of read( template ).matchAll( FULL_NAME ) ) {
			const file = byClass.get( full.replace( /\\\\/g, '\\' ) );
			if ( file ) {
				named.add( file );
			}
		}
		if ( named.size > 0 ) {
			uses.set( template, named );
		}
	}
	return uses;
}

/**
 * The files that load a template: a class that names its path, or the name below templates/ WooCommerce is given, and
 * the templates that require it, followed up (as tools/focused.sh's map_template() reads them).
 *
 * @param {string}                   template The template's path from the plugin's root.
 * @param {string[]}                 files    Every PHP file under src/.
 * @param {(file: string) => string} read     Reads a file.
 * @return {string[]} The classes' files.
 */
function loadersOf( template, files, read ) {
	const seen = new Set( [ template ] );
	const queue = [ template ];
	const loaders = new Set();
	while ( queue.length > 0 ) {
		const current = queue.shift();
		const wanted = current.replace( /^templates\//, '' );
		for ( const file of files ) {
			const text = read( file );
			if (
				text.includes( current ) ||
				text.includes( `'${ wanted }'` )
			) {
				loaders.add( file );
			}
		}
		const name = path.posix.basename( current );
		const folder = path.posix.basename( path.posix.dirname( current ) );
		for ( const other of phpFiles( 'templates' ) ) {
			if (
				! seen.has( other ) &&
				new RegExp(
					`__DIR__ \\. '/(?:\\.\\./)*(?:${ escaped( folder ) }/)?${ escaped( name ) }'`
				).test( read( other ) )
			) {
				seen.add( other );
				queue.push( other );
			}
		}
	}
	return [ ...loaders ];
}

/**
 * Who uses each file's class: a file's code (comments out) refers to it by a full name, a use import or a name its
 * namespace and use lines resolve to it, as tools/focused.sh's referrers_of() reads them.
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
	const text = new Map(
		files.map( ( file ) => [ file, stripComments( read( file ) ).bare ] )
	);
	// Each interface under src/, by its short name.
	const interfaces = new Map();
	for ( const file of files ) {
		const name = path.posix.basename( file, '.php' );
		if (
			new RegExp( `\\binterface\\s+${ escaped( name ) }\\b` ).test(
				text.get( file )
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
		// A class is reached through each interface it implements, a port or any other under src/ (ALL-I2-14,
		// D-3364): the interface's users are its users.
		const contracts = new Set();
		for ( const [ , list ] of text
			.get( file )
			.matchAll( /\bclass\s+\w+[^{]*\bimplements\s+([\w\s,\\]+)/g ) ) {
			for ( const name of list
				.split( ',' )
				.map( ( part ) => part.trim().split( '\\' ).pop() ) ) {
				for ( const contract of interfaces.get( name ) ?? [] ) {
					contracts.add( contract );
					users.get( file ).add( contract );
				}
			}
		}
		// A class that implements an interface is not a user of it: a marker interface such as Hookable would join
		// every class that implements it, and a change to one would reach the specs of all (D-3688).
		for ( const name of referencesOf( file, read( file ) ) ) {
			const used = byClass.get( name );
			if ( used && used !== file && ! contracts.has( used ) ) {
				users.get( used ).add( file );
			}
		}
	}
	// A class a template names is used by the classes that load the template (D-3740).
	for ( const [ template, named ] of templateUses( files, read ) ) {
		const loaders = loadersOf( template, files, read );
		for ( const used of named ) {
			for ( const loader of loaders ) {
				if ( loader !== used ) {
					users.get( used ).add( loader );
				}
			}
		}
	}
	// A class a wiring file passes into another's constructor or `with…` call is used by it (D-3740).
	for ( const file of files.filter( ( name ) => WIRING.test( name ) ) ) {
		for ( const [ builds, taken ] of wiredWith( file, read( file ) ) ) {
			const consumer = byClass.get( builds );
			for ( const name of taken ) {
				const service = byClass.get( name );
				if ( consumer && service && service !== consumer ) {
					users.get( service ).add( consumer );
				}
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
