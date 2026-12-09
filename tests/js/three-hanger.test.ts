/**
 * The hanger's casting (D-2121): its sections, round at each axle housing and a rounded box at the middle, lofted
 * from the truck's own sizes and kept inside them, with every face looking out.
 */
import { describe, expect, it } from 'vitest';
import { Box3, Vector3 } from 'three';
import {
	HANGER,
	hangerGeometry,
	rim,
	section,
	signed,
	stations,
	type HangerSizes,
} from '../../assets/src/builder/three/hanger';
import { smooth } from '../../assets/src/builder/three/shapes';
import { inwardByRay } from './support/outward';

/** The fixture's front truck's hanger: a 140 mm reach, its axle 63 mm down, the seat's foot at -39.08. */
const size: HangerSizes = {
	x: 207.963,
	y: 0,
	axle: -63,
	half: 70,
	high: -39.08,
	radius: 10,
	thick: 13,
};

describe( 'smooth', () => {
	it( 'runs from 0 to 1, flat at both ends, and holds outside them', () => {
		expect( smooth( 0 ) ).toBe( 0 );
		expect( smooth( 1 ) ).toBe( 1 );
		expect( smooth( 0.5 ) ).toBe( 0.5 );
		expect( smooth( 0.25 ) ).toBeCloseTo( 0.15625, 9 );
		expect( smooth( -1 ) ).toBe( 0 );
		expect( smooth( 2 ) ).toBe( 1 );
	} );
} );

describe( 'signed', () => {
	it( 'takes a number’s size to a power and keeps its sign', () => {
		expect( signed( 0.25, 0.5 ) ).toBeCloseTo( 0.5, 9 );
		expect( signed( -0.25, 0.5 ) ).toBeCloseTo( -0.5, 9 );
		expect( signed( 0, 0.5 ) ).toBe( 0 );
	} );
} );

describe( 'section', () => {
	it( 'is the housing’s circle about the axle from where the housing starts out to the end', () => {
		for ( const out of [ HANGER.housing, 0.8, 1, -1, -HANGER.housing ] ) {
			expect( section( out, size ) ).toEqual( {
				z: -63,
				up: 10,
				along: 10,
				power: 2,
			} );
		}
	} );

	it( 'rises at the middle to the seat’s foot, its bottom level with the housing’s, thicker and squarer', () => {
		const middle = section( 0, size );
		expect( middle.z + middle.up ).toBeCloseTo( size.high, 9 );
		expect( middle.z - middle.up ).toBeCloseTo(
			size.axle - size.radius,
			9
		);
		expect( middle.along ).toBeCloseTo( size.thick, 9 );
		expect( middle.power ).toBeCloseTo( 2 + HANGER.square, 9 );
		// Full height a little before the middle: a flat run for the seat.
		const near = section( HANGER.housing * 0.1, size );
		expect( near.z + near.up ).toBeCloseTo( size.high, 9 );
	} );

	it( 'sweeps up from the housing, higher at every step toward the middle', () => {
		let last = -Infinity;
		for ( let at = 10; at >= 1; at-- ) {
			const cut = section( ( HANGER.housing * at ) / 10, size );
			const top = cut.z + cut.up;
			expect( top ).toBeGreaterThan( last );
			expect( cut.z - cut.up ).toBeCloseTo( size.axle - size.radius, 9 );
			last = top;
		}
		// Half way in, the smooth sweep's share of the rise, past the start's.
		const half = section( HANGER.housing / 2, size );
		expect( half.z + half.up ).toBeCloseTo(
			-53 + ( -39.08 + 53 ) * smooth( 0.5 * 1.15 ),
			9
		);
		expect( half.along ).toBeCloseTo( 10 + 3 * smooth( 0.575 ), 9 );
	} );

	it( 'keeps to the housing where the seat is lower than the housing’s top, or the thickness thinner', () => {
		const low = section( 0, { ...size, high: -60, thick: 5 } );
		expect( low ).toEqual( { z: -63, up: 10, along: 10, power: 4 } );
	} );
} );

describe( 'rim', () => {
	const cut = { z: -50, up: 12, along: 8, power: 4 };

	it( 'is along the board at 0, up at a quarter turn, and back and down past them', () => {
		const at = ( angle: number ) =>
			rim( cut, angle ).map(
				( one ) => Math.round( one * 1e6 ) / 1e6 + 0
			);
		expect( at( 0 ) ).toEqual( [ 8, -50 ] );
		expect( at( Math.PI / 2 ) ).toEqual( [ 0, -38 ] );
		expect( at( Math.PI ) ).toEqual( [ -8, -50 ] );
		expect( at( ( 3 * Math.PI ) / 2 ) ).toEqual( [ 0, -62 ] );
	} );

	it( 'squares off its corners by its power, inside its box', () => {
		const corner = rim( cut, Math.PI / 4 );
		// A superellipse of power 4 at 45°: each side's share is the root of a half's root.
		expect( corner[ 0 ] ).toBeCloseTo( 8 * Math.SQRT1_2 ** 0.5, 9 );
		expect( corner[ 1 ] ).toBeCloseTo( -50 + 12 * Math.SQRT1_2 ** 0.5, 9 );
		const circle = rim( { ...cut, power: 2 }, Math.PI / 4 );
		expect( circle[ 0 ] ).toBeCloseTo( 8 * Math.SQRT1_2, 9 );
		for ( let angle = 0; angle < 2 * Math.PI; angle += 0.1 ) {
			const [ along, z ] = rim( cut, angle );
			expect( Math.abs( along ) ).toBeLessThanOrEqual( 8 + 1e-9 );
			expect( Math.abs( z + 50 ) ).toBeLessThanOrEqual( 12 + 1e-9 );
		}
	} );
} );

describe( 'stations', () => {
	it( 'run from one end to the other through the middle, the body’s steps, the housing’s run and the chamfered end', () => {
		const all = stations();
		expect( all ).toHaveLength( 2 * ( HANGER.body + 2 ) + 1 );
		expect( all[ 0 ] ).toEqual( [ -1, HANGER.end ] );
		expect( all[ 1 ] ).toEqual( [ -HANGER.chamfer, 1 ] );
		expect( all[ HANGER.body + 2 ] ).toEqual( [ 0, 1 ] );
		expect( all.at( -2 ) ).toEqual( [ HANGER.chamfer, 1 ] );
		expect( all.at( -1 ) ).toEqual( [ 1, HANGER.end ] );
		expect( all[ HANGER.body + 2 + HANGER.body ]![ 0 ] ).toBeCloseTo(
			HANGER.housing,
			9
		);
		for ( let at = 1; at < all.length; at++ ) {
			expect( all[ at ]![ 0 ] ).toBeGreaterThan( all[ at - 1 ]![ 0 ] );
		}
		all.forEach( ( [ out, keep ], at ) => {
			expect( all[ all.length - 1 - at ] ).toEqual( [ -out || 0, keep ] );
		} );
	} );
} );

describe( 'hangerGeometry', () => {
	const made = hangerGeometry( size );
	const box = new Box3().setFromBufferAttribute(
		made.getAttribute( 'position' ) as never
	);

	it( 'stays inside the truck’s sizes: its reach across, its thickness along, from the housing’s foot to the seat’s', () => {
		expect( box.min.y ).toBeCloseTo( -70, 4 );
		expect( box.max.y ).toBeCloseTo( 70, 4 );
		expect( box.min.x ).toBeCloseTo( size.x - 13, 4 );
		expect( box.max.x ).toBeCloseTo( size.x + 13, 4 );
		expect( box.min.z ).toBeCloseTo( -73, 4 );
		expect( box.max.z ).toBeCloseTo( size.high, 4 );
	} );

	it( 'is a ring of points at each station and a fan at each end, every face looking out', () => {
		const count =
			stations().length * HANGER.sides + 2 * ( HANGER.sides + 1 );
		expect( made.getAttribute( 'position' ).count ).toBe( count );
		// No texture is drawn on it, so it has no texture places.
		expect( made.getAttribute( 'uv' ) ).toBeUndefined();
		expect( made.getIndex()!.count / 3 ).toBe(
			( stations().length - 1 ) * HANGER.sides * 2 + 2 * HANGER.sides
		);
		expect( inwardByRay( made ) ).toHaveLength( 0 );
	} );

	it( 'chamfers each end to its share of the housing, closed flat across', () => {
		const position = made.getAttribute( 'position' );
		const normal = made.getAttribute( 'normal' );
		const ends = { low: [] as number[], high: [] as number[] };
		for ( let at = 0; at < position.count; at++ ) {
			const y = position.getY( at );
			if ( Math.abs( Math.abs( y ) - 70 ) < 1e-6 ) {
				const off = new Vector3(
					position.getX( at ) - size.x,
					0,
					position.getZ( at ) - size.axle
				).length();
				( y < 0 ? ends.low : ends.high ).push( off );
			}
		}
		for ( const offs of [ ends.low, ends.high ] ) {
			expect( Math.max( ...offs ) ).toBeCloseTo( 10 * HANGER.end, 4 );
			expect( Math.min( ...offs ) ).toBeCloseTo( 0, 4 );
		}
		// Each fan's middle is on the axle's line, at its end.
		const middle = ( at: number ) =>
			new Vector3().fromBufferAttribute( position, at ).toArray();
		const fanAt = stations().length * HANGER.sides;
		[
			[ fanAt + HANGER.sides, -70 ],
			[ fanAt + 2 * HANGER.sides + 1, 70 ],
		].forEach( ( [ at, y ] ) => {
			const [ x, along, z ] = middle( at! );
			expect( x ).toBeCloseTo( size.x, 4 );
			expect( along ).toBeCloseTo( y!, 4 );
			expect( z ).toBeCloseTo( size.axle, 4 );
		} );
		// The fan's own points look straight out of each end.
		const fan = stations().length * HANGER.sides;
		expect( normal.getY( fan ) ).toBeCloseTo( -1, 4 );
		expect( normal.getY( fan + HANGER.sides + 1 ) ).toBeCloseTo( 1, 4 );
		expect( normal.getY( fan + HANGER.sides ) ).toBeCloseTo( -1, 4 );
	} );

	it( 'is smooth round the casting: neighbouring points share their normals across the seam', () => {
		const normal = made.getAttribute( 'normal' );
		const row = HANGER.body + 2;
		const first = new Vector3().fromBufferAttribute(
			normal,
			row * HANGER.sides
		);
		const last = new Vector3().fromBufferAttribute(
			normal,
			row * HANGER.sides + HANGER.sides - 1
		);
		expect( first.angleTo( last ) ).toBeLessThan( Math.PI / 6 );
	} );

	it( 'follows the axle’s centre and the hanger’s place', () => {
		const moved = hangerGeometry( { ...size, x: 0, y: 5, axle: -30 } );
		const at = new Box3().setFromBufferAttribute(
			moved.getAttribute( 'position' ) as never
		);
		expect( at.min.x ).toBeCloseTo( -13, 4 );
		expect( at.min.y ).toBeCloseTo( -65, 4 );
		expect( at.max.y ).toBeCloseTo( 75, 4 );
		expect( at.min.z ).toBeCloseTo( -40, 4 );
	} );
} );
