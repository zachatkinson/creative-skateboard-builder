/**
 * The truck's turned pieces (D-2121): each profile wound so its lathe looks out, no wider or taller than the sizes it
 * is given, and the shapes a bushing, a cup washer, a nut, a boss and a pin have.
 */
import { describe, expect, it, vi } from 'vitest';
import { LatheGeometry, Mesh, Vector3 } from 'three';
import {
	arc,
	barrel,
	boss,
	cone,
	cup,
	lathed,
	nut,
	pin,
	stood,
	threaded,
	turned,
	type Profile,
} from '../../assets/src/builder/three/turned';
import { inwardByRay } from './support/outward';

/**
 * A profile's signed area, closed back to its first point along the axis: positive where it runs counter-clockwise,
 * the radius across and the height up.
 *
 * @param points The profile.
 */
function area( points: Profile ): number {
	return points.reduce( ( sum, [ r, y ], at ) => {
		const [ r2, y2 ] = points[ ( at + 1 ) % points.length ]!;
		return sum + r * y2 - r2 * y;
	}, 0 );
}

/**
 * A profile's extent: its widest radius, and its lowest and highest points.
 *
 * @param points The profile.
 */
function extent( points: Profile ): [ number, number, number ] {
	return [
		Math.max( ...points.map( ( [ r ] ) => r ) ),
		Math.min( ...points.map( ( [ , y ] ) => y ) ),
		Math.max( ...points.map( ( [ , y ] ) => y ) ),
	];
}

describe( 'arc', () => {
	it( 'runs from one angle to the other about its centre, in its steps', () => {
		const points = arc( 5, 2, 1, -Math.PI / 2, 0, 2 );
		expect( points ).toHaveLength( 3 );
		expect( points[ 0 ]![ 0 ] ).toBeCloseTo( 5, 9 );
		expect( points[ 0 ]![ 1 ] ).toBeCloseTo( 1, 9 );
		expect( points[ 1 ]![ 0 ] ).toBeCloseTo( 5 + Math.SQRT1_2, 9 );
		expect( points[ 2 ] ).toEqual( [ 6, 2 ] );
		expect( arc( 0, 0, 1, 0, Math.PI ) ).toHaveLength( 5 );
	} );
} );

describe( 'barrel', () => {
	it( 'is as wide and as tall as it is given, from the axis round to the axis, wound to look out', () => {
		const points = barrel( 10, 8, 2 );
		expect( points[ 0 ] ).toEqual( [ 0, -4 ] );
		expect( points.at( -1 ) ).toEqual( [ 0, 4 ] );
		const [ widest, low, high ] = extent( points );
		expect( widest ).toBeCloseTo( 10, 9 );
		expect( [ low, high ] ).toEqual( [ -4, 4 ] );
		expect( area( points ) ).toBeGreaterThan( 0 );
		// A straight side is its two rounded edges alone, four steps each.
		expect( points ).toHaveLength( 2 + 5 + 5 );
	} );

	it( 'bulges at the middle by its share, in steps up its side', () => {
		const points = barrel( 10, 8, 2, 0.1 );
		expect( points ).toHaveLength( 2 + 5 + 5 + 5 );
		const [ widest ] = extent( points );
		expect( widest ).toBeCloseTo( 11, 9 );
		const middle = points.find( ( [ , y ] ) => Math.abs( y ) < 1e-9 );
		expect( middle![ 0 ] ).toBeCloseTo( 11, 9 );
		expect( area( points ) ).toBeGreaterThan( 0 );
	} );

	it( 'keeps its rounding to half its height and its radius, and a round under a millimetre as a chamfer', () => {
		const flat = barrel( 3, 2, 5 );
		expect( extent( flat ) ).toEqual( [ 3, -1, 1 ] );
		// The rounding is the half height: the side has no straight run.
		expect( flat[ 5 ] ).toEqual( [ 3, 0 ] );
		const thin = barrel( 9, 1, 0.4 );
		expect( thin ).toHaveLength( 2 + 2 + 2 );
		expect( thin[ 1 ]![ 0 ] ).toBeCloseTo( 8.6, 9 );
		expect( thin[ 2 ]![ 1 ] ).toBeCloseTo( -0.1, 9 );
		const narrow = barrel( 1, 10, 3 );
		expect( narrow[ 1 ]![ 0 ] ).toBeCloseTo( 0, 9 );
		expect( narrow[ 1 ]![ 1 ] ).toBeCloseTo( -5, 9 );
	} );
} );

describe( 'boss', () => {
	it( 'is wide at its top and narrower at its rounded foot, wound to look out', () => {
		const points = boss( 9, 6.5, 10, 2.5 );
		expect( points[ 0 ] ).toEqual( [ 0, -5 ] );
		expect( points.at( -2 ) ).toEqual( [ 9, 5 ] );
		expect( points.at( -1 ) ).toEqual( [ 0, 5 ] );
		expect( points[ 1 ]![ 0 ] ).toBeCloseTo( 4, 9 );
		expect( points[ 5 ]![ 0 ] ).toBeCloseTo( 6.5, 9 );
		expect( points[ 5 ]![ 1 ] ).toBeCloseTo( -2.5, 9 );
		expect( area( points ) ).toBeGreaterThan( 0 );
		// Its rounding kept to its height and its foot's radius.
		expect( boss( 9, 2, 10, 5 )[ 1 ]![ 0 ] ).toBeCloseTo( 0, 9 );
		expect( boss( 9, 2, 10, 5 )[ 1 ]![ 1 ] ).toBeCloseTo( -5, 9 );
		expect( boss( 9, 6, 1, 5 )[ 5 ]![ 1 ] ).toBeCloseTo( 0.5, 9 );
	} );
} );

describe( 'cone', () => {
	it( 'is wider at its top than at its foot, both edges rounded, wound to look out', () => {
		const points = cone( 10, 8, 12, 3 );
		expect( points ).toHaveLength( 12 );
		expect( points[ 0 ] ).toEqual( [ 0, -6 ] );
		expect( points[ 1 ]![ 0 ] ).toBeCloseTo( 5, 9 );
		expect( points[ 1 ]![ 1 ] ).toBeCloseTo( -6, 9 );
		expect( points[ 5 ]![ 0 ] ).toBeCloseTo( 8, 9 );
		expect( points[ 5 ]![ 1 ] ).toBeCloseTo( -3, 9 );
		expect( points[ 6 ]![ 0 ] ).toBeCloseTo( 10, 9 );
		expect( points[ 6 ]![ 1 ] ).toBeCloseTo( 3, 9 );
		expect( points[ 10 ]![ 0 ] ).toBeCloseTo( 7, 9 );
		expect( points[ 10 ]![ 1 ] ).toBeCloseTo( 6, 9 );
		expect( points.at( -1 ) ).toEqual( [ 0, 6 ] );
		expect( area( points ) ).toBeGreaterThan( 0 );
	} );

	it( 'keeps its rounding to half its height and to each end’s radius', () => {
		expect( cone( 10, 2, 12, 3 )[ 1 ]![ 0 ] ).toBeCloseTo( 0, 9 );
		expect( cone( 10, 8, 2, 3 )[ 5 ]![ 1 ] ).toBeCloseTo( 0, 9 );
		expect( cone( 1.5, 8, 12, 3 )[ 10 ]![ 0 ] ).toBeCloseTo( 0, 9 );
	} );
} );

describe( 'threaded', () => {
	it( 'is chamfered at its end and cut in a V every pitch up its thread, then plain to its top', () => {
		const deep = 1.6 / 3;
		const end = -10 + deep;
		const points = threaded( 4.6, 20, 1.6, 6 );
		const expected: Profile = [
			[ 0, -10 ],
			[ 4.6 - deep, -10 ],
			[ 4.6, end ],
			[ 4.6 - deep, end + 0.8 ],
			[ 4.6, end + 1.6 ],
			[ 4.6 - deep, end + 2.4 ],
			[ 4.6, end + 3.2 ],
			[ 4.6 - deep, end + 4 ],
			[ 4.6, end + 4.8 ],
			[ 4.6, 10 ],
			[ 0, 10 ],
		];
		expect( points ).toHaveLength( expected.length );
		points.forEach( ( [ r, y ], at ) => {
			expect( r ).toBeCloseTo( expected[ at ]![ 0 ], 9 );
			expect( y ).toBeCloseTo( expected[ at ]![ 1 ], 9 );
		} );
		expect( area( points ) ).toBeGreaterThan( 0 );
	} );

	it( 'keeps its cuts to a quarter of its radius, and its thread to its length, and cuts none in a chamfer’s height', () => {
		expect( threaded( 1, 20, 6, 10 )[ 1 ]![ 0 ] ).toBeCloseTo( 0.75, 9 );
		expect( threaded( 4.6, 4, 1.6, 10 ) ).toHaveLength( 9 );
		expect( threaded( 4.6, 20, 1.6, 0.2 ) ).toHaveLength( 5 );
	} );
} );

describe( 'cup', () => {
	it( 'opens up: a floor near its foot and a rim to its top, wound to look out', () => {
		const points = cup( 16, 2.3, true );
		const [ widest, low, high ] = extent( points );
		expect( [ widest, low, high ] ).toEqual( [ 16, -1.15, 1.15 ] );
		expect( points.at( -1 ) ).toEqual( [ 0, -1.15 + 1 ] );
		expect( points.at( -3 ) ).toEqual( [ 16 - 0.9, 1.15 ] );
		expect( area( points ) ).toBeGreaterThan( 0 );
	} );

	it( 'opens down as the same turned over, still wound to look out', () => {
		const up = cup( 16, 2.3, true );
		const down = cup( 16, 2.3, false );
		expect( down ).toEqual( up.map( ( [ r, y ] ) => [ r, -y ] ).reverse() );
		expect( area( down ) ).toBeGreaterThan( 0 );
		expect( down[ 0 ] ).toEqual( [ 0, 1.15 - 1 ] );
	} );

	it( 'keeps a small cup’s wall to a quarter of its radius and its floor to under half its height', () => {
		const small = cup( 2, 1, true );
		expect( small.at( -3 ) ).toEqual( [ 1.5, 0.5 ] );
		expect( small.at( -1 )![ 1 ] ).toBeCloseTo( -0.5 + 0.45, 9 );
	} );
} );

describe( 'nut', () => {
	it( 'is chamfered at both faces, to a quarter of its thickness or its radius’s share', () => {
		expect( nut( 7.2, 5 ) ).toEqual( [
			[ 0, -2.5 ],
			[ 7.2 - 1.08, -2.5 ],
			[ 7.2, -2.5 + 1.08 ],
			[ 7.2, 2.5 - 1.08 ],
			[ 7.2 - 1.08, 2.5 ],
			[ 0, 2.5 ],
		] );
		expect( nut( 10, 2 )[ 1 ] ).toEqual( [ 9.5, -1 ] );
		expect( area( nut( 7.2, 5 ) ) ).toBeGreaterThan( 0 );
	} );
} );

describe( 'pin', () => {
	it( 'tapers from its foot to a round tip at its length', () => {
		const points = pin( 7, 4.5, 20 );
		expect( points[ 0 ] ).toEqual( [ 0, 0 ] );
		expect( points[ 1 ] ).toEqual( [ 7, 0 ] );
		expect( points[ 2 ] ).toEqual( [ 4.5, 15.5 ] );
		expect( points.at( -1 )![ 0 ] ).toBeCloseTo( 0, 9 );
		expect( points.at( -1 )![ 1 ] ).toBeCloseTo( 20, 9 );
		expect( area( points ) ).toBeGreaterThan( 0 );
	} );

	it( 'keeps its tip to its foot’s radius and half its length', () => {
		expect( pin( 3, 5, 20 )[ 2 ] ).toEqual( [ 3, 17 ] );
		expect( pin( 7, 5, 4 )[ 2 ] ).toEqual( [ 2, 2 ] );
	} );
} );

describe( 'turned', () => {
	it( 'is a lathe of the profile, smooth, in its steps round', () => {
		const made = turned( barrel( 10, 8, 2 ), 32 );
		expect( made ).toBeInstanceOf( LatheGeometry );
		expect( ( made as LatheGeometry ).parameters.segments ).toBe( 32 );
		expect( made.getIndex() ).not.toBeNull();
		expect( inwardByRay( made ) ).toHaveLength( 0 );
	} );

	it( 'is faceted where it is flat, each face its own normal, as a nut’s flats are', () => {
		const given = vi.spyOn( LatheGeometry.prototype, 'dispose' );
		const made = turned( nut( 7.2, 5 ), 6, true );
		// The smooth lathe it was faceted from is given back.
		expect( given ).toHaveBeenCalledOnce();
		given.mockRestore();
		expect( made.getIndex() ).toBeNull();
		const normal = made.getAttribute( 'normal' );
		// Each triangle's three corners share its normal.
		for ( let at = 0; at < normal.count; at += 3 ) {
			const a = new Vector3().fromBufferAttribute( normal, at );
			const b = new Vector3().fromBufferAttribute( normal, at + 1 );
			const c = new Vector3().fromBufferAttribute( normal, at + 2 );
			expect( a.distanceTo( b ) ).toBeLessThan( 1e-6 );
			expect( a.distanceTo( c ) ).toBeLessThan( 1e-6 );
		}
		expect( inwardByRay( made ) ).toHaveLength( 0 );
	} );
} );

// The 1.10.0 audit's ALL-H-2: a profile is turned into a lathe in one place, and a turned piece is stood on the
// scene's z in one place, for the wheels, the bearings, the bolts and the truck's stack alike.
describe( 'the one lathe and the one stand', () => {
	it( 'turns a profile about its y in the steps asked for', () => {
		const made = lathed(
			[
				[ 1, 0 ],
				[ 2, 1 ],
			],
			24
		);
		expect( made ).toBeInstanceOf( LatheGeometry );
		expect( made.parameters.segments ).toBe( 24 );
		expect(
			made.parameters.points.map( ( point ) => [ point.x, point.y ] )
		).toEqual( [
			[ 1, 0 ],
			[ 2, 1 ],
		] );
	} );

	it( "stands a piece that stands on its y on the scene's z, and gives it back", () => {
		const piece = new Mesh();
		expect( stood( piece ) ).toBe( piece );
		expect( piece.rotation.x ).toBe( Math.PI / 2 );
		const up = new Vector3( 0, 1, 0 ).applyEuler( piece.rotation );
		expect( up.z ).toBeCloseTo( 1 );
	} );
} );
