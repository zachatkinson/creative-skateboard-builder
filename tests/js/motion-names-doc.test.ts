/**
 * docs/HOOKS.md names every moment's Animation id the builder's motion gives (the 1.9.0 audit's ALL-H3-7, D-2434): a
 * theme or a test that waits on the board's moments reads them there.
 */
import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { TIMES } from '../../assets/src/builder/motion';

describe( "HOOKS.md's motion table", () => {
	const hooks = readFileSync( 'docs/HOOKS.md', 'utf8' );
	const moments = Object.keys( TIMES );

	it.each( moments )( 'names cbuild-%s', ( moment ) => {
		expect( hooks ).toContain( `\`cbuild-${ moment }\`` );
	} );
} );
