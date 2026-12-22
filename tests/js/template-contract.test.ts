/**
 * COH-C-1 and JS-3 (the 1.9.0 release audit; D-2350): every path of the view a builder template binds is described in
 * `schema/state.json`, so the store's types, generated from it, name what the templates draw. A binding the schema
 * doesn't describe fails here, and a key the server renames fails the route's contract test, which holds each answer
 * to the schema.
 *
 * A template's paths are read from its directives: `state.view.…` as it is, and `context.<name>.…` through the
 * `data-wp-each--<name>` around it, in the same template or, for a part another template draws inside its loop
 * (card-head.php, tile.php), every loop of that name. The fields `carry.php` writes are the lists each template gives
 * it in `$cbuild_carry`.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';

/** Where the builder's templates are. */
const TEMPLATES = join( __dirname, '../../templates/builder' );

/** A node of the schema, as read. */
interface Node {
	$ref?: string;
	type?: string | string[];
	properties?: Record< string, Node >;
	items?: Node;
	oneOf?: Node[];
	anyOf?: Node[];
}

const SCHEMA = JSON.parse(
	readFileSync( join( __dirname, '../../schema/state.json' ), 'utf8' )
) as Node & { definitions: Record< string, Node > };

/**
 * A node with its reference followed, and each of the shapes it may take.
 *
 * @param node The node.
 */
function shapes( node: Node | undefined ): Node[] {
	if ( ! node ) {
		return [];
	}
	const { $ref: ref, ...own } = node;
	const whole: Node = ref
		? {
				...SCHEMA.definitions[ ref.replace( '#/definitions/', '' ) ],
				...own,
			}
		: own;
	return [
		whole,
		...( whole.oneOf ?? [] ).flatMap( shapes ),
		...( whole.anyOf ?? [] ).flatMap( shapes ),
	];
}

/**
 * Whether the schema describes a path of the view: a property named at each step, `[]` for a list's items, and a
 * number for an item of a list. An object open to more (`additionalProperties`) describes none it doesn't name.
 *
 * @param path The path, such as `view.step.options[].sizeGroup.inputs[].checked`.
 */
function described( path: string ): boolean {
	let nodes: Node[] = [ SCHEMA.properties?.view ?? {} ];
	for ( const step of path
		.replace( /\[\]/g, '.[]' )
		.split( '.' )
		.slice( 1 ) ) {
		nodes = nodes
			.flatMap( shapes )
			.map( ( node ) =>
				'[]' === step || /^\d+$/.test( step )
					? node.items
					: node.properties?.[ step ]
			)
			.filter( ( node ): node is Node => undefined !== node );
	}
	return nodes.length > 0;
}

/** A binding: the template, the path as written, and the lists the loops around it give each name. */
interface Binding {
	file: string;
	path: string;
	scope: Record< string, string >;
}

/** The templates, read once: each binding, and the lists each loop name iterates. */
function read(): { bindings: Binding[]; lists: Map< string, Set< string > > } {
	const lists = new Map< string, Set< string > >();
	const bindings: Binding[] = [];
	const add = ( name: string, list: string ) =>
		lists.set( name, ( lists.get( name ) ?? new Set() ).add( list ) );
	const files = readdirSync( TEMPLATES ).map( ( file ) => ( {
		file,
		code: readFileSync( join( TEMPLATES, file ), 'utf8' ),
	} ) );
	// Twice, so a loop over a list a partial's loop names (card-head.php's, through step.php) knows that list.
	for ( let pass = 0; pass < 2; pass++ ) {
		bindings.length = 0;
		for ( const { file, code } of files ) {
			for ( const carried of code.matchAll(
				/\$cbuild_carry = array\(([^)]*)\)/g
			) ) {
				for ( const [ , path = '' ] of ( carried[ 1 ] ?? '' ).matchAll(
					/'([^']+)'/g
				) ) {
					bindings.push( { file, path, scope: {} } );
					for ( const list of canonical( path, {}, lists ) ) {
						add( 'field', list );
					}
				}
			}
			const body = new DOMParser().parseFromString(
				`<body>${ code.replace( /<\?php[\s\S]*?(\?>|$)/g, '' ) }</body>`,
				'text/html'
			).body;
			walk( body, {}, file, bindings, lists, add );
		}
	}
	return { bindings, lists };
}

/**
 * The bindings under an element, each with the loops around it.
 *
 * @param node     The element or a template's content.
 * @param scope    The lists the loops around it give each name.
 * @param file     The template.
 * @param bindings Where the bindings go.
 * @param lists    Every loop's lists by name.
 * @param add      Records a loop's list.
 */
function walk(
	node: ParentNode,
	scope: Record< string, string >,
	file: string,
	bindings: Binding[],
	lists: Map< string, Set< string > >,
	add: ( name: string, list: string ) => void
): void {
	for ( const element of Array.from( node.children ) ) {
		let inner = scope;
		const attributes = Array.from( element.attributes ).filter(
			( attribute ) => attribute.name.startsWith( 'data-wp-' )
		);
		for ( const attribute of attributes ) {
			const name = /^data-wp-each--(.+)$/.exec( attribute.name )?.[ 1 ];
			if ( name && '' !== attribute.value ) {
				const found = canonical( attribute.value, scope, lists );
				found.forEach( ( list ) => add( name, list ) );
				if ( 1 === found.length ) {
					inner = { ...scope, [ name ]: found[ 0 ] ?? '' };
				}
			}
		}
		for ( const attribute of attributes ) {
			const own = attribute.name.startsWith( 'data-wp-each--' )
				? scope
				: inner;
			for ( const [ path ] of attribute.value.matchAll(
				/(?:state\.view|context)(?:\.[A-Za-z0-9_]+)+/g
			) ) {
				bindings.push( { file, path, scope: own } );
			}
		}
		walk(
			element instanceof HTMLTemplateElement ? element.content : element,
			inner,
			file,
			bindings,
			lists,
			add
		);
	}
}

/**
 * A binding's paths in the view: `state.view.a` is `view.a`, and `context.option.b` is `<the option loop's list>[].b`
 * for the loop around it, or for every loop of the name where none is.
 *
 * @param path  The path as written.
 * @param scope The lists the loops around it give each name.
 * @param lists Every loop's lists by name.
 */
function canonical(
	path: string,
	scope: Record< string, string >,
	lists: Map< string, Set< string > >
): string[] {
	const [ root = '', name = '', ...rest ] = path.split( '.' );
	if ( 'state' === root ) {
		return [ [ name, ...rest ].join( '.' ) ];
	}
	const around = scope[ name ];
	const bases = around ? [ around ] : [ ...( lists.get( name ) ?? [] ) ];
	return bases.map( ( base ) => [ `${ base }[]`, ...rest ].join( '.' ) );
}

describe( "the builder's templates and the state route's schema", () => {
	const { bindings, lists } = read();

	it( 'finds the bindings, and a list for every loop', () => {
		expect( bindings.length ).toBeGreaterThan( 400 );
		const loops = [ ...lists.keys() ].sort();
		expect( loops ).toContain( 'option' );
		expect( loops ).toContain( 'field' );
		for ( const name of loops ) {
			expect( [ name, lists.get( name )?.size ?? 0 ] ).not.toEqual( [
				name,
				0,
			] );
		}
	} );

	it( 'describes every path of the view a template binds', () => {
		const missing = new Set< string >();
		for ( const { file, path, scope } of bindings ) {
			const found = canonical( path, scope, lists );
			if ( 0 === found.length ) {
				missing.add( `${ file }: ${ path } is in no loop` );
			}
			for ( const each of found ) {
				if ( ! described( each ) ) {
					missing.add( `${ file }: ${ path } (${ each })` );
				}
			}
		}
		expect( [ ...missing ].sort() ).toEqual( [] );
	} );

	it( 'counts a path an object only lets through as undescribed', () => {
		expect( described( 'view.step.slot' ) ).toBe( true );
		expect(
			described( 'view.step.options[].sizeGroup.inputs[].checked' )
		).toBe( true );
		expect( described( 'view.scene.assumed.0' ) ).toBe( true );
		expect( described( 'view.step.notDescribed' ) ).toBe( false );
		expect( described( 'view.notDescribed.shown' ) ).toBe( false );
	} );
} );

/**
 * STANDARDS.md (HTML): inline `style` only sets the builder's custom properties and the picked deck's own shape, both
 * the server's, bound from the view. A static `style` written in a builder template is a rule the stylesheet should
 * hold, where a theme can reach it: the graphic editor's corner handles held their places so (F2-19).
 */
describe( "the builder's templates", () => {
	it( 'write no style of their own', () => {
		const written = readdirSync( TEMPLATES ).flatMap( ( file ) =>
			[
				...readFileSync( join( TEMPLATES, file ), 'utf8' ).matchAll(
					/\sstyle="([^"]*)"/g
				),
			].map( ( [ , style ] ) => `${ file }: ${ style }` )
		);
		expect( written ).toEqual( [] );
	} );
} );
