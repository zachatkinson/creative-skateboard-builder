/**
 * The types `npm run types` makes from `schema/` (S5-14): each document's own interface has a name of its own, so a
 * script can import any two of them without aliasing one by hand.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';

const TYPES = 'assets/src/types';

describe( 'the generated types', () => {
	it( 'name each document’s interface apart', () => {
		const roots = readdirSync( TYPES )
			.filter( ( file ) => file.endsWith( '.d.ts' ) )
			.map( ( file ) => {
				const found = /^export (?:interface|type) (\w+)/m.exec(
					readFileSync( join( TYPES, file ), 'utf8' )
				);
				return `${ found?.[ 1 ] ?? '' } (${ file })`;
			} );
		const names = roots.map( ( root ) => root.split( ' ' )[ 0 ] );
		expect( roots.length ).toBeGreaterThan( 1 );
		expect(
			roots.filter( ( root, at ) => names.indexOf( names[ at ] ) !== at )
		).toEqual( [] );
	} );
} );
