/**
 * The builder's partials write the small measures they share by name (D-1299), so a change to one is made once, in
 * _tokens.scss, and never missed in a partial.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';

/** The shared measures' values, each named in _tokens.scss. */
const SHARED = /(?<![\d.])(?:0\.25rem|0\.125rem|0\.625rem|150ms)(?!\d)/;

/**
 * A partial's lines that are declarations, its comments and its own variables' definitions left out.
 *
 * @param text The partial.
 */
function declarations( text: string ): string[] {
	return text
		.replace( /\/\*[\s\S]*?\*\//g, '' )
		.split( '\n' )
		.filter( ( line ) => ! /^\s*(\/\/|\$)/.test( line ) );
}

describe( "the stylesheet's shared measures", () => {
	it( 'are written by name in every partial but the tokens', () => {
		const dir = 'assets/src/builder/style';
		const partials = readdirSync( dir ).filter(
			( name ) => '_tokens.scss' !== name
		);
		// A folder moved or emptied would check nothing (ALL-L5-3).
		expect( partials.length ).toBeGreaterThan( 1 );
		const literal = partials.flatMap( ( name ) =>
			declarations( readFileSync( `${ dir }/${ name }`, 'utf8' ) )
				.filter( ( line ) => SHARED.test( line ) )
				.map( ( line ) => `${ name }: ${ line.trim() }` )
		);
		expect( literal ).toEqual( [] );
	} );
} );
