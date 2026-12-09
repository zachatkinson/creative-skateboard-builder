/**
 * No rule the shopper's pages load follows a `:has()` with a compound that names nothing: no class, ID, attribute or
 * element (#268, D-2471). Chromium keeps one invalidation set for every rule with a `:has()` before a combinator, and
 * a change inside any element such a `:has()` reads (a radio checked, focus moving to it) takes that set to the element.
 * A compound that names nothing, `> *` or `> :first-child`, makes the set restyle the element's whole subtree: at each
 * pick, three times, the whole list of cards, whichever rule it came from. A compound that names its elements
 * restyles those alone.
 */
import { spawnSync } from 'node:child_process';
import { readFileSync, readdirSync } from 'node:fs';
import { describe, expect, it } from 'vitest';

/**
 * Each rule's selectors in a stylesheet, its list split at the commas outside brackets.
 *
 * @param css The stylesheet.
 */
function selectors( css: string ): string[] {
	const found: string[] = [];
	let text = '';
	for ( const character of css.replace( /\/\*[\s\S]*?\*\//g, '' ) ) {
		if ( '{' === character ) {
			const prelude = text.trim();
			if ( ! prelude.startsWith( '@' ) ) {
				found.push( ...split( prelude, ',' ) );
			}
			text = '';
		} else if ( '}' === character || ';' === character ) {
			text = '';
		} else {
			text += character;
		}
	}
	return found;
}

/**
 * A selector split at a character outside brackets and quotes.
 *
 * @param selector The selector.
 * @param at       Where to split: a comma, or any combinator.
 */
function split( selector: string, at: ',' | 'combinator' ): string[] {
	const parts: string[] = [];
	let depth = 0;
	let quote = '';
	let part = '';
	for ( const character of selector ) {
		if ( quote ) {
			quote = character === quote ? '' : quote;
		} else if ( '"' === character || "'" === character ) {
			quote = character;
		} else if ( '(' === character || '[' === character ) {
			depth++;
		} else if ( ')' === character || ']' === character ) {
			depth--;
		} else if (
			0 === depth &&
			( 'combinator' === at
				? /[\s>+~]/.test( character )
				: character === at )
		) {
			parts.push( part );
			part = '';
			continue;
		}
		part += character;
	}
	parts.push( part );
	return parts.map( ( one ) => one.trim() ).filter( ( one ) => '' !== one );
}

/**
 * The selector lists inside a compound's `:is()`, `:where()` and `:not()`, each read as a selector of its own.
 *
 * @param compound The compound.
 */
function inner( compound: string ): string[] {
	const lists: string[] = [];
	const opening = /:(?:is|where|not)\(/g;
	let match: RegExpExecArray | null;
	while ( null !== ( match = opening.exec( compound ) ) ) {
		let depth = 1;
		let end = match.index + match[ 0 ].length;
		for ( ; end < compound.length && depth > 0; end++ ) {
			depth += { '(': 1, ')': -1 }[ compound[ end ] as '(' ] ?? 0;
		}
		lists.push(
			...split(
				compound.slice( match.index + match[ 0 ].length, end - 1 ),
				','
			)
		);
		opening.lastIndex = end;
	}
	return lists;
}

/**
 * Whether a compound names an element: a class, an ID, an attribute or an element name of its own, or one in each
 * selector its `:is()` or `:where()` holds.
 *
 * @param compound The compound.
 */
function names( compound: string ): boolean {
	const own = compound.replace( /:[\w-]+\((?:[^()]|\([^()]*\))*\)/g, '' );
	if ( /[.#[]|^[a-z]/i.test( own ) ) {
		return true;
	}
	const lists = /:(?:is|where)\(/.test( compound ) ? inner( compound ) : [];
	return (
		lists.length > 0 &&
		lists.every( ( one ) => split( one, 'combinator' ).some( names ) )
	);
}

/**
 * The compounds that follow a `:has()` across a combinator, in a selector or in a selector its `:is()`, `:where()` or
 * `:not()` holds, which name nothing.
 *
 * @param selector The selector.
 */
function bare( selector: string ): string[] {
	const compounds = split( selector, 'combinator' );
	const after = compounds.findIndex( ( one ) => one.includes( ':has(' ) );
	const own =
		after < 0
			? []
			: compounds
					.slice( after + 1 )
					.filter( ( compound ) => ! names( compound ) );
	return [
		...own,
		...compounds.flatMap( ( compound ) =>
			inner( compound ).flatMap( bare )
		),
	];
}

/**
 * The builder's stylesheet, compiled.
 */
function builder(): string {
	const run = spawnSync(
		'npx',
		[
			'--no-install',
			'sass',
			'--no-source-map',
			'assets/src/builder/style.scss',
		],
		{ encoding: 'utf8' }
	);
	expect( run.stderr ).toBe( '' );
	return run.stdout;
}

describe( 'a :has() before a combinator', () => {
	it( 'is read as this test reads it', () => {
		expect( bare( '.a:has(> .b) > *' ) ).toEqual( [ '*' ] );
		expect( bare( '.a:has(.b) > :first-child' ) ).toEqual( [
			':first-child',
		] );
		expect( bare( ':where(.a:not(:has(> .b)) > *)' ) ).toEqual( [ '*' ] );
		expect( bare( '.a:has(.b) > td:first-child' ) ).toEqual( [] );
		expect( bare( '.a:has(.b) :where(a[href], button)' ) ).toEqual( [] );
		expect( bare( '.a:has(.b) :where(.c, *)' ) ).toEqual( [
			':where(.c, *)',
		] );
		expect( bare( ':root:has(.a .b)' ) ).toEqual( [] );
		expect( bare( '.a > *' ) ).toEqual( [] );
	} );

	it.each( [
		[ 'the builder', builder ],
		// Every stylesheet printed inline on a shopper's page: the carts', the kit's, the start's, the orders'.
		...readdirSync( 'assets/src/inline' )
			.filter(
				( file ) =>
					file.endsWith( '.css' ) && ! file.startsWith( 'admin-' )
			)
			.map( ( file ): [ string, () => string ] => [
				file,
				() => readFileSync( `assets/src/inline/${ file }`, 'utf8' ),
			] ),
	] )(
		'is followed only by compounds that name their elements, in %s',
		( _name, css ) => {
			expect(
				selectors( css() ).filter( ( one ) => bare( one ).length > 0 )
			).toEqual( [] );
		}
	);
} );
