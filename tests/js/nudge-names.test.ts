// @vitest-environment node
/**
 * The 1.11.0 release audit's D-12 (D-3542): the camera's steps the server's buttons name were written as the `Nudge`
 * union and again as the `NUDGES` list in picture.ts, and the pan steps a third time as `Pan` in three/steps.ts. The
 * list is the one home: each name is written in it once, and each type is read from it.
 */
import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { NUDGES } from '../../assets/src/builder/picture';

/**
 * A builder module's source.
 *
 * @param file Its path under assets/src/builder.
 */
function source( file: string ): string {
	return readFileSync( `assets/src/builder/${ file }`, 'utf8' );
}

describe( 'the camera steps’ names', () => {
	it( 'are written once, in NUDGES, and the types read them from it', () => {
		const picture = source( 'picture.ts' );
		for ( const name of NUDGES ) {
			expect(
				picture.split( `'${ name }'` ).length - 1,
				`'${ name }' in picture.ts`
			).toBe( 1 );
		}
		// No type of the two modules lists a step's name itself.
		const written = /type\s+\w+\s*=[^;]*'(?:left|right|in|out|pan-\w+)'/;
		expect( picture ).not.toMatch( written );
		expect( source( 'three/steps.ts' ) ).not.toMatch( written );
	} );
} );
