// @vitest-environment node
/**
 * The 1.11.0 release audit's U-1 (D-3545): the graphic editor's modules say the server's sentences as sent, and join
 * none themselves with a space, which leaves a translation no way to put them together as its language does.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';

const FOLDER = 'assets/src/builder/graphic';

describe( 'the graphic editor’s words', () => {
	it( 'are never joined by a space the script writes', () => {
		const joined = readdirSync( FOLDER )
			.filter( ( file ) => file.endsWith( '.ts' ) )
			.filter( ( file ) =>
				/\.join\(\s*' '\s*\)/.test(
					readFileSync( `${ FOLDER }/${ file }`, 'utf8' )
				)
			);
		expect( joined ).toEqual( [] );
	} );
} );
