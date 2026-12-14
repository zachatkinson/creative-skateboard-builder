/**
 * The ray test's tree of boxes finds the same triangles that look in as trying every triangle in turn (#305, D-2796),
 * so the faster count in tests/js/support/outward.ts checks the parts no less than the old one did.
 */
import fc from 'fast-check';
import {
	BoxGeometry,
	BufferAttribute,
	BufferGeometry,
	SphereGeometry,
	TorusGeometry,
} from 'three';
import { describe, expect, it } from 'vitest';
import { inwardByRay, inwardByRayOfEvery } from './support/outward';

/**
 * A geometry's triangles as plain points, every n-th one wound the other way: those look in.
 *
 * @param made  The geometry.
 * @param every Each how many triangles one is turned, or 0 for none.
 */
function turned( made: BufferGeometry, every: number ): BufferGeometry {
	const flat = made.index ? made.toNonIndexed() : made;
	const position = flat.getAttribute( 'position' );
	const points: number[] = [];
	for ( let at = 0; at + 2 < position.count; at += 3 ) {
		const flip = every > 0 && 0 === ( at / 3 ) % every;
		for ( const corner of flip
			? [ at, at + 2, at + 1 ]
			: [ at, at + 1, at + 2 ] ) {
			points.push(
				position.getX( corner ),
				position.getY( corner ),
				position.getZ( corner )
			);
		}
	}
	return new BufferGeometry().setAttribute(
		'position',
		new BufferAttribute( new Float32Array( points ), 3 )
	);
}

/**
 * The centres of the triangles found, in order, to compare two answers by.
 *
 * @param made The geometry.
 * @param way  The count to use.
 */
function found( made: BufferGeometry, way: typeof inwardByRay ): string[] {
	return way( made ).map( ( one ) => one.centre.toArray().join( ',' ) );
}

describe( 'the ray test by its tree of boxes', () => {
	it.each( [
		[ 'a box', new BoxGeometry( 30, 20, 10, 3, 2, 2 ) ],
		[ 'a sphere', new SphereGeometry( 25, 16, 12 ) ],
		[
			'a ring with a bore, as a wheel has',
			new TorusGeometry( 27, 9, 10, 24 ),
		],
	] )( 'finds what every triangle in turn finds, on %s', ( _name, shape ) => {
		const whole = turned( shape, 0 );
		expect( found( whole, inwardByRay ) ).toEqual( [] );
		const flipped = turned( shape, 5 );
		const every = found( flipped, inwardByRayOfEvery );
		expect( every.length ).toBeGreaterThan( 0 );
		expect( found( flipped, inwardByRay ) ).toEqual( every );
	} );

	it( 'finds what every triangle in turn finds, on any loose triangles', () => {
		const point = fc.double( { min: -50, max: 50, noNaN: true } );
		fc.assert(
			fc.property(
				fc.array( fc.array( point, { minLength: 9, maxLength: 9 } ), {
					minLength: 1,
					maxLength: 60,
				} ),
				( corners ) => {
					const made = new BufferGeometry().setAttribute(
						'position',
						new BufferAttribute(
							new Float32Array( corners.flat() ),
							3
						)
					);
					expect( found( made, inwardByRay ) ).toEqual(
						found( made, inwardByRayOfEvery )
					);
				}
			),
			{ numRuns: 200 }
		);
	} );
} );
