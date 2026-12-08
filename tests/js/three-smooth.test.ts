/**
 * COH-C-3 (the 1.9.0 release audit; D-2356): the 3D view's smoothstep is written once, in shapes.ts, and the tricks,
 * the hanger and the floor's shadow ease through it.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { smooth } from '../../assets/src/builder/three/shapes';

/** Where the 3D view's modules are. */
const THREE = join( __dirname, '../../assets/src/builder/three' );

describe( "the 3D view's smoothstep", () => {
	it( 'is written in one module', () => {
		const written = readdirSync( THREE, { recursive: true } )
			.map( String )
			.filter( ( file ) => file.endsWith( '.ts' ) )
			.filter( ( file ) =>
				/3 - 2 \*/.test( readFileSync( join( THREE, file ), 'utf8' ) )
			);
		expect( written ).toEqual( [ 'shapes.ts' ] );
	} );

	it( 'eases from 0 to 1, flat at both ends and held outside', () => {
		expect(
			[ -1, 0, 0.25, 0.5, 0.75, 1, 2 ].map( ( t ) => smooth( t ) )
		).toEqual( [ 0, 0, 0.15625, 0.5, 0.84375, 1, 1 ] );
	} );
} );
